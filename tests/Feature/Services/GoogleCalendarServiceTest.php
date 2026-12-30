<?php

namespace Tests\Feature\Services;

use App\Services\GoogleCalendarException;
use App\Services\GoogleCalendarService;
use Google\Service\Calendar;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;

class GoogleCalendarServiceTest extends TestCase
{
    private array $history = [];

    private function service(Response ...$responses): GoogleCalendarService
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));
        $client = new \Google\Client();
        $client->setAccessToken(['access_token' => 'test', 'expires_in' => 3600, 'created' => time()]);
        $client->setHttpClient(new HttpClient(['handler' => $stack, 'http_errors' => false]));

        return new GoogleCalendarService(new Calendar($client));
    }

    private function reply(int $status, array $body = []): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body ?: new \stdClass()));
    }

    private function sent(): array
    {
        return array_map(fn ($h) => $h['request']->getMethod() . ' ' . $h['request']->getUri()->getPath(), $this->history);
    }

    public function test_without_credentials_it_is_not_configured(): void
    {
        $this->assertFalse((new GoogleCalendarService(null))->isConfigured());
    }

    public function test_creates_a_calendar_and_makes_it_publicly_readable(): void
    {
        $service = $this->service($this->reply(200, ['id' => 'abc@group.calendar.google.com']), $this->reply(200));

        $id = $service->createCalendar('グループ 配信予定');
        $service->makePublic($id);

        $this->assertSame('abc@group.calendar.google.com', $id);
        $body = json_decode((string) $this->history[0]['request']->getBody(), true);
        $this->assertSame(['summary' => 'グループ 配信予定', 'timeZone' => 'Asia/Tokyo'], $body);
        $acl = json_decode((string) $this->history[1]['request']->getBody(), true);
        $this->assertSame('reader', $acl['role']);
        $this->assertSame('default', $acl['scope']['type']);
    }

    public function test_new_event_already_on_google_is_updated_instead_of_duplicated(): void
    {
        $service = $this->service($this->reply(409), $this->reply(200));

        $service->putEvent('cal', 'ccstream1', ['summary' => 'x'], false);

        $this->assertSame(['POST /calendar/v3/calendars/cal/events', 'PUT /calendar/v3/calendars/cal/events/ccstream1'], $this->sent());
        $body = json_decode((string) $this->history[1]['request']->getBody(), true);
        $this->assertSame('confirmed', $body['status']);
    }

    public function test_known_event_missing_on_google_is_inserted_again(): void
    {
        $service = $this->service($this->reply(404), $this->reply(200));

        $service->putEvent('cal', 'ccstream1', ['summary' => 'x'], true);

        $this->assertSame(['PUT /calendar/v3/calendars/cal/events/ccstream1', 'POST /calendar/v3/calendars/cal/events'], $this->sent());
    }

    public function test_deleting_something_already_gone_is_fine(): void
    {
        $service = $this->service($this->reply(410), $this->reply(404));

        $service->deleteEvent('cal', 'ccstream1');
        $service->deleteCalendar('cal');

        $this->assertCount(2, $this->history);
    }

    /** @dataProvider errorCodes */
    public function test_only_problems_with_one_item_let_the_run_continue(int $status, bool $stops): void
    {
        try {
            $this->service($this->reply($status))->renameCalendar('cal', 'x');
            $this->fail('no exception');
        } catch (GoogleCalendarException $e) {
            $this->assertSame($stops, $e->stopsRun());
        }
    }

    public static function errorCodes(): array
    {
        return [[400, false], [404, false], [401, true], [403, true], [429, true], [503, true]];
    }
}
