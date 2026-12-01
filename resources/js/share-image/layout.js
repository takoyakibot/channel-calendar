/**
 * Treemap-style packing for the mosaic: each genre is one rectangle of whole 16:9 tiles,
 * biggest first, so a genre never wraps across rows and no thumbnail gets cropped.
 *
 * The board size comes first (biggest tiles wins); among the layouts that reach it, the
 * candidates are ranked by how tidy they look, so the share dialog can offer the next one.
 */

/** Shapes (cols x rows in tiles) a block of n may take on a board W wide: no fully empty row or column. */
function shapes(n, W) {
    const out = [];
    for (let c = 1; c <= Math.min(n, W); c++) {
        const r = Math.ceil(n / c);
        if (c * r - n < Math.min(c, r)) out.push([c, r]);
    }
    return out;
}

/**
 * Greedy pass on a board W tiles wide: top-most/left-most spot, shape that keeps the board lowest.
 * forced[i], when set, fixes the shape of block i instead.
 */
function packWidth(blocks, W, forced = []) {
    const occ = [];
    const free = (x, y, c, r) => {
        for (let j = y; j < y + r; j++) {
            for (let i = x; i < x + c; i++) {
                if (occ[j] && occ[j][i]) return false;
            }
        }
        return true;
    };
    const spot = (c, r) => {
        for (let y = 0; ; y++) {
            for (let x = 0; x + c <= W; x++) {
                if (free(x, y, c, r)) return [x, y];
            }
        }
    };

    let H = 0;
    const placed = blocks.map((b, index) => {
        let best = null;
        for (const [c, r] of (forced[index] ? [forced[index]] : shapes(b.cells, W))) {
            const [x, y] = spot(c, r);
            const score = Math.max(H, y + r) * 100 + Math.abs(c - r) + y;
            if (!best || score < best.score) best = { x, y, c, r, score };
        }
        for (let j = best.y; j < best.y + best.r; j++) {
            occ[j] = occ[j] || [];
            for (let i = best.x; i < best.x + best.c; i++) occ[j][i] = true;
        }
        H = Math.max(H, best.y + best.r);
        return { index, x: best.x, y: best.y, c: best.c, r: best.r };
    });
    return { H, placed };
}

/**
 * Look-ahead: settle the shapes one block at a time, judging each by how low a greedy finish
 * of the rest ends up — so a wide first genre no longer leaves the others a ragged board.
 */
function rollout(blocks, W) {
    const forced = [];
    let best = packWidth(blocks, W);
    for (let i = 0; i < blocks.length; i++) {
        let pick = null;
        for (const s of shapes(blocks[i].cells, W)) {
            const res = packWidth(blocks, W, [...forced, s]);
            if (!pick || res.H < pick.res.H) pick = { s, res };
        }
        forced[i] = pick.s;
        if (pick.res.H < best.H) best = pick.res;
    }
    return best;
}

/** Small seeded generator, so the same month always offers the same candidates. */
function random(seed) {
    let a = seed >>> 0;
    return () => {
        a = (a + 0x6d2b79f5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/**
 * How untidy a layout looks (lower is better): empty cells away from the bottom-right corner,
 * genres far from square, big genres far from the top-left.
 */
export function layoutScore(blocks, placed, cols, rows) {
    const total = blocks.reduce((s, b) => s + b.cells, 0);
    const filled = new Set();
    let shape = 0;
    let order = 0;
    for (const p of placed) {
        const n = blocks[p.index].cells;
        for (let k = 0; k < n; k++) filled.add((p.y + Math.floor(k / p.c)) * cols + p.x + (k % p.c));
        shape += (n / total) * Math.abs(Math.log(p.c / p.r));
        order += (n / total) * (p.x / cols + p.y / rows);
    }
    let holes = 0;
    for (let y = 0; y < rows; y++) {
        for (let x = 0; x < cols; x++) {
            if (!filled.has(y * cols + x)) holes += (cols - 1 - x) / cols + (rows - 1 - y) / rows;
        }
    }
    return holes + shape * 2 + order;
}

/**
 * @param {{cells: number}[]} blocks in drawing order (biggest first)
 * @param {{w: number, h: number}} area pixels available for the board
 * @param {{limit?: number, samples?: number}} [opts]
 * @returns {{cols: number, rows: number, tileW: number, tileH: number, candidates: {index: number, x: number, y: number, c: number, r: number}[][]}}
 *   candidates[0] is the tidiest; all of them give the same tile size.
 */
export function packCandidates(blocks, area, { limit = 8, samples = 400 } = {}) {
    const total = blocks.reduce((s, b) => s + b.cells, 0);
    if (!total) return { cols: 0, rows: 0, tileW: 0, tileH: 0, candidates: [[]] };

    // Every board width that could still beat the best so far; keep the one with the biggest tiles
    // (ties: the narrower board).
    let best = null;
    for (let W = 1; W <= total; W++) {
        const bound = Math.min(area.w / W, (area.h / Math.ceil(total / W)) * 16 / 9);
        if (best && bound <= best.tileW) continue;
        const { H, placed } = rollout(blocks, W);
        const tileW = Math.min(area.w / W, (area.h / H) * 16 / 9);
        if (!best || tileW > best.tileW) best = { W, H, tileW, placed };
    }
    const { W } = best;
    let H = best.H;

    // Other layouts on the same board: random shapes for the big genres, greedy for the rest.
    const pool = [best.placed, packWidth(blocks, W).placed];
    const next = random(total * 31 + blocks.length);
    const K = Math.min(blocks.length, 6);
    for (let s = 0; s < samples; s++) {
        const forced = [];
        for (let i = 0; i < K; i++) {
            if (next() < 0.7) {
                const options = shapes(blocks[i].cells, W);
                forced[i] = options[Math.floor(next() * options.length)];
            }
        }
        pool.push(packWidth(blocks, W, forced).placed);
    }

    const seen = new Set();
    const ranked = [];
    for (const placed of pool) {
        const h = Math.max(...placed.map((p) => p.y + p.r));
        if (h > H) continue;
        const key = placed.map((p) => `${p.x},${p.y},${p.c},${p.r}`).join('|');
        if (seen.has(key)) continue;
        seen.add(key);
        ranked.push({ placed, h, score: layoutScore(blocks, placed, W, H) });
    }
    // A sample may have found a lower board than the look-ahead: then only those count.
    const lowest = Math.min(...ranked.map((c) => c.h));
    if (lowest < H) H = lowest;
    const fit = ranked.filter((c) => c.h === H).sort((a, b) => a.score - b.score);

    // Spread the picks: first one per arrangement of the two biggest genres, then the rest in order.
    const sig = (placed) => placed.slice(0, 2).map((p) => `${p.x},${p.y},${p.c},${p.r}`).join('|');
    const picked = [];
    const sigs = new Set();
    for (const c of fit) {
        if (picked.length >= limit) break;
        if (sigs.has(sig(c.placed))) continue;
        sigs.add(sig(c.placed));
        picked.push(c);
    }
    for (const c of fit) {
        if (picked.length >= limit) break;
        if (!picked.includes(c)) picked.push(c);
    }

    const tileW = Math.min(area.w / W, (area.h / H) * 16 / 9);
    return { cols: W, rows: H, tileW, tileH: tileW * 9 / 16, candidates: picked.map((c) => c.placed) };
}

/**
 * The tidiest layout only.
 * @param {{cells: number}[]} blocks in drawing order (biggest first)
 * @param {{w: number, h: number}} area pixels available for the board
 * @returns {{cols: number, rows: number, tileW: number, tileH: number, placed: {index: number, x: number, y: number, c: number, r: number}[]}}
 */
export function packBlocks(blocks, area) {
    const { candidates, ...board } = packCandidates(blocks, area);
    return { ...board, placed: candidates[0] };
}
