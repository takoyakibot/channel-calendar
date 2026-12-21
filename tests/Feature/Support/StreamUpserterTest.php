<?php

namespace Tests\Feature\Support;

use App\Models\Channel;
use App\Models\Stream;
use App\Support\StreamUpserter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StreamUpserterTest extends TestCase
{
    use RefreshDatabase;

    private function detail(array $over = []): array
    {
        return array_merge([
            'video_id' => 'v1', 'title' => '【雑談】おはよう', 'thumbnail_url' => 'https://i.ytimg.com/v1.jpg',
            'is_broadcast' => true, 'scheduled_at' => '2026-12-01T12:00:00Z', 'actual_start_at' => null, 'actual_end_at' => null,
            'status' => 'upcoming', 'published_at' => '2026-11-30T12:00:00Z', 'duration_seconds' => null,
        ], $over);
    }

    private function writes(callable $fn): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $fn();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->filter(fn ($q) => preg_match('/^\s*(update|insert)/i', $q['query']))->count();
    }

    public function test_an_unchanged_video_is_not_written_again_until_its_verification_is_a_day_old(): void
    {
        $channel = Channel::factory()->create();
        $upserter = new StreamUpserter();
        $upserter->upsert($channel, $this->detail());

        $this->assertSame(0, $this->writes(fn () => $upserter->upsert($channel, $this->detail(), null, null, Stream::first())));
        $this->assertSame(0, $this->writes(fn () => $upserter->upsert($channel, $this->detail())));

        // A change is saved at once, and renews the verification.
        $this->assertSame(1, $this->writes(fn () => $upserter->upsert($channel, $this->detail(['status' => 'live']))));
        $this->assertSame('live', Stream::first()->status);

        // Unchanged but verified more than a day ago: written to renew verified_at.
        Stream::query()->update(['verified_at' => now()->subDays(2)]);
        $this->assertSame(1, $this->writes(fn () => $upserter->upsert($channel, $this->detail(['status' => 'live']))));
        $this->assertTrue(Stream::first()->verified_at->gt(now()->subMinute()));
    }

    public function test_a_broadcast_started_on_another_day_than_its_schedule_is_placed_at_its_actual_start(): void
    {
        $channel = Channel::factory()->create();
        $upserter = new StreamUpserter();

        // A frame reserved for 12/16 and used on 12/21: the stale schedule would make
        // the calendar draw one bar across five days.
        $upserter->upsert($channel, $this->detail([
            'scheduled_at' => '2026-12-16T03:56:27Z', 'actual_start_at' => '2026-12-20T16:09:01Z',
            'actual_end_at' => '2026-12-20T16:49:12Z', 'status' => 'completed',
        ]));
        $this->assertSame('2026-12-20 16:09:01', Stream::first()->scheduled_at->utc()->format('Y-m-d H:i:s'));

        // A late start on the same day (JST) keeps its announced schedule.
        $upserter->upsert($channel, $this->detail([
            'video_id' => 'v2', 'scheduled_at' => '2026-12-01T00:00:00Z', 'actual_start_at' => '2026-12-01T14:30:00Z', 'status' => 'live',
        ]));
        $this->assertSame('2026-12-01 00:00:00', Stream::where('video_id', 'v2')->first()->scheduled_at->utc()->format('Y-m-d H:i:s'));

        // Ten minutes late, but past midnight JST (23:55 → 00:05): placed on the day it went live.
        $upserter->upsert($channel, $this->detail([
            'video_id' => 'v3', 'scheduled_at' => '2026-12-01T14:55:00Z', 'actual_start_at' => '2026-12-01T15:05:00Z', 'status' => 'live',
        ]));
        $this->assertSame('2026-12-01 15:05:00', Stream::where('video_id', 'v3')->first()->scheduled_at->utc()->format('Y-m-d H:i:s'));
    }
}
