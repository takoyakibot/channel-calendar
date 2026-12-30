/**
 * The genre ranking: which games / categories were streamed most, by number of streams and by
 * hours. Each stream counts once, under the same main genre as in the mosaic.
 */
import { genreOf, OTHER } from './genres.js';
import { formatDuration } from './stats.js';
import { BG_COLOR, FONT, GENRE_PALETTE, SITE_LABEL, fitHeading, roundRect } from './draw.js';

export const TOP = 10;

/** Length of a finished stream, 0 when its real start or end is unknown. */
function secondsOf(item) {
    if (item.status !== 'completed' || !item.actualStart || !item.actualEnd) return 0;
    return Math.max(0, Math.round((item.actualEnd - item.actualStart) / 1000));
}

/**
 * Only streams that took place: no uploads or shorts, nothing still upcoming.
 * Streams without any tag are in the totals but have no genre to rank, so they are only counted.
 * @param {import('./items.js').ShareItem[]} items
 * @returns {{byCount: Genre[], byTime: Genre[], streams: number, totalSeconds: number, untagged: number}}
 * @typedef {{name: string, count: number, seconds: number, rank: number}} Genre  ties share a rank
 */
export function genreRanking(items) {
    const genres = new Map();
    let streams = 0;
    let totalSeconds = 0;
    let untagged = 0;
    for (const item of items) {
        if (item.kind !== 'stream' || item.status === 'upcoming') continue;
        const seconds = secondsOf(item);
        streams++;
        totalSeconds += seconds;
        const { name } = genreOf(item);
        if (name === OTHER) { untagged++; continue; }
        const g = genres.get(name) || { name, count: 0, seconds: 0 };
        g.count++;
        g.seconds += seconds;
        genres.set(name, g);
    }
    const ranked = (key, then) => {
        const list = [...genres.values()]
            .filter((g) => g[key] > 0)
            .sort((a, b) => b[key] - a[key] || b[then] - a[then] || a.name.localeCompare(b.name, 'ja'));
        return list.map((g) => ({ ...g, rank: list.findIndex((o) => o[key] === g[key]) + 1 }));
    };
    return { byCount: ranked('count', 'seconds'), byTime: ranked('seconds', 'count'), streams, totalSeconds, untagged };
}

function ellipsize(ctx, text, maxW) {
    if (ctx.measureText(text).width <= maxW) return text;
    let chars = [...text];
    while (chars.length && ctx.measureText(`${chars.join('')}…`).width > maxW) chars = chars.slice(0, -1);
    return `${chars.join('')}…`;
}

/** One column: rank, name and value on a line, with a bar in the genre's colour below. */
function drawColumn(ctx, label, rows, { key, format, colorOf }, box) {
    ctx.textAlign = 'left';
    ctx.font = `bold 26px ${FONT}`;
    ctx.fillStyle = '#6b7280';
    ctx.fillText(label, box.x, box.y + 18);
    const top = box.y + 46;
    // Always spaced for ten, so a short list keeps the same look instead of stretching.
    const rowH = (box.h - 46) / TOP;
    const barX = box.x + 60;
    const barW = box.w - 60;
    const max = rows.length ? rows[0][key] : 1;
    rows.forEach((g, i) => {
        const y = top + i * rowH;
        const mid = y + 22;
        ctx.textAlign = 'center';
        ctx.font = `bold ${g.rank <= 3 ? 32 : 24}px ${FONT}`;
        ctx.fillStyle = g.rank <= 3 ? '#e07a3c' : '#9ca3af';
        ctx.fillText(String(g.rank), box.x + 24, y + rowH / 2 - 4);
        ctx.textAlign = 'right';
        ctx.font = `bold 26px ${FONT}`;
        ctx.fillStyle = '#1f2937';
        const value = format(g[key]);
        ctx.fillText(value, box.x + box.w, mid);
        const nameW = barW - ctx.measureText(value).width - 24;
        ctx.textAlign = 'left';
        ctx.fillText(ellipsize(ctx, g.name, nameW), barX, mid);
        const barY = mid + 20;
        roundRect(ctx, barX, barY, barW, 10, 5);
        ctx.fillStyle = '#e5e0d8';
        ctx.fill();
        roundRect(ctx, barX, barY, Math.max(10, barW * g[key] / max), 10, 5);
        ctx.fillStyle = colorOf(g.name);
        ctx.fill();
    });
}

/**
 * 1600x900: the top ten by number of streams on the left, by hours on the right.
 * @param {HTMLCanvasElement} canvas
 * @param {ReturnType<typeof genreRanking>} ranking
 * @param {{title: string}} opts
 */
export function drawRanking(canvas, ranking, { title }) {
    canvas.width = 1600;
    canvas.height = 900;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = BG_COLOR;
    ctx.fillRect(0, 0, 1600, 900);
    ctx.textBaseline = 'middle';

    const left = 56;
    const right = 1600 - 56;
    const total = `配信 ${ranking.streams}回 ・ ${formatDuration(ranking.totalSeconds)}`;
    ctx.font = `bold 28px ${FONT}`;
    const totalW = ctx.measureText(total).width;
    ctx.textAlign = 'right';
    ctx.fillStyle = '#e07a3c';
    ctx.fillText(total, right, 68);
    ctx.textAlign = 'left';
    ctx.fillStyle = '#111827';
    const { lines, size } = fitHeading(ctx, title, right - left - totalW - 40);
    lines.forEach((line, i) => ctx.fillText(line, left, 68 + (i - (lines.length - 1) / 2) * size * 1.25));

    const byCount = ranking.byCount.slice(0, TOP);
    const byTime = ranking.byTime.slice(0, TOP);
    // One colour per genre, the same in both columns.
    const names = [...new Set([...byCount, ...byTime].map((g) => g.name))];
    const colorOf = (name) => GENRE_PALETTE[names.indexOf(name) % GENRE_PALETTE.length];
    const colW = (right - left - 72) / 2;
    const box = { y: 124, w: colW, h: 712 };
    drawColumn(ctx, '回数', byCount, { key: 'count', format: (n) => `${n}回`, colorOf }, { ...box, x: left });
    drawColumn(ctx, '配信時間', byTime, { key: 'seconds', format: formatDuration, colorOf }, { ...box, x: right - colW });

    ctx.font = `18px ${FONT}`;
    ctx.fillStyle = '#9ca3af';
    ctx.textAlign = 'right';
    ctx.fillText(SITE_LABEL, right, 868);
    if (ranking.untagged) {
        ctx.textAlign = 'left';
        ctx.fillText(`ジャンル不明の配信 ${ranking.untagged}回は順位に含みません`, left, 868);
    }
}
