<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Resolves a tweet URL to its text, author, time and photos, so volunteers can
 * pre-fill a manual schedule from an announcement post. FxTwitter (no API key)
 * knows the most but is unofficial, so X's public oEmbed endpoint, which has only
 * the text and author, stands in whenever it fails. Fetched server-side to avoid
 * CORS and to cache per tweet.
 */
class TweetPreviewController extends Controller
{
    private const TWEET_URL = '~^https?://(?:www\.|mobile\.)?(?:x\.com|twitter\.com)/([A-Za-z0-9_]{1,15})/status/(\d+)~i';

    /** FxTwitter refuses requests without a User-Agent. */
    private const USER_AGENT = 'tweet-preview/1.0';

    public function show(Request $request): JsonResponse
    {
        $request->validate(['url' => 'required|string|max:2048']);

        if (! preg_match(self::TWEET_URL, trim($request->url), $m)) {
            throw ValidationException::withMessages(['url' => 'X（Twitter）の投稿 URL を指定してください。']);
        }
        [, $handle, $id] = $m;

        $key = 'tweet-preview:v3:' . $id;
        $result = Cache::get($key);
        if ($result === null) {
            if ($result = $this->fromFxTwitter($id, $handle)) {
                Cache::put($key, $result, now()->addDay());
            } else {
                $result = $this->fromOembed($id, $handle);
                if (! isset($result['error'])) {
                    // Kept only briefly, so the photos show up once FxTwitter is back.
                    Cache::put($key, $result, now()->addMinutes(10));
                }
            }
        }

        if (isset($result['error'])) {
            $status = $result['error'] === 404 ? 404 : 502;

            return response()->json(['message' => $status === 404
                ? '投稿が見つかりません（削除済み・非公開の可能性があります）。'
                : 'X から投稿を取得できませんでした。'], $status);
        }

        return response()->json($result);
    }

    /** @return array<string, mixed>|null null when FxTwitter did not give a usable post */
    private function fromFxTwitter(string $id, string $handle): ?array
    {
        try {
            $response = Http::timeout(5)->withUserAgent(self::USER_AGENT)->acceptJson()
                ->get('https://api.fxtwitter.com/2/status/' . $id);
        } catch (ConnectionException|TransferException) {
            return null;
        }

        $status = $response->json('status');
        // The body's code mirrors the real outcome even when the HTTP status is 200;
        // a post that can't be shown comes back as a "tombstone" instead of a status.
        if (! $response->successful() || $response->json('code') !== 200
            || ! is_array($status) || ($status['type'] ?? null) !== 'status' || ! is_string($status['text'] ?? null)) {
            return null;
        }

        $handle = $status['author']['screen_name'] ?? $handle;
        $timestamp = $status['created_timestamp'] ?? null;

        return [
            'author_name' => $status['author']['name'] ?? null,
            'author_url' => 'https://twitter.com/' . $handle,
            'author_handle' => $handle,
            'text' => trim($status['text']),
            'posted_at' => is_numeric($timestamp) ? CarbonImmutable::createFromTimestampUTC((int) $timestamp)->toIso8601String() : null,
            // An announcement is often a quote of the post that carries the picture.
            'photos' => array_merge(
                self::photos($status['media']['photos'] ?? []),
                self::photos($status['quote']['media']['photos'] ?? []),
            ),
        ];
    }

    /** @return array<string, mixed> the preview, or ['error' => HTTP status] */
    private function fromOembed(string $id, string $handle): array
    {
        try {
            $response = Http::timeout(8)->acceptJson()->get('https://publish.twitter.com/oembed', [
                'url' => "https://twitter.com/{$handle}/status/{$id}",
                'omit_script' => 1,
                'lang' => 'ja',
                'dnt' => 1,
            ]);
        } catch (ConnectionException|TransferException) {
            return ['error' => 502];
        }

        if (! $response->successful()) {
            return ['error' => $response->status()];
        }

        $authorUrl = (string) $response->json('author_url');

        return [
            'author_name' => $response->json('author_name'),
            'author_url' => $authorUrl,
            // Handle from the canonical author URL (falls back to the one in the pasted URL).
            'author_handle' => preg_match('~(?:x\.com|twitter\.com)/([A-Za-z0-9_]{1,15})~i', $authorUrl, $am) ? $am[1] : $handle,
            'text' => self::extractText((string) $response->json('html')),
            'posted_at' => null,
            'photos' => [],
        ];
    }

    /**
     * The page loads these straight from X, so only X's own image host is let through.
     *
     * @return list<array{url: string, thumb: string}>
     */
    private static function photos(mixed $photos): array
    {
        $out = [];
        foreach (is_array($photos) ? $photos : [] as $photo) {
            $url = $photo['url'] ?? null;
            if (is_string($url) && preg_match('~^(https://pbs\.twimg\.com/[^?#]+)(?:\?([^#]*))?$~', $url, $m)) {
                parse_str($m[2] ?? '', $query);
                $out[] = ['url' => $url, 'thumb' => $m[1] . '?' . http_build_query(['name' => 'small'] + $query)];
            }
        }

        return $out;
    }

    /** The oEmbed HTML wraps the post body in a single <p>; turn it back into plain text. */
    private static function extractText(string $html): string
    {
        $body = preg_match('~<p[^>]*>(.*?)</p>~is', $html, $m) ? $m[1] : $html;
        $body = preg_replace('~<br\s*/?>~i', "\n", $body);
        $body = strip_tags($body);
        $body = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim($body);
    }
}
