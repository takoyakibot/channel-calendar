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
}
