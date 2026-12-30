<?php

namespace Tests\Feature\Api;

use App\Models\User;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TweetPreviewTest extends TestCase
{
    use RefreshDatabase;

    private const TWEET = 'https://x.com/some_user/status/1234567890123456789';

    public function test_guest_cannot_use_the_preview(): void
    {
        $this->getJson('/api/tweet-preview?url=' . urlencode(self::TWEET))->assertUnauthorized();
    }

    public function test_returns_text_time_and_photos_from_fxtwitter(): void
    {
        Http::fake(['api.fxtwitter.com/*' => Http::response(self::fxPost())]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/tweet-preview?url=' . urlencode(self::TWEET));

        $response->assertOk()->assertExactJson([
            'author_name' => 'Some User',
            'author_url' => 'https://twitter.com/some_user',
            'author_handle' => 'some_user',
            'text' => "今週の配信予定\n画像をチェック！",
            'posted_at' => '2026-09-16T12:00:00+00:00',
            // The photo that is not on X's image host is dropped.
            'photos' => [[
                'url' => 'https://pbs.twimg.com/media/AAA.jpg?name=orig',
                'thumb' => 'https://pbs.twimg.com/media/AAA.jpg?name=small',
            ]],
        ]);

        // The second look comes from the cache.
        $this->getJson('/api/tweet-preview?url=' . urlencode(self::TWEET))->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.fxtwitter.com/2/status/1234567890123456789'
            && $request->hasHeader('User-Agent', 'tweet-preview/1.0'));
    }

    public function test_photos_of_the_quoted_post_follow_its_own(): void
    {
        $post = self::fxPost();
        $post['status']['quote'] = ['type' => 'status', 'media' => ['photos' => [
            ['type' => 'photo', 'url' => 'https://pbs.twimg.com/media/QUOTED.jpg?name=orig'],
        ]]];
        Http::fake(['api.fxtwitter.com/*' => Http::response($post)]);

        $this->actingAs(User::factory()->create())
            ->getJson('/api/tweet-preview?url=' . urlencode(self::TWEET))
            ->assertOk()
            ->assertJsonCount(2, 'photos')
            ->assertJsonPath('photos.0.thumb', 'https://pbs.twimg.com/media/AAA.jpg?name=small')
            ->assertJsonPath('photos.1.thumb', 'https://pbs.twimg.com/media/QUOTED.jpg?name=small');
    }

    /** @dataProvider unusableFxResponses */
    public function test_falls_back_to_oembed(callable $fx): void
    {
        Http::fake(['api.fxtwitter.com/*' => $fx, 'publish.twitter.com/oembed*' => Http::response(self::oembed())]);

        $this->actingAs(User::factory()->create())
            ->getJson('/api/tweet-preview?url=' . urlencode(self::TWEET))
            ->assertOk()
            ->assertJson(['author_handle' => 'some_user', 'posted_at' => null, 'photos' => []]);
    }

    public static function unusableFxResponses(): array
    {
        return [
            'server error' => [fn () => Http::response('', 500)],
            'error code in a 200' => [fn () => Http::response(['code' => 404, 'status' => null])],
            'tombstone' => [fn () => Http::response(['code' => 200, 'status' => ['type' => 'tombstone', 'reason' => 'unavailable']])],
            'not json' => [fn () => Http::response('<html></html>')],
            'unreachable' => [fn () => throw new ConnectionException('timed out')],
            // Laravel passes a connection cut mid-transfer through as Guzzle's own exception.
            'cut off' => [fn ($request) => throw new RequestException('reset', $request->toPsrRequest())],
        ];
    }

    public function test_photos_appear_once_fxtwitter_recovers(): void
    {
        Http::fake([
            'api.fxtwitter.com/*' => Http::sequence()->push('', 500)->push(self::fxPost()),
            'publish.twitter.com/oembed*' => Http::response(self::oembed()),
        ]);
        $url = '/api/tweet-preview?url=' . urlencode(self::TWEET);

        $this->actingAs(User::factory()->create())->getJson($url)->assertJsonCount(0, 'photos');
        $this->travel(11)->minutes();
        $this->getJson($url)->assertJsonCount(1, 'photos');
    }

    public function test_reports_failure_when_both_sources_are_unreachable(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        $this->actingAs(User::factory()->create())
            ->getJson('/api/tweet-preview?url=' . urlencode(self::TWEET))
            ->assertStatus(502)
            ->assertJsonStructure(['message']);
    }

    public function test_returns_tweet_text_and_author_from_oembed(): void
    {
        Http::fake([
            'api.fxtwitter.com/*' => Http::response('', 500),
            'publish.twitter.com/oembed*' => Http::response(self::oembed()),
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->getJson('/api/tweet-preview?url=' . urlencode(self::TWEET));

        $response->assertOk()->assertJson([
            'author_name' => 'Some User',
            'author_url' => 'https://twitter.com/some_user',
            'author_handle' => 'some_user',
        ]);
        $this->assertSame("今夜21時から配信します！\n詳しくは https://t.co/xyz", $response->json('text'));

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://publish.twitter.com/oembed')
            && $request['url'] === 'https://twitter.com/some_user/status/1234567890123456789');
    }

    public function test_rejects_urls_that_are_not_tweets(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->getJson('/api/tweet-preview?url=' . urlencode('https://www.youtube.com/watch?v=abc'))
            ->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_reports_upstream_failure_without_crashing(): void
    {
        Http::fake(['*' => Http::response('', 404)]);

        $this->actingAs(User::factory()->create())
            ->getJson('/api/tweet-preview?url=' . urlencode(self::TWEET))
            ->assertStatus(404)
            ->assertJsonStructure(['message']);
    }

    private static function oembed(): array
    {
        return [
            'author_name' => 'Some User',
            'author_url' => 'https://twitter.com/some_user',
            'html' => '<blockquote class="twitter-tweet"><p lang="ja" dir="ltr">今夜21時から配信します！<br>詳しくは <a href="https://t.co/xyz">https://t.co/xyz</a></p>&mdash; Some User (@some_user) <a href="https://twitter.com/some_user/status/1234567890123456789">September 16, 2026</a></blockquote>',
        ];
    }

    private static function fxPost(): array
    {
        return ['code' => 200, 'status' => [
            'type' => 'status',
            'id' => '1234567890123456789',
            'text' => "今週の配信予定\n画像をチェック！",
            'created_timestamp' => 1789560000,
            'author' => ['name' => 'Some User', 'screen_name' => 'some_user'],
            'media' => ['photos' => [
                ['type' => 'photo', 'url' => 'https://pbs.twimg.com/media/AAA.jpg?name=orig', 'width' => 1200, 'height' => 675],
                ['type' => 'photo', 'url' => 'https://example.com/BBB.jpg', 'width' => 1200, 'height' => 675],
            ]],
        ]];
    }
}
