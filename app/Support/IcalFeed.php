<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Renders CalendarEventBuilder events as an iCalendar (RFC 5545) feed for iPhone / Mac subscriptions. */
final class IcalFeed
{
    private const ALARM_MINUTES = 10;

    /** @param  array<string, array>  $events  event id => Calendar API event body */
    public function render(string $name, array $events, string $host): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Channel Calendar//JA',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $this->text($name),
            'X-WR-TIMEZONE:Asia/Tokyo',
            // Hints only: the device's own fetch setting decides.
            'REFRESH-INTERVAL;VALUE=DURATION:PT15M',
            'X-PUBLISHED-TTL:PT15M',
        ];
        $stamp = now()->utc()->format('Ymd\THis\Z');
        foreach ($events as $id => $event) {
            $summary = $this->text($event['summary']);
            array_push($lines, 'BEGIN:VEVENT', "UID:{$id}@{$host}", "DTSTAMP:{$stamp}", 'SUMMARY:' . $summary, $this->time('DTSTART', $event['start']), $this->time('DTEND', $event['end']));
            if ($event['description'] !== '') {
                $lines[] = 'DESCRIPTION:' . $this->text($event['description']);
                $lines[] = 'URL:' . preg_replace('/[\x00-\x20\x7F]/', '', $event['description']);
            }
            // Ten minutes before an all-day entry would ring at 23:50 the night before.
            if (isset($event['start']['dateTime'])) {
                array_push($lines, 'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . $summary, 'TRIGGER:-PT' . self::ALARM_MINUTES . 'M', 'END:VALARM');
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return implode('', array_map(fn (string $line) => $this->fold($line) . "\r\n", $lines));
    }

    /** @param  array{date?: string, dateTime?: string}  $at */
    private function time(string $property, array $at): string
    {
        return isset($at['date'])
            ? "{$property};VALUE=DATE:" . str_replace('-', '', $at['date'])
            : "{$property}:" . Carbon::parse($at['dateTime'])->utc()->format('Ymd\THis\Z');
    }

    private function text(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'], $value);
    }

    /** Lines may be 75 bytes at most; continuation lines start with a space. */
    private function fold(string $line): string
    {
        $parts = [];
        while (strlen($line) > 74) {
            $part = mb_strcut($line, 0, 74, 'UTF-8');
            $parts[] = $part;
            $line = substr($line, strlen($part));
        }
        $parts[] = $line;

        return implode("\r\n ", $parts);
    }
}
