<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use App\Models\Channel;
use Carbon\CarbonImmutable;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Collection;

/**
 * Reads a pasted schedule announcement ("今週の配信予定 …") into manual-entry
 * candidates with Claude, on the user's own API key. Nothing is saved here: the
 * person checks and edits the candidates before they are registered one by one.
 */
class ScheduleExtractor
{
    public const MODEL = 'claude-haiku-5-5';

    /** Announcements are written in Japan time. */
    public const TIMEZONE = 'Asia/Tokyo';

    /**
     * Check that a key is accepted, without spending tokens (looking up a model is free).
     *
     * @throws ScheduleExtractorException
     */
    public function verifyKey(string $apiKey): void
    {
        $this->call(fn (Client $client) => $client->models->retrieve(self::MODEL), $apiKey);
    }

    /**
     * @param  Collection<int, Channel>  $channels  the channels the text may mention, aliases loaded
     * @return list<array{channel_id: ?int, channel_text: string, date: string, time: ?string, title: string, platform: ?string}>
     *
     * @throws ScheduleExtractorException
     */
    public function extract(string $apiKey, string $text, Collection $channels, CarbonImmutable $now): array
    {
        $message = $this->call(fn (Client $client) => $client->messages->create(
            model: self::MODEL,
            maxTokens: 8000,
            system: $this->systemPrompt($channels),
            messages: [['role' => 'user', 'content' => $this->userPrompt($text, $now)]],
            outputConfig: [
                'effort' => 'low',
                'format' => ['type' => 'json_schema', 'schema' => self::schema()],
            ],
        ), $apiKey);

        if ($message->stopReason === 'refusal') {
            throw new ScheduleExtractorException('この文章は読み取れませんでした。');
        }
        if ($message->stopReason === 'max_tokens') {
            throw new ScheduleExtractorException('予定が多すぎて読み切れませんでした。文章を分けてお試しください。');
        }

        $json = null;
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $json = json_decode($block->text, true);
                break;
            }
        }
        if (! is_array($json) || ! isset($json['schedules']) || ! is_array($json['schedules'])) {
            throw new ScheduleExtractorException('読み取り結果を解釈できませんでした。もう一度お試しください。');
        }

        return $this->normalize($json['schedules'], $channels);
    }

    /**
     * Keep only well-formed rows, and drop channel ids the model made up.
     *
     * @param  Collection<int, Channel>  $channels
     */
    public function normalize(array $rows, Collection $channels): array
    {
        $known = $channels->pluck('id')->map(fn ($id) => (int) $id)->all();
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $date = (string) ($row['date'] ?? '');
            $title = trim((string) ($row['title'] ?? ''));
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                continue;
            }
            $time = (string) ($row['time'] ?? '');
            if (preg_match('/^(\d{1,2}):(\d{2})$/', $time, $m) && (int) $m[1] < 24 && (int) $m[2] < 60) {
                $time = sprintf('%02d:%02d', $m[1], $m[2]);
            } else {
                $time = null;
            }
            $channelId = (int) ($row['channel_id'] ?? 0);

            $out[] = [
                'channel_id' => in_array($channelId, $known, true) ? $channelId : null,
                'channel_text' => mb_substr(trim((string) ($row['channel_text'] ?? '')), 0, 100),
                'date' => $date,
                'time' => $time,
                'title' => mb_substr($title, 0, 255),
                'platform' => ($row['platform'] ?? '') === 'tiktok' ? 'tiktok' : null,
            ];
        }

        return $out;
    }

    public static function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'schedules' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'channel_id' => ['type' => 'integer', 'description' => 'ID from the channel list; 0 when no channel clearly matches'],
                            'channel_text' => ['type' => 'string', 'description' => 'Who the stream is by, as written in the text'],
                            'date' => ['type' => 'string', 'description' => 'YYYY-MM-DD, Japan time'],
                            'time' => ['type' => 'string', 'description' => 'HH:MM (24h, Japan time), or an empty string when no start time is given'],
                            'title' => ['type' => 'string', 'description' => 'Stream title or content'],
                            'platform' => ['type' => 'string', 'enum' => ['youtube_twitch', 'tiktok']],
                        ],
                        'required' => ['channel_id', 'channel_text', 'date', 'time', 'title', 'platform'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['schedules'],
            'additionalProperties' => false,
        ];
    }

    /** @param  Collection<int, Channel>  $channels */
    private function systemPrompt(Collection $channels): string
    {
        $list = $channels->map(function (Channel $c) {
            $names = collect([$c->short_name])->merge($c->aliases->pluck('alias'))->filter()->unique()->implode(', ');

            return $c->id . ': ' . $c->name . ($names !== '' ? ' (also: ' . $names . ')' : '');
        })->implode("\n");

        return <<<PROMPT
        You turn a streamer's schedule announcement, pasted by a fan, into calendar entries.
        The text is usually Japanese, and every date and time in it is Japan time.

        - One entry per stream. Skip days off (休み, おやすみ) and anything that is not a stream.
        - Resolve relative or partial dates (今日, 明日, 来週火曜, 12/24(水)) against the date given with the text. A date without a year is the next such date from that day.
        - Times past midnight written as 25:00 and so on belong to the next day: 25:30 on the 3rd is 01:30 on the 4th.
        - Leave time empty when no start time is given (未定, 夜, 夕方, etc.).
        - title: the stream's title or content as written, without the date, time or streamer name. If none is given, use a short description such as 雑談 when the text says so, or 配信.
        - channel_id: the channel below that the stream is by. When the text names no streamer, it is by the announcement's author; if that is unclear, or no channel matches, use 0.
        - platform: tiktok only when the text says TikTok; otherwise youtube_twitch.

        Channels:
        {$list}
        PROMPT;
    }

    private function userPrompt(string $text, CarbonImmutable $now): string
    {
        $today = $now->setTimezone(self::TIMEZONE);
        $weekday = ['日', '月', '火', '水', '木', '金', '土'][$today->dayOfWeek];

        return 'Today is ' . $today->format('Y-m-d') . " ({$weekday}).\n\n<announcement>\n" . $text . "\n</announcement>";
    }

    /**
     * @template T
     *
     * @param  callable(Client): T  $request
     * @return T
     *
     * @throws ScheduleExtractorException
     */
    private function call(callable $request, string $apiKey): mixed
    {
        $client = new Client(apiKey: $apiKey, requestOptions: [
            'transporter' => new GuzzleClient(['timeout' => 60.0]),
            'maxRetries' => 1,
        ]);

        try {
            return $request($client);
        } catch (APIStatusException $e) {
            throw new ScheduleExtractorException(match ($e->getType()) {
                'authentication_error' => 'API キーが無効です。設定から登録し直してください。',
                'permission_error' => 'この API キーでは利用できません。キーの権限を確認してください。',
                'rate_limit_error' => 'API キーの利用上限に達しました。少し待ってからお試しください。',
                'overloaded_error' => 'Claude が混み合っています。少し待ってからお試しください。',
                // Usually "credit balance is too low": the person's own account, so show it as is.
                default => 'Claude API でエラーが起きました：' . $e->getMessage(),
            }, previous: $e);
        } catch (APIConnectionException $e) {
            throw new ScheduleExtractorException('Claude API に接続できませんでした。時間をおいてお試しください。', previous: $e);
        }
    }
}
