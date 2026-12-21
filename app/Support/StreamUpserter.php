<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\Stream;
use Illuminate\Support\Carbon;

/**
 * Writes one videos.list detail (YouTubeService::getVideoDetails) to the streams
 * table. Shared by streams:fetch, streams:backfill and streams:refresh so the
 * stream / upload / short rules live in one place.
 */
final class StreamUpserter
{
    /**
     * @param  ?Carbon  $windowStart  ended videos older than this are skipped (null: keep everything)
     * @param  ?bool  $membersOnly  true/false from playlist evidence; null leaves the stored flag alone
     * @param  ?Stream  $existing  the row for this video when the caller already loaded it (saves a lookup)
     * @return ?Stream the saved row, or null when the detail was skipped
     */
    public function upsert(Channel $channel, array $detail, ?Carbon $windowStart = null, ?bool $membersOnly = null, ?Stream $existing = null): ?Stream
    {
        if ($detail['is_broadcast']) {
            // Broadcasts without a schedule (no scheduledStartTime, no actualStartTime) are unusable.
            if ($detail['scheduled_at'] === null) {
                return null;
            }
            $type = 'stream';
            // Once it has gone live, the real start replaces the schedule: a frame
            // reserved days ahead and used later would otherwise stretch one bar from
            // the stale schedule to the real end, and a late start would sit at a time
            // nobody was live.
            $scheduledAt = $detail['actual_start_at'] ?? $detail['scheduled_at'];
        } else {
            $scheduledAt = $detail['published_at'] ?? null;
            if ($scheduledAt === null) {
                return null;
            }
            $type = (($detail['duration_seconds'] ?? null) !== null && $detail['duration_seconds'] <= 180)
                ? 'short'
                : 'upload';
            $detail['status'] = 'completed';
        }

        if ($windowStart !== null && $detail['status'] === 'completed' && Carbon::parse($scheduledAt)->lt($windowStart)) {
            return null;
        }

        $attributes = [
            'channel_id' => $channel->id,
            'title' => $detail['title'],
            'thumbnail_url' => $detail['thumbnail_url'],
            'scheduled_at' => $scheduledAt,
            'actual_start_at' => $detail['actual_start_at'],
            'actual_end_at' => $detail['actual_end_at'],
            'status' => $detail['status'],
            'type' => $type,
            // YouTube reports P0D while a broadcast is live; keep null until it is real.
            'duration_seconds' => ($detail['duration_seconds'] ?? null) ?: null,
        ];
        if ($membersOnly !== null) {
            $attributes['is_members_only'] = $membersOnly;
        }

        $stream = $existing ?? Stream::firstOrNew(['video_id' => $detail['video_id']]);
        $stream->fill($attributes);
        // streams:fetch re-reads the same two weeks of videos every 30 minutes; an
        // unchanged row is written only to renew verified_at, and only once a day.
        if (! $stream->exists || $stream->isDirty() || $stream->verified_at === null || $stream->verified_at->lt(now()->subDay())) {
            $stream->verified_at = now();
            $stream->save();
        }

        return $stream;
    }
}
