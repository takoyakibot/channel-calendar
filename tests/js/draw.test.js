import { test } from 'node:test';
import assert from 'node:assert/strict';
import { isMissingThumbnail, GENRE_PALETTE } from '../../resources/js/share-image/draw.js';

test("YouTube's 120x90 grey placeholder for a deleted video counts as missing", () => {
    assert.equal(isMissingThumbnail('https://i.ytimg.com/vi/gone/mqdefault.jpg', 120, 90), true);
    assert.equal(isMissingThumbnail('https://i.ytimg.com/vi/ok/mqdefault.jpg', 320, 180), false);
    assert.equal(isMissingThumbnail('https://static-cdn.jtvnw.net/x-120x90.jpg', 120, 90), false);
});

test('the palette has enough distinct colours for a busy month', () => {
    assert.ok(GENRE_PALETTE.length >= 16);
    assert.equal(new Set(GENRE_PALETTE).size, GENRE_PALETTE.length);
});

import { drawLegend } from '../../resources/js/share-image/draw.js';

function mockCtx() {
    const texts = [];
    return {
        texts,
        save() {}, restore() {}, fillRect() {}, beginPath() {}, moveTo() {}, arcTo() {}, closePath() {}, fill() {},
        measureText: (s) => ({ width: [...s].length * 18 }),
        fillText: (s) => texts.push(s),
        set font(v) {}, set fillStyle(v) {}, set textAlign(v) {}, set textBaseline(v) {},
    };
}

test('every legend genre is either drawn or counted in 「ほか n ジャンル」', () => {
    for (let count = 8; count <= 24; count++) {
        const entries = Array.from({ length: count }, (_, i) => ({
            name: i === count - 1 ? 'とても長いゲームタイトルの名前' : `ジャンル${i}`, count: 1, color: '#000',
        }));
        const ctx = mockCtx();
        drawLegend(ctx, entries, { x: 0, y: 820, w: 1600, h: 80 }, '2026年10月の配信');
        const drawn = ctx.texts.filter((t) => /^(ジャンル\d+|とても長い.*) 1$/.test(t)).length;
        const more = ctx.texts.map((t) => /^ほか (\d+) ジャンル$/.exec(t)).find(Boolean);
        assert.equal(drawn + (more ? Number(more[1]) : 0), count, `${count} entries`);
    }
});

import { loadImages } from '../../resources/js/share-image/draw.js';

test('a thumbnail that never answers counts as missing after the limit', async () => {
    const saved = globalThis.Image;
    globalThis.Image = class { set src(v) {} }; // neither load nor error ever fires
    try {
        const images = await loadImages(['https://i.ytimg.com/vi/slow/mqdefault.jpg'], 20);
        assert.equal(images.get('https://i.ytimg.com/vi/slow/mqdefault.jpg'), null);
    } finally {
        globalThis.Image = saved;
    }
});

import { fitHeading } from '../../resources/js/share-image/draw.js';

// Width grows with the font size, like a real canvas: one character is as wide as the size.
function sizedCtx() {
    let size = 44;
    return {
        set font(v) { size = Number(/(\d+)px/.exec(v)[1]); },
        measureText: (s) => ({ width: [...s].length * size }),
    };
}

test('a short heading stays on one line at full size', () => {
    assert.deepEqual(fitHeading(sizedCtx(), 'テスト 2026年10月の配信', 1300), { lines: ['テスト 2026年10月の配信'], size: 44 });
});

test('a heading a little too long shrinks before it breaks', () => {
    const text = 'ちょっと長めのグループ名です 2026年10月の配信'; // 27 chars: 1188px at 44, 1080px at 40
    assert.deepEqual(fitHeading(sizedCtx(), text, 1100), { lines: [text], size: 40 });
});

test('a long group name breaks before the month, which stays whole', () => {
    const r = fitHeading(sizedCtx(), 'にじさんじ・ホロライブ・ぶいすぽっ合同 FPS 部 2026年10月の配信', 1000);
    assert.equal(r.lines.length, 2);
    assert.equal(r.lines[1], '2026年10月の配信');
    for (const line of r.lines) assert.ok([...line].length * r.size <= 1000);
});

test('a group name too long even for its own line is cut, the month is not', () => {
    const r = fitHeading(sizedCtx(), `${'あ'.repeat(80)} 2026年10月の配信`, 1316);
    assert.equal(r.size, 32);
    assert.match(r.lines[0], /…$/);
    assert.ok([...r.lines[0]].length * 32 <= 1316);
    assert.equal(r.lines[1], '2026年10月の配信');
});

import { drawMosaic } from '../../resources/js/share-image/draw.js';

test("a genre's colour fills its whole block, leaving only a hairline between genres", () => {
    const fills = [];
    let path = null;
    let style = '';
    const ctx = {
        save() {}, restore() {}, clip() {}, closePath() {}, fillRect() {}, fillText() {}, drawImage() {},
        beginPath() { path = []; },
        moveTo() {},
        arcTo(x1, y1, x2, y2) { path.push([x1, y1], [x2, y2]); },
        fill() {
            const xs = path.map((p) => p[0]);
            const ys = path.map((p) => p[1]);
            fills.push({ style, l: Math.min(...xs), r: Math.max(...xs), t: Math.min(...ys), b: Math.max(...ys) });
        },
        measureText: (s) => ({ width: s.length * 10 }),
        set fillStyle(v) { style = v; },
    };
    const items = ['A', 'B'].flatMap((name) => Array.from({ length: 4 }, () => (
        { kind: 'video', thumb: '', tags: [{ kind: 'game', name }] })));
    drawMosaic({ getContext: () => ctx }, items, { title: '', gameMax: 0, categoryMax: 0, images: new Map() });

    // The first fill in each palette colour is the block; the legend chip comes later.
    const [a, b] = GENRE_PALETTE.slice(0, 2).map((c) => fills.find((f) => f.style === c));
    const between = Math.max(b.l - a.r, a.l - b.r, b.t - a.b, a.t - b.b);
    assert.ok(between > 0 && between <= 3, `gap between genres is ${between}px`);
});
