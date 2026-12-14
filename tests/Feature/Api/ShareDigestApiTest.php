<?php

namespace Tests\Feature\Api;

use App\Models\Channel;
use App\Models\Group;
use App\Models\ManualSchedule;
use App\Models\Stream;
use App\Models\User;
use App\Support\StreamDigest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ShareDigestApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_the_groups_digest_as_of_the_request(): void
    {
        $this->travelTo(Carbon::parse('2026-09-25 03:00:00', 'UTC')); // 12:00 JST, Friday
        $group = Group::factory()->create(['name' => 'テストG', 'slug' => 'aaaa']);
        $member = Channel::factory()->create(['short_name' => '奈煌']);
        $outsider = Channel::factory()->create(['short_name' => '部外者']);
        $group->channels()->attach($member);
        Stream::factory()->create(['channel_id' => $member->id, 'status' => 'live', 'title' => '朝活', 'scheduled_at' => '2026-09-25 02:00:00']);
        Stream::factory()->create(['channel_id' => $member->id, 'status' => 'upcoming', 'title' => '夜の雑談', 'scheduled_at' => '2026-09-25 11:00:00']);
        Stream::factory()->create(['channel_id' => $member->id, 'status' => 'upcoming', 'title' => 'メン限', 'scheduled_at' => '2026-09-25 12:00:00', 'is_members_only' => true]);
        Stream::factory()->create(['channel_id' => $outsider->id, 'status' => 'upcoming', 'title' => '別の配信', 'scheduled_at' => '2026-09-25 12:00:00']);

        $this->getJson('/api/share-digest?group=aaaa')
            ->assertOk()
            ->assertExactJson(['text' => implode("\n", [
                '📅 テストG 9/25(金) の配信予定',
                '🔴 配信中 奈煌 / 朝活',
                '20:00 奈煌 / 夜の雑談',
                '21:00 奈煌 / 🔒 メン限',
                url('/aaaa'),
            ])]);
    }

    public function test_channel_names_can_be_left_out(): void
    {
        $this->travelTo(Carbon::parse('2026-09-25 03:00:00', 'UTC'));
        $group = Group::factory()->create(['name' => 'テストG', 'slug' => 'aaaa']);
        $member = Channel::factory()->create(['short_name' => '奈煌']);
        $group->channels()->attach($member);
        Stream::factory()->create(['channel_id' => $member->id, 'status' => 'upcoming', 'title' => '夜の雑談', 'scheduled_at' => '2026-09-25 11:00:00']);

        $this->getJson('/api/share-digest?group=aaaa&channels=0')
            ->assertOk()
            ->assertExactJson(['text' => implode("\n", [
                '📅 テストG 9/25(金) の配信予定',
                '20:00 夜の雑談',
                url('/aaaa'),
            ])]);
    }

    public function test_manual_schedules_still_ahead_are_listed_in_order(): void
    {
        $this->travelTo(Carbon::parse('2026-09-25 03:00:00', 'UTC')); // 12:00 JST, Friday
        $group = Group::factory()->create(['name' => 'テストG', 'slug' => 'aaaa']);
        $member = Channel::factory()->create(['short_name' => '奈煌']);
        $outsider = Channel::factory()->create(['short_name' => '部外者']);
        $group->channels()->attach($member);
        $user = User::factory()->create();
        $manual = fn (array $attrs) => ManualSchedule::create(['user_id' => $user->id, 'channel_id' => $member->id, ...$attrs]);

        Stream::factory()->create(['channel_id' => $member->id, 'status' => 'upcoming', 'title' => '夜の雑談', 'scheduled_at' => '2026-09-25 11:00:00']);
        $manual(['title' => 'TikTok LIVE', 'scheduled_at' => '2026-09-25 13:00:00', 'platform' => 'tiktok']);
        $manual(['title' => '今日のどこかで', 'scheduled_at' => '2026-09-24 15:00:00', 'is_all_day' => true]); // 9/25 00:00 JST
        $manual(['title' => '明日のどこかで', 'scheduled_at' => '2026-09-25 15:00:00', 'is_all_day' => true]); // 9/26 00:00 JST
        $manual(['title' => 'もう過ぎた', 'scheduled_at' => '2026-09-25 02:00:00']);
        $manual(['title' => '昨日のどこかで', 'scheduled_at' => '2026-09-23 15:00:00', 'is_all_day' => true]);
        ManualSchedule::create(['user_id' => $user->id, 'channel_id' => $outsider->id, 'title' => '別の予定', 'scheduled_at' => '2026-09-25 12:00:00']);

        $this->getJson('/api/share-digest?group=aaaa')
            ->assertOk()
            ->assertExactJson(['text' => implode("\n", [
                '📅 テストG 9/25(金) の配信予定',
                '終日 奈煌 / 今日のどこかで',
                '20:00 奈煌 / 夜の雑談',
                '22:00 奈煌 / TikTok LIVE',
                '9/26 終日 奈煌 / 明日のどこかで',
                url('/aaaa'),
            ])]);
    }

    public function test_the_daily_post_leaves_manual_schedules_out(): void
    {
        $this->travelTo(Carbon::parse('2026-09-25 03:00:00', 'UTC'));
        $channel = Channel::factory()->create(['short_name' => '奈煌']);
        ManualSchedule::create(['user_id' => User::factory()->create()->id, 'channel_id' => $channel->id, 'title' => '手動の予定', 'scheduled_at' => '2026-09-25 11:00:00']);

        $this->assertNull(StreamDigest::current());
        $this->assertStringContainsString('20:00 奈煌 / 手動の予定', StreamDigest::current(withManual: true));
    }

    public function test_returns_null_text_when_nothing_is_live_or_reserved(): void
    {
        Group::factory()->create(['slug' => 'aaaa']);

        $this->getJson('/api/share-digest?group=aaaa')
            ->assertOk()
            ->assertExactJson(['text' => null]);
    }

    public function test_unknown_group_returns_404(): void
    {
        $this->getJson('/api/share-digest?group=nope')->assertNotFound();
    }
}
