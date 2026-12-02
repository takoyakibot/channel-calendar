<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\IgnoredTerm;
use App\Models\Setting;
use App\Models\Stream;
use App\Models\Tag;
use App\Models\TagAlias;
use App\Models\UnmatchedTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Applies the tag dictionary to stream titles and keeps the list of bracket
 * terms nobody has classified yet.
 *
 * Matching looks at the whole title (not just the 【…】 parts), so "マイクラみたいな
 * ゲーム" gets Minecraft too — accepted; admins can remove a wrong tag. New
 * candidate terms, on the other hand, are only taken from inside 【…】.
 */
class StreamTagger
{
    /** @var array<int, array{alias: string, tag_id: int, ascii: bool}> */
    private array $dictionary = [];

    /** @var array<int, string> */
    private array $ignored = [];

    /** @var \Illuminate\Support\Collection<int, Channel> */
    private $channels;

    /** The category given to a stream whose title names another member. */
    public const COLLAB_TAG = 'コラボ';

    public function __construct()
    {
        $this->reload();
    }

    public function reload(): void
    {
        $this->dictionary = TagAlias::query()->get(['alias', 'tag_id'])
            ->map(fn (TagAlias $a) => ['alias' => $a->alias, 'tag_id' => (int) $a->tag_id, 'ascii' => TermNormalizer::isAscii($a->alias)])
            ->all();
        $this->ignored = IgnoredTerm::pluck('term')->all();
        $this->channels = Channel::with('aliases')->get();
    }

    /** Streams that mention another registered member are collabs; the tag is created on first use. */
    private function collabTagId(): int
    {
        static $id = null;
        if ($id === null || ! Tag::whereKey($id)->exists()) {
            $tag = Tag::where('name', self::COLLAB_TAG)->first() ?? Tag::createWithAlias(self::COLLAB_TAG, 'category');
            $id = $tag->id;
            $this->reload();
        }

        return $id;
    }

    /** @return array<int, int> tag ids whose alias occurs in the title */
    public function matchTagIds(string $title): array
    {
        $haystack = TermNormalizer::normalize($title);
        $compact = TermNormalizer::compact($title);   // non-ASCII aliases are stored without spaces
        $ids = [];
        foreach ($this->dictionary as $entry) {
            if (self::entryHits($entry, $haystack, $compact)) {
                $ids[$entry['tag_id']] = true;
            }
        }

        return array_keys($ids);
    }

    /** @param array<int, array{alias: string, tag_id: int, ascii: bool}> $entries */
    private function matchesAny(string $title, array $entries): bool
    {
        if ($entries === []) {
            return false;
        }
        $haystack = TermNormalizer::normalize($title);
        $compact = TermNormalizer::compact($title);
        foreach ($entries as $entry) {
            if (self::entryHits($entry, $haystack, $compact)) {
                return true;
            }
        }

        return false;
    }

    /** @param array{alias: string, tag_id: int, ascii: bool} $entry */
    private static function entryHits(array $entry, string $haystack, string $compact): bool
    {
        if (mb_strlen($entry['alias']) < 2) {
            return false;
        }

        return $entry['ascii']
            ? preg_match('/(?<![a-z0-9])' . preg_quote($entry['alias'], '/') . '(?![a-z0-9])/u', $haystack) === 1
            : str_contains($compact, $entry['alias']);
    }

    /** Sync the stream's automatic tags with the dictionary; tags people added by hand are left alone. */
    public function tag(Stream $stream): void
    {
        $this->tagStreams([$stream]);
    }

    /**
     * tag() for a batch: the current tags and removals of the whole batch are
     * read in two queries, and only the differences are written.
     *
     * @param  iterable<Stream>  $streams
     */
    public function tagStreams(iterable $streams): void
    {
        $streams = collect($streams);
        if ($streams->isEmpty()) {
            return;
        }
        $ids = $streams->pluck('id')->all();
        // Tags an admin took off a stream stay off, even when the title still matches.
        $removedBy = DB::table('stream_tag_removals')->whereIn('stream_id', $ids)->get(['stream_id', 'tag_id'])->groupBy('stream_id');
        $currentBy = DB::table('stream_tag')->whereIn('stream_id', $ids)->get(['stream_id', 'tag_id', 'source'])->groupBy('stream_id');

        $collabId = null;
        $inserts = [];
        foreach ($streams as $stream) {
            $matched = $this->matchTagIds($stream->title);
            $others = array_diff(MemberDetector::detect($stream->title, $this->channels), [(int) $stream->channel_id]);
            if ($others !== []) {
                $collabId ??= $this->collabTagId();
                if (! in_array($collabId, $matched, true)) {
                    $matched[] = $collabId;
                }
            }
            $removed = $removedBy->get($stream->id, collect())->pluck('tag_id')->map(fn ($id) => (int) $id)->all();
            $matched = array_values(array_diff($matched, $removed));
            $current = $currentBy->get($stream->id, collect());
            $manual = $current->where('source', 'manual')->pluck('tag_id')->map(fn ($id) => (int) $id)->all();
            $auto = $current->where('source', 'auto')->pluck('tag_id')->map(fn ($id) => (int) $id)->all();

            $stale = array_values(array_diff($auto, $matched));
            if ($stale !== []) {
                DB::table('stream_tag')->where('stream_id', $stream->id)->whereIn('tag_id', $stale)->delete();
            }
            foreach (array_diff($matched, $auto, $manual) as $tagId) {
                $inserts[] = ['stream_id' => $stream->id, 'tag_id' => $tagId, 'source' => 'auto'];
            }
        }
        foreach (array_chunk($inserts, 500) as $rows) {
            DB::table('stream_tag')->insert($rows);
        }
    }

    /** Re-tag every stream against the current dictionary and rebuild the unmatched list. */
    public function retagAll(): int
    {
        $this->reload();
        $n = 0;
        Stream::query()->select('id', 'title', 'channel_id')->chunkById(500, function ($streams) use (&$n) {
            $this->tagStreams($streams);
            $n += $streams->count();
        });
        $this->rebuildUnmatched();

        return $n;
    }

    /**
     * Recount, from every title, the 【…】 pieces that no alias, ignore rule or
     * member name explains. Rebuilt from scratch so counts stay exact.
     */
    /** Setting key: a dictionary change was applied only partly; the next full fetch runs retagAll(). */
    public const FULL_RETAG_PENDING_KEY = 'tags_full_retag_pending_since';

    /**
     * Fast path for a tag created from the calendar: tag only the streams whose
     * title mentions it, drop its exact terms from the unmatched list, and leave
     * the full retag + unmatched rebuild to the next streams:fetch.
     *
     * @return int streams re-tagged
     */
    public function retagMatching(Tag $tag): int
    {
        $this->reload();
        // Test titles against this tag's aliases only; the full dictionary runs
        // just for the streams that hit (inside tag()).
        $own = array_values(array_filter($this->dictionary, fn ($e) => $e['tag_id'] === (int) $tag->id));
        $n = 0;
        Stream::query()->select('id', 'title', 'channel_id')->chunkById(500, function ($streams) use ($own, &$n) {
            $hits = $streams->filter(fn ($stream) => $this->matchesAny($stream->title, $own));
            $this->tagStreams($hits);
            $n += $hits->count();
        });
        // Unmatched terms this tag now explains ("Woodo 2" too, not only "Woodo").
        $explained = UnmatchedTerm::query()->get(['id', 'term', 'display'])
            ->filter(fn (UnmatchedTerm $u) => $this->matchesAny($u->display, $own))
            ->pluck('id');
        if ($explained->isNotEmpty()) {
            UnmatchedTerm::whereIn('id', $explained)->delete();
        }
        $this->markFullRetagPending();

        return $n;
    }

    /**
     * After a tag lost an alias: re-tag only the streams that carry it now (an
     * auto link whose title no longer matches comes off). Nothing else can change.
     *
     * @return int streams re-tagged
     */
    public function retagCarrying(int $tagId): int
    {
        $this->reload();
        $n = 0;
        Stream::query()->select('id', 'title', 'channel_id')
            ->whereIn('id', DB::table('stream_tag')->where('tag_id', $tagId)->select('stream_id'))
            ->chunkById(500, function ($streams) use (&$n) {
                $this->tagStreams($streams);
                $n += $streams->count();
            });

        return $n;
    }

    /** The dictionary changed in a way only a full retag + unmatched rebuild settles; streams:fetch does it. */
    public function markFullRetagPending(): void
    {
        Setting::set(self::FULL_RETAG_PENDING_KEY, now()->format('Y-m-d\TH:i:s.uP'));
    }

    /**
     * Finish what retagMatching() left: full retag when one is pending. The flag
     * is cleared only if no new tag arrived while this ran.
     *
     * @return bool whether a retag ran
     */
    public function retagAllIfPending(): bool
    {
        $since = Setting::get(self::FULL_RETAG_PENDING_KEY);
        if ($since === null) {
            return false;
        }
        $this->retagAll();
        if (Setting::get(self::FULL_RETAG_PENDING_KEY) === $since) {
            Setting::set(self::FULL_RETAG_PENDING_KEY, null);
        }

        return true;
    }

    public function rebuildUnmatched(): void
    {
        $found = $this->unmatchedIn(Stream::query());

        // One transaction so a failed rebuild keeps the previous list instead of leaving it half empty.
        DB::transaction(function () use ($found) {
            UnmatchedTerm::query()->delete();
            $now = now();
            $rows = [];
            foreach ($found as $term => [$display, $count]) {
                $rows[] = ['term' => $term, 'display' => mb_substr($display, 0, 80), 'count' => $count, 'last_seen_at' => $now, 'created_at' => $now, 'updated_at' => $now];
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                UnmatchedTerm::insert($chunk);
            }
        });
    }

    /**
     * Unclassified bracket terms in the titles the query yields, most frequent
     * first — the trends panel uses this scoped to one group's channels.
     *
     * @return array<string, array{0: string, 1: int}> term => [display, count]
     */
    public function unmatchedIn(Builder $streams): array
    {
        $channels = $this->channels;
        $ignored = array_flip($this->ignored);
        $found = [];
        // The same piece ("初見歓迎") recurs in hundreds of titles: judge each display once.
        $explained = [];

        // Candidates only come from inside 【…】, so titles without one need not be read at all.
        $streams->where('streams.title', 'like', '%【%')->select('streams.id', 'streams.title')->chunkById(500, function ($chunk) use (&$found, &$explained, $channels, $ignored) {
            foreach ($chunk as $stream) {
                foreach ($this->bracketPieces($stream->title) as $display) {
                    $term = TermNormalizer::key($display);
                    if (mb_strlen($term) < 2 || isset($ignored[$term])) {
                        continue;
                    }
                    $explained[$display] ??= $this->matchTagIds($display) !== [] || MemberDetector::detect($display, $channels) !== [];
                    if ($explained[$display]) {
                        continue;
                    }
                    $found[$term] = [$found[$term][0] ?? $display, ($found[$term][1] ?? 0) + 1];
                }
            }
        });

        uksort($found, fn ($a, $b) => [$found[$b][1], $a] <=> [$found[$a][1], $b]);

        return $found;
    }

    /** @return array<int, string> */
    private function bracketPieces(string $title): array
    {
        if (! preg_match_all('/【([^】]{1,60})】/u', $title, $m)) {
            return [];
        }
        $pieces = [];
        foreach ($m[1] as $segment) {
            foreach (preg_split('~\s*[/／|｜]\s*~u', $segment) ?: [] as $piece) {
                $piece = trim($piece);
                if ($piece !== '') {
                    $pieces[] = $piece;
                }
            }
        }

        return $pieces;
    }
}
