/**
 * Pattern Y: one person's year on a 1600x900 card — the numbers, the top genres and a
 * day-by-day heatmap. Only finished live streams count, so a card made in December does
 * not include what is merely scheduled.
 */
import { groupByGenre } from './genres.js';
import { BG_COLOR, FONT, SITE_LABEL, roundRect } from './draw.js';
import { formatDuration } from './stats.js';

const W = 1600;
const H = 900;
const PAD = 48;
const TOP_GENRES = 5;

/** Hours streamed in a day, light to dark. A stream of unknown length gets the lightest. */
export const HEAT_COLORS = ['#fbd3b4', '#f2a266', '#d96c2a', '#94400f'];
const HEAT_LABELS = ['2時間未満', '2〜4時間', '4〜6時間', '6時間以上'];
const EMPTY_COLOR = '#ebe7e0';
const BAR_COLOR = '#d96c2a';
const INK = '#1f2937';
const MUTED = '#6b7280';

export function yearRange(year) {
    return { start: new Date(year, 0, 1), end: new Date(year + 1, 0, 1) };
}

/** Days since the epoch of a local calendar day; safe across daylight saving changes. */
const dayNumber = (d) => Math.round(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()) / 86400000);

const lengthOf = (i) => (i.actualStart && i.actualEnd ? Math.max(0, Math.round((i.actualEnd - i.actualStart) / 1000)) : 0);

/** The same broadcast sent to YouTube and Twitch at once is one stream: keep the YouTube one. */
function withoutSimulcasts(streams) {
    const main = streams.filter((s) => s.platform !== 'twitch' && lengthOf(s));
    return streams.filter((s) => {
        const len = lengthOf(s);
        if (s.platform !== 'twitch' || !len) return true;
        return !main.some((m) => {
            const overlap = (Math.min(m.actualEnd, s.actualEnd) - Math.max(m.actualStart, s.actualStart)) / 1000;
            return overlap > Math.min(len, lengthOf(m)) / 2;
        });
    });
}

/**
 * @param {import('./items.js').ShareItem[]} items one channel's items within the year
 * @returns {{streams: number, totalSeconds: number, longestSeconds: number, activeDays: number, longestRun: number,
 *   days: Map<number, number>, genres: {name: string, count: number}[], otherGenres: number}}
 *   days: day number → seconds streamed, by the day the stream started
 */
export function yearStats(items) {
    const streams = withoutSimulcasts(items.filter((i) => i.kind === 'stream' && i.status === 'completed'));
    const days = new Map();
    let totalSeconds = 0;
    let longestSeconds = 0;
    for (const s of streams) {
        const seconds = lengthOf(s);
        totalSeconds += seconds;
        longestSeconds = Math.max(longestSeconds, seconds);
        const key = dayNumber(s.start);
        days.set(key, (days.get(key) || 0) + seconds);
    }
    let longestRun = 0;
    for (const key of days.keys()) {
        if (days.has(key - 1)) continue;
        let run = 1;
        while (days.has(key + run)) run++;
        longestRun = Math.max(longestRun, run);
    }
    // Untagged streams (その他) are not a genre, so they never take a place in the top.
    const named = groupByGenre(streams, { gameMax: 0, categoryMax: 0 }).blocks.filter((b) => !b.isOther);
    return {
        streams: streams.length, totalSeconds, longestSeconds, activeDays: days.size, longestRun, days,
        genres: named.slice(0, TOP_GENRES).map((b) => ({ name: b.name, count: b.items.length })),
        otherGenres: Math.max(0, named.length - TOP_GENRES),
    };
}

/** 0–3, an index into HEAT_COLORS. */
export function heatLevel(seconds) {
    return Math.min(3, Math.floor(seconds / 7200));
}

/** Every day of the year with its place in the grid: a column per week, Monday on top. */
export function heatCells(year) {
    const { start, end } = yearRange(year);
    const first = dayNumber(start);
    const offset = (start.getDay() + 6) % 7;
    return Array.from({ length: dayNumber(end) - first }, (_, i) => ({
        day: first + i, col: Math.floor((offset + i) / 7), row: (offset + i) % 7,
    }));
}

function clip(ctx, text, maxW) {
    if (ctx.measureText(text).width <= maxW) return text;
    const chars = [...text];
    while (chars.length && ctx.measureText(`${chars.join('')}…`).width > maxW) chars.pop();
    return `${chars.join('')}…`;
}

function card(ctx, x, y, w, h) {
    roundRect(ctx, x, y, w, h, 16);
    ctx.fillStyle = '#ffffff';
    ctx.fill();
}

function text(ctx, value, x, y, { size, bold = false, color = INK, align = 'left', maxW = Infinity }) {
    ctx.font = `${bold ? 'bold ' : ''}${size}px ${FONT}`;
    ctx.fillStyle = color;
    ctx.textAlign = align;
    ctx.textBaseline = 'middle';
    ctx.fillText(clip(ctx, value, maxW), x, y);
}

function drawHeader(ctx, { name, color, avatar, year, today }) {
    const size = 96;
    const cx = PAD + size / 2;
    const cy = 40 + size / 2;
    ctx.save();
    ctx.beginPath();
    ctx.arc(cx, cy, size / 2, 0, Math.PI * 2);
    ctx.fillStyle = color || '#9ca3af';
    ctx.fill();
    ctx.clip();
    if (avatar) ctx.drawImage(avatar, PAD, 40, size, size);
    ctx.restore();
    if (!avatar) text(ctx, [...name][0] || '', cx, cy, { size: 44, bold: true, color: '#ffffff', align: 'center' });

    text(ctx, name, PAD + size + 24, 68, { size: 42, bold: true, maxW: 1000 });
    text(ctx, `${year}年の配信まとめ`, PAD + size + 24, 116, { size: 26, color: MUTED });
    text(ctx, SITE_LABEL, W - PAD, 68, { size: 20, color: MUTED, align: 'right' });
    if (today.getFullYear() === year) {
        text(ctx, `${today.getMonth() + 1}月${today.getDate()}日時点`, W - PAD, 116, { size: 20, color: MUTED, align: 'right' });
    }
}

function drawNumbers(ctx, stats) {
    card(ctx, PAD, 168, 712, 184);
    text(ctx, '合計配信時間', PAD + 32, 208, { size: 24, color: MUTED });
    text(ctx, formatDuration(stats.totalSeconds), PAD + 32, 288, { size: 84, bold: true, maxW: 648 });
    [['配信数', `${stats.streams}本`], ['最長配信', formatDuration(stats.longestSeconds)]].forEach(([label, value], i) => {
        const x = PAD + i * 368;
        card(ctx, x, 376, 344, 144);
        text(ctx, label, x + 32, 412, { size: 22, color: MUTED });
        text(ctx, value, x + 32, 470, { size: 46, bold: true, maxW: 280 });
    });
}

function drawGenres(ctx, stats) {
    const x = 784;
    const w = W - PAD - x;
    card(ctx, x, 168, w, 352);
    text(ctx, 'よく配信したジャンル', x + 32, 208, { size: 24, color: MUTED });
    if (stats.otherGenres) {
        text(ctx, `ほか ${stats.otherGenres} ジャンル`, x + w - 32, 208, { size: 20, color: MUTED, align: 'right' });
    }
    if (!stats.genres.length) {
        text(ctx, 'タグの付いた配信はありません', x + w / 2, 350, { size: 24, color: MUTED, align: 'center' });
        return;
    }
    const nameW = 280;
    const barX = x + 32 + nameW + 16;
    const barW = w - 64 - nameW - 16 - 88;
    stats.genres.forEach((g, i) => {
        const y = 262 + i * 53;
        const len = Math.max(8, barW * g.count / stats.genres[0].count);
        text(ctx, g.name, x + 32, y, { size: 24, bold: i === 0, maxW: nameW });
        // Square at the baseline, rounded at the data end.
        roundRect(ctx, barX, y - 11, len, 22, 4);
        ctx.fillStyle = BAR_COLOR;
        ctx.fill();
        ctx.fillRect(barX, y - 11, 4, 22);
        text(ctx, `${g.count}本`, barX + len + 12, y, { size: 22 });
    });
}

function drawHeatmap(ctx, stats, year, today) {
    const top = 544;
    card(ctx, PAD, top, W - PAD * 2, 308);
    text(ctx, `配信した日 ${stats.activeDays}日（最長 ${stats.longestRun}日連続）`, PAD + 32, top + 38, { size: 24, color: MUTED });

    // Legend, laid out from the right edge.
    let lx = W - PAD - 32;
    ctx.font = `18px ${FONT}`;
    for (let i = HEAT_LABELS.length - 1; i >= 0; i--) {
        text(ctx, HEAT_LABELS[i], lx, top + 38, { size: 18, color: MUTED, align: 'right' });
        lx -= ctx.measureText(HEAT_LABELS[i]).width + 26;
        roundRect(ctx, lx, top + 29, 18, 18, 4);
        ctx.fillStyle = HEAT_COLORS[i];
        ctx.fill();
        lx -= 20;
    }

    const cells = heatCells(year);
    const left = PAD + 32 + 36;
    const gridTop = top + 100;
    const pitch = Math.min(26, (W - PAD - 32 - left) / (cells[cells.length - 1].col + 1));
    const size = pitch - 3;
    ['月', '水', '金'].forEach((d, i) => text(ctx, d, PAD + 32, gridTop + (i * 2 + 0.5) * pitch, { size: 16, color: MUTED }));
    const { start } = yearRange(year);
    for (let m = 0; m < 12; m++) {
        const cell = cells[dayNumber(new Date(year, m, 1)) - dayNumber(start)];
        // A month that starts mid-week is labelled over its first full week.
        text(ctx, `${m + 1}月`, left + (cell.col + (cell.row ? 1 : 0)) * pitch, top + 82, { size: 16, color: MUTED });
    }
    const now = dayNumber(today);
    for (const c of cells) {
        const x = left + c.col * pitch;
        const y = gridTop + c.row * pitch;
        roundRect(ctx, x, y, size, size, 4);
        if (stats.days.has(c.day)) {
            ctx.fillStyle = HEAT_COLORS[heatLevel(stats.days.get(c.day))];
            ctx.fill();
        } else if (c.day <= now) {
            ctx.fillStyle = EMPTY_COLOR;
            ctx.fill();
        } else {
            // Still to come: an outline, so it does not read as a day off.
            ctx.strokeStyle = EMPTY_COLOR;
            ctx.lineWidth = 1;
            ctx.stroke();
        }
    }
}

/**
 * @param {HTMLCanvasElement} canvas
 * @param {ReturnType<typeof yearStats>} stats
 * @param {{name: string, color: string, avatar: HTMLImageElement|null, year: number, today?: Date}} opts
 */
export function drawYear(canvas, stats, { name, color, avatar, year, today = new Date() }) {
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = BG_COLOR;
    ctx.fillRect(0, 0, W, H);
    drawHeader(ctx, { name, color, avatar, year, today });
    drawNumbers(ctx, stats);
    drawGenres(ctx, stats);
    drawHeatmap(ctx, stats, year, today);
}
