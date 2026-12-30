<?php

namespace App\Services;

use Google\Service\Calendar;
use Google\Service\Calendar\AclRule;
use Google\Service\Calendar\Calendar as CalendarResource;
use Google\Service\Calendar\Event;

/** Thin wrapper over the Calendar API; every failure surfaces as GoogleCalendarException. */
class GoogleCalendarService
{
    public const TIMEZONE = 'Asia/Tokyo';

    /** @param  ?Calendar  $api  null when no service account key is registered */
    public function __construct(private ?Calendar $api)
    {
    }

    public function isConfigured(): bool
    {
        return $this->api !== null;
    }

    /** Cheapest authenticated call, to check the key and that the API is enabled. */
    public function ping(): void
    {
        $this->call(fn (Calendar $api) => $api->calendarList->listCalendarList(['maxResults' => 1]));
    }

    /** @return string the new calendar's id */
    public function createCalendar(string $summary): string
    {
        return $this->call(fn (Calendar $api) => $api->calendars->insert(
            new CalendarResource(['summary' => $summary, 'timeZone' => self::TIMEZONE])
        ))->getId();
    }

    public function renameCalendar(string $id, string $summary): void
    {
        $this->call(fn (Calendar $api) => $api->calendars->patch($id, new CalendarResource(['summary' => $summary])));
    }

    /** Anyone may read it; nobody but the service account may write. */
    public function makePublic(string $id): void
    {
        $this->call(fn (Calendar $api) => $api->acl->insert(
            $id,
            new AclRule(['role' => 'reader', 'scope' => ['type' => 'default']])
        ));
    }

    public function deleteCalendar(string $id): void
    {
        $this->ignoring([404, 410], fn () => $this->call(fn (Calendar $api) => $api->calendars->delete($id)));
    }

    /**
     * Write an event under a fixed id. $exists is what we believe; when Google
     * disagrees (a run died before saving, or someone removed it) use the other verb.
     */
    public function putEvent(string $calendarId, string $eventId, array $event, bool $exists): void
    {
        // "confirmed" also brings back an id that was deleted earlier.
        $body = $event + ['id' => $eventId, 'status' => 'confirmed'];
        $insert = fn () => $this->call(fn (Calendar $api) => $api->events->insert($calendarId, new Event($body)));
        $update = fn () => $this->call(fn (Calendar $api) => $api->events->update($calendarId, $eventId, new Event($body)));

        try {
            $exists ? $update() : $insert();
        } catch (GoogleCalendarException $e) {
            if ($exists && $e->getCode() === 404) {
                $insert();
            } elseif (! $exists && $e->getCode() === 409) {
                $update();
            } else {
                throw $e;
            }
        }
    }

    public function deleteEvent(string $calendarId, string $eventId): void
    {
        $this->ignoring([404, 410], fn () => $this->call(fn (Calendar $api) => $api->events->delete($calendarId, $eventId)));
    }

    private function call(\Closure $request): mixed
    {
        if ($this->api === null) {
            throw new GoogleCalendarException('Google カレンダーの鍵が登録されていません。');
        }

        try {
            return $request($this->api);
        } catch (\Google\Service\Exception $e) {
            $message = $e->getErrors()[0]['message'] ?? $e->getMessage();
            throw new GoogleCalendarException($message, (int) $e->getCode(), $e);
        } catch (\Throwable $e) {
            // Bad key, token refused, network down.
            throw new GoogleCalendarException($e->getMessage(), 0, $e);
        }
    }

    /** @param  list<int>  $codes */
    private function ignoring(array $codes, \Closure $request): void
    {
        try {
            $request();
        } catch (GoogleCalendarException $e) {
            if (! in_array($e->getCode(), $codes, true)) {
                throw $e;
            }
        }
    }
}
