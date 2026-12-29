import { test } from 'node:test';
import assert from 'node:assert/strict';
import { yearStats, heatLevel, heatCells } from '../../resources/js/share-image/year.js';

const at = (m, d, h) => new Date(2026, m - 1, d, h);
const stream = (start, hours, extra = {}) => ({
    kind: 'stream', status: 'completed', platform: 'youtube', start, tags: [],
    actualStart: start, actualEnd: new Date(+start + hours * 3600000), ...extra,
});

test('only finished live streams count', () => {
    const s = yearStats([
        stream(at(1, 1, 20), 2),
        stream(at(1, 2, 20), 5),
        stream(at(1, 4, 20), 1, { actualStart: null, actualEnd: null }),
        stream(at(12, 30, 20), 1, { status: 'upcoming', actualEnd: null }),
        stream(at(1, 5, 20), 1, { kind: 'upload' }),
    ]);
    assert.equal(s.streams, 3);
    assert.equal(s.totalSeconds, 7 * 3600);
    assert.equal(s.longestSeconds, 5 * 3600);
    assert.equal(s.activeDays, 3);
    assert.equal(s.longestRun, 2);
});

test('a broadcast sent to YouTube and Twitch at once counts once; separate ones both count', () => {
    const s = yearStats([
        stream(at(3, 1, 20), 3),
        stream(at(3, 1, 20), 3, { platform: 'twitch' }),
        stream(at(3, 2, 20), 1, { platform: 'twitch' }),
    ]);
    assert.equal(s.streams, 2);
    assert.equal(s.totalSeconds, 4 * 3600);
});

test('genres: the top five by count, untagged left out', () => {
    const tagged = (name, n) => Array.from({ length: n }, (_, i) => stream(at(2, i + 1, 20), 1, { tags: [{ name, kind: 'game' }] }));
    const s = yearStats([...'ABCDEFG'].flatMap((name, i) => tagged(name, 8 - i)).concat(Array.from({ length: 20 }, () => stream(at(5, 1, 1), 1))));
    assert.deepEqual(s.genres.map((g) => g.name), ['A', 'B', 'C', 'D', 'E']);
    assert.equal(s.genres[0].count, 8);
    assert.equal(s.otherGenres, 2);
});

test('heatLevel steps every two hours', () => {
    assert.deepEqual([0, 7199, 7200, 14400, 21600, 90000].map(heatLevel), [0, 0, 1, 2, 3, 3]);
});

test('heatCells covers every day, Monday on top', () => {
    const cells = heatCells(2026); // 1 January 2026 is a Thursday
    assert.equal(cells.length, 365);
    assert.deepEqual([cells[0].col, cells[0].row], [0, 3]);
    assert.deepEqual([cells[4].col, cells[4].row], [1, 0]);
    assert.equal(heatCells(2028).length, 366);
});
