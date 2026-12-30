<?php

namespace Tests\Feature\Commands;

use App\Models\Channel;
use App\Models\GoogleCalendar;
use App\Models\Group;
use App\Models\ManualSchedule;
use App\Models\Stream;
use App\Models\User;
use App\Services\GoogleCalendarException;
use App\Services\GoogleCalendarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SyncGoogleCalendarsTest extends TestCase
{
    use RefreshDatabase;

    private FakeGoogleCalendar $google;

    private Group $group;

    private Channel $channel;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-30 03:00:00');
        $this->google = new FakeGoogleCalendar();
        $this->app->instance(GoogleCalendarService::class, $this->google);
        $this->group = Group::factory()->create(['name' => 'グループA']);
        $this->channel = Channel::factory()->create(['name' => 'メンバー']);
        $this->group->channels()->attach($this->channel);
    }

    private function sync(): void
    {
        $this->google->calls = [];
        $this->artisan('calendars:sync');
    }

    private function stream(array $attributes = []): Stream
    {
        return Stream::factory()->create($attributes + [
            'channel_id' => $this->channel->id, 'title' => '雑談', 'video_id' => 'abcdefghijk',
            'type' => 'stream', 'scheduled_at' => '2026-12-30 12:00:00',
        ]);
    }

    private function manual(array $attributes = []): ManualSchedule
    {
        return ManualSchedule::create($attributes + [
            'user_id' => User::factory()->create(['name' => '登録した人'])->id, 'channel_id' => $this->channel->id,
            'title' => '歌枠', 'scheduled_at' => '2026-12-31 11:00:00', 'is_all_day' => false,
        ]);
    }

    public function test_does_nothing_without_a_key(): void
    {
        $this->google->configured = false;
        $this->stream();
        $this->sync();
        $this->assertSame([], $this->google->calls);
    }

    public function test_creates_a_public_calendar_with_the_upcoming_stream(): void
    {
        $stream = $this->stream();
        $this->sync();

        $this->assertSame(['create グループA 配信予定', 'public cal1', "put cal1 ccstream{$stream->id}"], $this->google->calls);
        $event = $this->google->events['cal1']["ccstream{$stream->id}"];
        $this->assertSame('メンバー｜雑談', $event['summary']);
        $this->assertStringContainsString('https://www.youtube.com/watch?v=abcdefghijk', $event['description']);
        $this->assertSame('2026-12-30T21:00:00+09:00', $event['start']['dateTime']);
        $this->assertSame('2026-12-30T22:00:00+09:00', $event['end']['dateTime']);
        $this->assertNotNull($this->group->googleCalendar->published_at);
    }

    public function test_second_run_only_sends_changes(): void
    {
        $stream = $this->stream();
        $this->sync();
        $this->sync();
        $this->assertSame([], $this->google->calls);

        $stream->update(['scheduled_at' => '2026-12-30 13:00:00']);
        $this->sync();
        $this->assertSame(["put cal1 ccstream{$stream->id} exists"], $this->google->calls);

        $stream->delete();
        $this->sync();
        $this->assertSame(["delete cal1 ccstream{$stream->id}"], $this->google->calls);
        $this->assertDatabaseCount('google_calendar_events', 0);
    }

    public function test_manual_schedules_are_included_without_the_registrant(): void
    {
        $timed = $this->manual(['source_url' => 'https://x.com/a/status/1']);
        // JST midnight of 2027-01-01.
        $allDay = $this->manual(['scheduled_at' => '2026-12-31 15:00:00', 'is_all_day' => true]);
        $this->sync();

        $events = $this->google->events['cal1'];
        $this->assertStringContainsString('https://x.com/a/status/1', $events["ccmanual{$timed->id}"]['description']);
        $this->assertSame(['date' => '2027-01-01'], $events["ccmanual{$allDay->id}"]['start']);
        $this->assertSame(['date' => '2027-01-02'], $events["ccmanual{$allDay->id}"]['end']);
        $this->assertStringNotContainsString('登録した人', json_encode($events, JSON_UNESCAPED_UNICODE));
    }

    public function test_uploads_shorts_past_and_inactive_channels_are_left_out(): void
    {
        $this->stream(['video_id' => 'u', 'type' => 'upload', 'status' => 'completed']);
        $this->stream(['video_id' => 's', 'type' => 'short', 'status' => 'completed']);
        $this->stream(['video_id' => 'p', 'status' => 'completed', 'scheduled_at' => '2026-12-30 01:00:00']);
        $inactive = Channel::factory()->create(['is_active' => false]);
        $this->group->channels()->attach($inactive);
        $this->stream(['video_id' => 'i', 'channel_id' => $inactive->id]);
        $this->sync();

        $this->assertSame([], $this->google->events['cal1'] ?? []);
    }

    public function test_a_finished_stream_stays_for_a_day_then_goes(): void
    {
        $stream = $this->stream();
        $this->sync();

        $stream->update(['status' => 'completed']);
        Carbon::setTestNow('2026-12-31 11:00:00');
        $this->sync();
        $this->assertSame([], $this->google->calls);

        Carbon::setTestNow('2026-12-31 13:00:00');
        $this->sync();
        $this->assertSame(["delete cal1 ccstream{$stream->id}"], $this->google->calls);
    }

    public function test_parent_calendar_includes_child_groups(): void
    {
        $child = Group::factory()->create(['name' => '子', 'parent_id' => $this->group->id]);
        $this->group->channels()->detach();
        $child->channels()->attach($this->channel);
        $this->stream();
        $this->sync();

        $this->assertCount(2, $this->google->events);
        foreach ($this->google->events as $events) {
            $this->assertCount(1, $events);
        }
    }

    public function test_groups_without_channels_get_no_calendar(): void
    {
        $this->group->channels()->detach();
        $this->sync();
        $this->assertSame([], $this->google->calls);
    }

    public function test_group_rename_and_removal_follow(): void
    {
        $this->sync();
        $this->group->update(['name' => '新名称']);
        $this->sync();
        $this->assertSame(['rename cal1 新名称 配信予定'], $this->google->calls);

        $this->group->delete();
        $this->sync();
        $this->assertSame(['delete-calendar cal1'], $this->google->calls);
        $this->assertSame(0, GoogleCalendar::count());
    }

    public function test_failed_publishing_is_retried_without_a_second_calendar(): void
    {
        $this->google->failOn['public cal1'] = 403;
        $this->sync();
        $this->assertNull($this->group->googleCalendar->published_at);

        $this->google->failOn = [];
        $this->sync();
        $this->assertSame(['public cal1'], $this->google->calls);
    }

    public function test_one_bad_event_does_not_block_the_others(): void
    {
        $bad = $this->stream();
        $good = $this->stream(['video_id' => 'good', 'scheduled_at' => '2026-12-31 12:00:00']);
        $this->google->failOn["put cal1 ccstream{$bad->id}"] = 400;
        $this->sync();
        $this->assertSame(["ccstream{$good->id}"], array_keys($this->google->events['cal1']));

        $this->google->failOn = [];
        $this->sync();
        $this->assertSame(["put cal1 ccstream{$bad->id}"], $this->google->calls);
    }

    public function test_quota_error_stops_the_run_and_the_next_one_resumes(): void
    {
        $first = $this->stream();
        $second = $this->stream(['video_id' => 'second', 'scheduled_at' => '2026-12-31 12:00:00']);
        $third = $this->stream(['video_id' => 'third', 'scheduled_at' => '2027-01-01 12:00:00']);
        $this->google->failOn["put cal1 ccstream{$second->id}"] = 429;
        $this->sync();
        $this->assertSame(["ccstream{$first->id}"], array_keys($this->google->events['cal1']));

        $this->google->failOn = [];
        $this->sync();
        $this->assertSame(["put cal1 ccstream{$second->id}", "put cal1 ccstream{$third->id}"], $this->google->calls);
    }
}

/** In-memory stand-in that records calls and can be told to fail one. */
class FakeGoogleCalendar extends GoogleCalendarService
{
    public bool $configured = true;

    /** @var list<string> */
    public array $calls = [];

    /** @var array<string, array<string, array>> */
    public array $events = [];

    /** @var array<string, int> call => status code */
    public array $failOn = [];

    private int $created = 0;

    public function __construct()
    {
        parent::__construct(null);
    }

    private function record(string $call): void
    {
        $this->calls[] = $call;
        if (isset($this->failOn[$call])) {
            throw new GoogleCalendarException('fail', $this->failOn[$call]);
        }
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function createCalendar(string $summary): string
    {
        $this->record("create {$summary}");

        return 'cal' . ++$this->created;
    }

    public function renameCalendar(string $id, string $summary): void
    {
        $this->record("rename {$id} {$summary}");
    }

    public function makePublic(string $id): void
    {
        $this->record("public {$id}");
    }

    public function deleteCalendar(string $id): void
    {
        $this->record("delete-calendar {$id}");
    }

    public function putEvent(string $calendarId, string $eventId, array $event, bool $exists): void
    {
        $this->record("put {$calendarId} {$eventId}" . ($exists ? ' exists' : ''));
        $this->events[$calendarId][$eventId] = $event;
    }

    public function deleteEvent(string $calendarId, string $eventId): void
    {
        $this->record("delete {$calendarId} {$eventId}");
        unset($this->events[$calendarId][$eventId]);
    }
}
