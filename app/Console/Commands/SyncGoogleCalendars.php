<?php

namespace App\Console\Commands;

use App\Models\Channel;
use App\Models\GoogleCalendar;
use App\Models\Group;
use App\Services\GoogleCalendarException;
use App\Services\GoogleCalendarService;
use App\Support\CalendarEventBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Mirrors each group's upcoming streams to its public Google calendar, sending only
 * what changed since the last run. Every write is recorded at once, so a run cut
 * short (quota, network) is simply continued by the next.
 */
class SyncGoogleCalendars extends Command
{
    protected $signature = 'calendars:sync';

    protected $description = 'Mirror upcoming streams to the public Google calendar of each group';

    public function handle(GoogleCalendarService $google, CalendarEventBuilder $builder): int
    {
        if (! $google->isConfigured()) {
            $this->info('No Google Calendar key registered; nothing synced.');

            return self::SUCCESS;
        }

        try {
            foreach (GoogleCalendar::whereNull('group_id')->get() as $orphan) {
                $this->attempt("delete calendar {$orphan->calendar_id}", function () use ($google, $orphan) {
                    $google->deleteCalendar($orphan->calendar_id);
                    $orphan->delete();
                });
            }
            foreach (Group::with('googleCalendar')->orderBy('id')->get() as $group) {
                $this->attempt("group {$group->name}", fn () => $this->syncGroup($google, $builder, $group));
            }
        } catch (GoogleCalendarException $e) {
            $this->error("Stopped: {$e->getMessage()}");
            Log::error("calendars:sync stopped: {$e->getCode()} {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info('Done.');

        return self::SUCCESS;
    }

    private function syncGroup(GoogleCalendarService $google, CalendarEventBuilder $builder, Group $group): void
    {
        $summary = "{$group->name} 配信予定";
        $calendar = $group->googleCalendar;

        if (! $calendar) {
            $hasChannels = Channel::active()
                ->whereHas('groups', fn ($g) => $g->whereIn('groups.id', $group->subtreeIds()))
                ->exists();
            if (! $hasChannels) {
                return;
            }
            $calendar = GoogleCalendar::create([
                'group_id' => $group->id,
                'calendar_id' => $google->createCalendar($summary),
                'summary' => $summary,
            ]);
        }
        if ($calendar->summary !== $summary) {
            $google->renameCalendar($calendar->calendar_id, $summary);
            $calendar->update(['summary' => $summary]);
        }
        if (! $calendar->published_at) {
            $google->makePublic($calendar->calendar_id);
            $calendar->update(['published_at' => now()]);
        }

        $written = $calendar->events()->get()->keyBy('event_id');
        $wanted = $builder->forGroup($group, $written->keys()->all());

        foreach ($wanted as $eventId => $event) {
            $hash = sha1(json_encode($event));
            $row = $written->get($eventId);
            if ($row?->payload_hash === $hash) {
                continue;
            }
            $this->attempt("event {$eventId}", function () use ($google, $calendar, $eventId, $event, $hash, $row) {
                $google->putEvent($calendar->calendar_id, $eventId, $event, $row !== null);
                $calendar->events()->updateOrCreate(['event_id' => $eventId], ['payload_hash' => $hash]);
            });
        }
        foreach ($written->diffKeys($wanted) as $eventId => $row) {
            $this->attempt("delete event {$eventId}", function () use ($google, $calendar, $eventId, $row) {
                $google->deleteEvent($calendar->calendar_id, $eventId);
                $row->delete();
            });
        }
    }

    /** Log and move on when only this item is at fault; let anything wider end the run. */
    private function attempt(string $what, \Closure $work): void
    {
        try {
            $work();
        } catch (GoogleCalendarException $e) {
            if ($e->stopsRun()) {
                throw $e;
            }
            $this->error("Failed: {$what}: {$e->getMessage()}");
            Log::error("calendars:sync failed for {$what}: {$e->getCode()} {$e->getMessage()}");
        }
    }
}
