import { test } from 'node:test';
import assert from 'node:assert/strict';
import { genreRanking } from '../../resources/js/share-image/ranking.js';
import { presetRange } from '../../resources/js/share-image/period.js';

const T0 = new Date('2026-03-01T10:00:00Z');
function stream(tags, hours, extra = {}) {
    return {
        kind: 'stream', status: 'completed', tags,
        actualStart: T0, actualEnd: new Date(+T0 + hours * 3600000), ...extra,
    };
}
const game = (name) => ({ name, kind: 'game' });
const cat = (name) => ({ name, kind: 'category' });

test('genres rank separately by number of streams and by hours', () => {
    const r = genreRanking([
        stream([cat('雑談')], 1), stream([cat('雑談')], 1), stream([game('マイクラ')], 5),
    ]);
    assert.deepEqual(r.byCount.map((g) => [g.rank, g.name, g.count]), [[1, '雑談', 2], [2, 'マイクラ', 1]]);
    assert.deepEqual(r.byTime.map((g) => [g.rank, g.name, g.seconds]), [[1, 'マイクラ', 18000], [2, '雑談', 7200]]);
    assert.equal(r.totalSeconds, 25200);
});

test('a stream with several tags counts once, under its game', () => {
    const r = genreRanking([stream([cat('コラボ'), cat('雑談'), game('マイクラ')], 2)]);
    assert.deepEqual(r.byCount.map((g) => g.name), ['マイクラ']);
    assert.equal(r.byTime.reduce((s, g) => s + g.seconds, 0), 7200);
});

test('upcoming streams, uploads and shorts do not count', () => {
    const tags = [cat('歌枠')];
    const r = genreRanking([
        stream(tags, 1), stream(tags, 1, { status: 'upcoming' }), stream(tags, 1, { kind: 'upload' }), stream(tags, 1, { kind: 'short' }),
    ]);
    assert.equal(r.streams, 1);
    assert.equal(r.byCount[0].count, 1);
});

test('untagged streams are in the totals and counted, not ranked', () => {
    const r = genreRanking([stream([], 3), stream([cat('歌枠')], 1)]);
    assert.deepEqual([r.streams, r.untagged, r.totalSeconds], [2, 1, 14400]);
    assert.deepEqual(r.byCount.map((g) => g.name), ['歌枠']);
});

test('equal values share a rank', () => {
    const r = genreRanking([stream([cat('A')], 3), stream([cat('B')], 2), stream([cat('C')], 1), stream([cat('C')], 1)]);
    assert.deepEqual(r.byCount.map((g) => [g.rank, g.name]), [[1, 'C'], [2, 'A'], [2, 'B']]);
});

test('last year is a preset, for looking back in January', () => {
    const r = presetRange('last-year', new Date(2027, 0, 3));
    assert.deepEqual([r.start, r.end], [new Date(2026, 0, 1), new Date(2027, 0, 1)]);
});
