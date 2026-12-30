<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\Group;
use App\Models\ManualSchedule;
use App\Models\Stream;
use App\Services\GoogleCalendarService;
use Illuminate\Support\Carbon;

/** The events a group's Google calendar should hold right now, keyed by event id. */
final class CalendarEventBuilder
{
    // Google event ids may only use 0-9 and a-v.
    private const STREAM_PREFIX = 'ccstream';
    private const MANUAL_PREFIX = 'ccmanual';

    /**
     * @param  list<string>  $written  event ids already on the calendar
     * @return array<string, array> event id => Calendar API event body
     */
    public function forGroup(Group $group, array $written): array
    {
        $channelIds = Channel::active()
            ->whereHas('groups', fn ($g) => $g->whereIn('groups.id', $group->subtreeIds()))
            ->pluck('id');
        $since = now()->subDay();
        $writtenStreamIds = array_map(
            fn (string $id) => (int) substr($id, strlen(self::STREAM_PREFIX)),
            array_filter($written, fn (string $id) => str_starts_with($id, self::STREAM_PREFIX))
        );

        // Live streams count too: a Twitch slot or a manual entry is replaced by the
        // live row, and the event must not vanish the moment the stream starts.
        // Finished ones stay for a day, but only if they were on the calendar already.
        $streams = Stream::with('channel')
            ->whereIn('channel_id', $channelIds)
            ->where('type', 'stream')
            ->where('scheduled_at', '>=', $since)
            ->where(fn ($q) => $q->whereIn('status', ['upcoming', 'live'])->orWhereIn('id', $writtenStreamIds))
            ->orderBy('scheduled_at')
            ->get();
        $manuals = ManualSchedule::with('channel')
            ->whereIn('channel_id', $channelIds)
            ->where('scheduled_at', '>=', $since)
            ->orderBy('scheduled_at')
            ->get();

        $events = [];
        foreach ($streams as $stream) {
            $events[self::STREAM_PREFIX . $stream->id] = $this->event($stream->channel, $stream->title, $stream->url(), $stream->scheduled_at);
        }
        foreach ($manuals as $manual) {
            $events[self::MANUAL_PREFIX . $manual->id] = $this->event($manual->channel, $manual->title, $manual->linkUrl(), $manual->scheduled_at, $manual->is_all_day);
        }

        return $events;
    }

    private function event(Channel $channel, string $title, ?string $url, Carbon $startsAt, bool $allDay = false): array
    {
        $start = $startsAt->copy()->setTimezone(GoogleCalendarService::TIMEZONE);
        // The real length is unknown beforehand, so an hour stands in for it.
        // An all-day event's end date is exclusive.
        $end = $allDay ? $start->copy()->addDay() : $start->copy()->addHour();
        $time = fn (Carbon $at) => $allDay ? ['date' => $at->toDateString()] : ['dateTime' => $at->toIso8601String()];

        return [
            'summary' => "{$channel->name}｜{$title}",
            'description' => (string) $url,
            'start' => $time($start),
            'end' => $time($end),
        ];
    }
}
