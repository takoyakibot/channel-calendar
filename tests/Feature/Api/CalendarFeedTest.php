<?php

namespace Tests\Feature\Api;

use App\Models\Channel;
use App\Models\Group;
use App\Models\ManualSchedule;
use App\Models\Stream;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CalendarFeedTest extends TestCase
{
    use RefreshDatabase;

    private Channel $channel;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-31 03:00:00');
        $parent = Group::factory()->create(['name' => '親グループ', 'slug' => 'aaaa']);
        $child = Group::factory()->create(['name' => '子', 'slug' => 'bbbb', 'parent_id' => $parent->id]);
        $this->channel = Channel::factory()->create(['name' => 'メンバー']);
        $child->channels()->attach($this->channel);
    }

    private function stream(array $attributes = []): Stream
    {
        return Stream::factory()->create($attributes + [
            'channel_id' => $this->channel->id, 'title' => '雑談', 'video_id' => 'abcdefghijk',
            'type' => 'stream', 'scheduled_at' => '2026-12-31 12:00:00',
        ]);
    }

    /** The feed with folded lines joined again. */
    private function feed(string $path = 'aaaa'): string
    {
        $response = $this->get("/api/ical/{$path}.ics")->assertOk();
        $this->assertSame('text/calendar; charset=utf-8', strtolower($response->headers->get('Content-Type')));

        return str_replace("\r\n ", '', $response->getContent());
    }

    public function test_timed_stream_carries_a_ten_minute_alarm(): void
    {
        $stream = $this->stream();
        $feed = $this->feed();

        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n", $feed);
        $this->assertStringEndsWith("END:VCALENDAR\r\n", $feed);
        foreach ([
            'X-WR-CALNAME:親グループ 配信予定', "UID:ccstream{$stream->id}@localhost", 'SUMMARY:メンバー｜雑談',
            'DTSTART:20261231T120000Z', 'DTEND:20261231T130000Z', 'URL:https://www.youtube.com/watch?v=abcdefghijk',
            "BEGIN:VALARM\r\nACTION:DISPLAY\r\nDESCRIPTION:メンバー｜雑談\r\nTRIGGER:-PT10M\r\nEND:VALARM",
        ] as $expected) {
            $this->assertStringContainsString($expected . "\r\n", $feed);
        }
    }

    public function test_all_day_entry_uses_the_japanese_date_and_rings_at_nine_that_morning(): void
    {
        ManualSchedule::create([
            'user_id' => User::factory()->create(['name' => '登録した人'])->id, 'channel_id' => $this->channel->id,
            'title' => '歌枠', 'scheduled_at' => '2026-12-31 15:00:00', 'is_all_day' => true,
        ]);
        $feed = $this->feed('aaaa/bbbb');

        $this->assertStringContainsString("DTSTART;VALUE=DATE:20270101\r\nDTEND;VALUE=DATE:20270102\r\n", $feed);
        $this->assertStringContainsString("TRIGGER:PT9H\r\n", $feed);
        $this->assertStringNotContainsString('-PT10M', $feed);
        $this->assertStringNotContainsString('登録した人', $feed);
    }

    public function test_text_is_escaped_and_long_lines_are_folded_without_breaking_characters(): void
    {
        $title = "a,b;c\\d\nBEGIN:VEVENT" . str_repeat('配信😀', 30);
        $this->stream(['title' => $title]);

        $raw = $this->get('/api/ical/aaaa.ics')->getContent();
        foreach (explode("\r\n", $raw) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
            $this->assertTrue(mb_check_encoding($line, 'UTF-8'));
        }
        $this->assertStringContainsString('SUMMARY:メンバー｜a\\,b\\;c\\\\d\\nBEGIN:VEVENT' . str_repeat('配信😀', 30), $this->feed());
        $this->assertSame(1, preg_match_all('/^BEGIN:VEVENT/m', $raw));
    }

    public function test_empty_group_is_a_valid_feed_and_unknown_group_is_404(): void
    {
        $this->assertStringNotContainsString('VEVENT', $this->feed());
        $this->get('/api/ical/nope.ics')->assertNotFound();
        $this->get('/api/ical/bbbb.ics')->assertNotFound();
    }
}
