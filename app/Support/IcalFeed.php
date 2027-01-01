<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Renders CalendarEventBuilder events as an iCalendar (RFC 5545) feed for iPhone / Mac subscriptions. */
final class IcalFeed
{
    /** Ten minutes before the start. */
    private const ALARM_TIMED = '-PT10M';

    /** All-day entries start at midnight, so ring at 9:00 that morning instead of 23:50 the night before. */
    private const ALARM_ALL_DAY = 'PT9H';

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
            $trigger = isset($event['start']['date']) ? self::ALARM_ALL_DAY : self::ALARM_TIMED;
            array_push($lines, 'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . $summary, "TRIGGER:{$trigger}", 'END:VALARM');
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
