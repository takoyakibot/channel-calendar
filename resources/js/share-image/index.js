/**
 * The month share dialog (#83): pick a pattern, preview it, make a PNG and share it.
 * The calendar page provides window.ccShare (month events, title, state URL);
 * nothing here touches the DOM until open() is called.
 */
import { toShareItems, mosaicItems } from './items.js';
import { drawMosaic, loadImages } from './draw.js';
import { drawMonthImage } from './month.js';
import { monthStats, STAT_TILES } from './stats.js';
import { yearRange, yearStats, drawYear } from './year.js';
import { PRESETS, presetRange, presetFor, rangeFromInputs, periodLabel, periodFilename, toInputValue } from './period.js';

export function monthLabel(date) {
    return `${date.getFullYear()}年${date.getMonth() + 1}月`;
}

/** "天和うる 2026年10月の配信" — the image heading and the text of the post. */
export function shareText(title, label) {
    return `${title ? `${title} ` : ''}${label}の配信`;
}

/** Phones and tablets get the share sheet; a mouse-driven computer gets copy + X. */
export function isMobile() {
    return Boolean(globalThis.matchMedia && globalThis.matchMedia('(pointer: coarse)').matches);
}

function defaultDeps() {
    return {
        navigator: globalThis.navigator,
        mobile: isMobile(),
        ClipboardItem: globalThis.ClipboardItem,
        open: (url) => window.open(url, '_blank', 'noopener,noreferrer'),
        download: (blob, filename) => {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 10000);
        },
    };
}

/**
 * Phones: the share sheet with the picture attached (the X app is in it).
 * Computers: the OS share sheet has no X and its "Copy" pastes the picture twice into x.com,
 * so the PNG goes to the clipboard once and X's compose page opens, ready for ⌘V.
 * If neither works: save the PNG and open X's compose page to attach it by hand.
 * @returns {Promise<'shared'|'cancelled'|'copied'|'downloaded'>}
 */
export async function shareOrDownload(blob, filename, text, url, deps = defaultDeps()) {
    const nav = deps.navigator || {};
    const intent = `https://x.com/intent/tweet?${new URLSearchParams({ text, url })}`;
    if (deps.mobile) {
        const file = new File([blob], filename, { type: 'image/png' });
        if (nav.canShare && nav.share && nav.canShare({ files: [file] })) {
            try {
                await nav.share({ files: [file], text: `${text} ${url}` });
                return 'shared';
            } catch (e) {
                if (e && e.name === 'AbortError') return 'cancelled';
            }
        }
    } else if (nav.clipboard && nav.clipboard.write && deps.ClipboardItem) {
        try {
            // Before opening X: Chrome only writes the clipboard while this tab has focus.
            await nav.clipboard.write([new deps.ClipboardItem({ 'image/png': blob })]);
            deps.open(intent);
            return 'copied';
        } catch (e) {
            // fall through to saving the file
        }
    }
    deps.download(blob, filename);
    deps.open(intent);
    return 'downloaded';
}

const state = {
    pattern: 'd',
    limits: { game: 2, cat: 1 },
    items: [],
    mosaic: [], // items for D: without Twitch, over state.period (null while loading)
    images: null,
    mosaicImages: null,
    monthStart: null,
    monthLabel: '',
    period: null, // {start, end} of D; starts as the month on screen
    layout: 0, // which of D's candidate layouts is shown (0 = the tidiest)
    periodLoad: 0, // bumps on every period change, so a slow answer for an old period is dropped
    year: { channelId: null, year: 0, stats: null, avatar: null, load: 0 }, // Y: one person's year (stats null while loading)
    heading: '',
    shareUrl: '',
    filename: '',
    canvas: null,
    blob: null, // the PNG of canvas, encoded as soon as it is shown
    busy: false,
};

function $(id) { return document.getElementById(id); }

function setNote(text) { $('si-note').textContent = text; }

/**
 * Show a finished picture and encode its PNG right away: Safari only lets share() run straight
 * from the tap, so the file must already exist when the button is pressed.
 */
function showCanvas(canvas) {
    const submit = $('si-submit');
    $('si-preview').replaceChildren(canvas);
    state.canvas = canvas;
    state.blob = null;
    submit.disabled = true;
    canvas.toBlob((blob) => {
        if (state.canvas !== canvas) return; // replaced meanwhile
        state.blob = blob;
        submit.disabled = !blob;
        if (!blob) setNote('画像を作れませんでした。時間をおいてもう一度お試しください。');
    }, 'image/png');
}

function renderPreview() {
    const preview = $('si-preview');
    const submit = $('si-submit');
    document.querySelectorAll('#si-tabs [data-pattern]').forEach((b) => {
        b.classList.toggle('is-active', b.dataset.pattern === state.pattern);
        b.setAttribute('aria-selected', String(b.dataset.pattern === state.pattern));
    });
    const isD = state.pattern === 'd';
    const isY = state.pattern === 'y';
    $('si-year').hidden = !isY;
    $('si-steps').hidden = !isD;
    $('si-period').hidden = !isD;
    if (isY) { renderYear(); return; }
    state.shareUrl = window.ccShare.stateUrl();
    const label = isD ? periodLabel(state.period) : state.monthLabel;
    state.heading = shareText(window.ccShare.title(), label);
    state.filename = isD ? periodFilename(state.period) : periodFilename({ start: state.monthStart, end: state.monthEnd });
    $('si-heading').textContent = `📷 ${label}の配信結果を共有`;
    state.canvas = null;
    state.blob = null;

    if (isD && !state.mosaic) {
        preview.classList.remove('is-empty');
        preview.textContent = '配信を読み込み中…';
        submit.disabled = true;
        setNote('');
        return;
    }
    if (!(isD ? state.mosaic : state.items).length) {
        preview.textContent = isD ? 'この期間の配信はありません' : 'この月の配信はありません';
        preview.classList.add('is-empty');
        submit.disabled = true;
        setNote('');
        return;
    }
    preview.classList.remove('is-empty');

    if (!(isD ? state.mosaicImages : state.images)) {
        preview.textContent = 'サムネイルを読み込み中…';
        submit.disabled = true;
        return;
    }

    const canvas = document.createElement('canvas');
    if (state.pattern !== 'd') {
        const stats = state.pattern === 'b' ? monthStats(state.items) : null;
        const tiles = stats && STAT_TILES.map((t) => ({ key: t.key, label: t.label, value: t.format(stats[t.key]) }));
        drawMonthImage(canvas, state.items, { monthStart: state.monthStart, title: state.heading, tiles, images: state.images });
        showCanvas(canvas);
        setNote('');
        return;
    }
    const res = drawMosaic(canvas, state.mosaic, {
        title: state.heading, gameMax: state.limits.game, categoryMax: state.limits.cat, images: state.mosaicImages,
        layout: state.layout,
    });
    showCanvas(canvas);
    $('si-layout-wrap').hidden = res.layouts < 2;
    $('si-layout-pos').textContent = `${(state.layout % res.layouts) + 1}/${res.layouts}`;
    const parts = [];
    if (res.foldedGames.length) parts.push(`ゲームにまとめた：${res.foldedGames.join('、')}`);
    if (res.foldedCategories.length) parts.push(`その他にまとめた：${res.foldedCategories.join('、')}`);
    setNote(parts.join(' ／ '));
}

/** Y: the card of the chosen person, or what is being waited for. */
function renderYear() {
    const preview = $('si-preview');
    const { channelId, year, stats, avatar } = state.year;
    const channel = window.ccShare.channels().find((c) => c.id === channelId);
    const name = channel ? channel.name : '';
    state.heading = `${name} ${year}年の配信まとめ`;
    state.filename = `channel-calendar-${year}-year.png`;
    state.shareUrl = channel ? window.ccShare.channelUrl(channelId) : window.ccShare.stateUrl();
    $('si-heading').textContent = `📷 ${year}年の配信まとめを共有`;
    state.canvas = null;
    state.blob = null;
    $('si-submit').disabled = true;
    setNote('');
    const message = !channel ? '表示中のチャンネルがありません'
        : !stats ? '配信を読み込み中…'
            : !stats.streams ? 'この年の終了した配信はありません' : null;
    preview.classList.toggle('is-empty', Boolean(message));
    if (message) { preview.textContent = message; return; }
    const canvas = document.createElement('canvas');
    drawYear(canvas, stats, { name, color: channel.color, avatar, year });
    showCanvas(canvas);
}

/** Fetch the chosen person's year; a slow answer for an earlier choice is dropped. */
function loadYear() {
    const y = state.year;
    const load = ++y.load;
    y.stats = null;
    y.avatar = null;
    renderPreview();
    const channel = window.ccShare.channels().find((c) => c.id === y.channelId);
    if (!channel) return;
    const { start, end } = yearRange(y.year);
    const icon = channel.thumbnail_url;
    Promise.all([
        window.ccShare.fetchChannelStreams(channel.id, start, end),
        loadImages([icon]),
    ]).then(([events, images]) => {
        if (load !== y.load) return;
        y.stats = yearStats(toShareItems(events, start, end));
        y.avatar = images.get(icon) || null;
        if (state.pattern === 'y') renderPreview();
    }).catch(() => {
        if (load !== y.load || state.pattern !== 'y') return;
        $('si-preview').textContent = '配信を読み込めませんでした。時間をおいてもう一度お試しください。';
    });
}

/** Opening the tab: offer the people on screen, keeping the last choice when it is still there. */
function openYear() {
    const y = state.year;
    const channels = window.ccShare.channels();
    if (!channels.some((c) => c.id === y.channelId)) y.channelId = channels.length ? channels[0].id : null;
    // The year on screen first of all, so 2026 can still be made in January 2027.
    if (!y.year) y.year = state.monthStart.getFullYear();
    const newest = Math.max(new Date().getFullYear(), y.year);
    const oldest = Math.min(newest - 4, y.year);
    $('si-year-channel').replaceChildren(...channels.map((c) => new Option(c.name, c.id, false, c.id === y.channelId)));
    $('si-year-year').replaceChildren(...Array.from({ length: newest - oldest + 1 }, (_, i) => newest - i)
        .map((n) => new Option(`${n}年`, n, false, n === y.year)));
    loadYear();
}

/** Fill the preset menu and date inputs for the current period. */
function showPeriod() {
    $('si-preset').value = presetFor(state.period);
    $('si-from').value = toInputValue(state.period.start);
    $('si-to').value = toInputValue(new Date(state.period.end.getFullYear(), state.period.end.getMonth(), state.period.end.getDate() - 1));
    $('si-period-error').hidden = true;
}

/** Switch D to another period: fetch its events, then its pictures. */
function setPeriod(range) {
    state.period = range;
    state.layout = 0;
    showPeriod();
    const load = ++state.periodLoad;
    state.mosaic = null;
    state.mosaicImages = null;
    renderPreview();
    window.ccShare.fetchEvents(range.start, range.end).then((events) => {
        if (load !== state.periodLoad) return;
        state.mosaic = mosaicItems(toShareItems(events, range.start, range.end));
        renderPreview();
        return loadImages(state.mosaic.flatMap((i) => [i.thumb, i.avatar])).then((images) => {
            if (load !== state.periodLoad) return;
            state.mosaicImages = images;
            if (state.pattern !== 'y') renderPreview();
        });
    }).catch(() => {
        if (load !== state.periodLoad) return;
        state.mosaic = [];
        state.mosaicImages = new Map();
        renderPreview();
        setNote('配信を読み込めませんでした。時間をおいてもう一度お試しください。');
    });
}

function onDatesChanged() {
    const range = rangeFromInputs($('si-from').value, $('si-to').value);
    if (range.error) {
        $('si-period-error').textContent = range.error;
        $('si-period-error').hidden = false;
        return;
    }
    setPeriod(range);
}

function close() { $('share-image-modal').hidden = true; }

async function submit() {
    if (!state.blob || state.busy) return;
    const btn = $('si-submit');
    state.busy = true;
    btn.disabled = true;
    try {
        // No await before this call: share() has to start inside the tap (see showCanvas).
        const result = await shareOrDownload(state.blob, state.filename, state.heading, state.shareUrl);
        if (result !== 'cancelled') close();
    } catch (e) {
        setNote('画像を作れませんでした。時間をおいてもう一度お試しください。');
    } finally {
        state.busy = false;
        btn.disabled = !state.blob;
    }
}

let wired = false;
function wire() {
    if (wired) return;
    wired = true;
    document.querySelectorAll('#si-tabs [data-pattern]').forEach((b) => b.addEventListener('click', () => {
        state.pattern = b.dataset.pattern;
        if (state.pattern === 'y') openYear();
        else renderPreview();
    }));
    document.querySelectorAll('#si-steps [data-step]').forEach((b) => b.addEventListener('click', () => {
        const key = b.dataset.step;
        state.limits[key] = Math.max(0, state.limits[key] + Number(b.dataset.delta));
        state.layout = 0;
        $(`si-${key}-max`).textContent = String(state.limits[key]);
        renderPreview();
    }));
    $('si-layout').addEventListener('click', () => {
        state.layout++;
        renderPreview();
    });
    $('si-year-channel').addEventListener('change', (e) => {
        state.year.channelId = Number(e.target.value);
        loadYear();
    });
    $('si-year-year').addEventListener('change', (e) => {
        state.year.year = Number(e.target.value);
        loadYear();
    });
    const preset = $('si-preset');
    preset.replaceChildren(...PRESETS.map((p) => new Option(p.label, p.key)));
    preset.addEventListener('change', () => {
        const range = presetRange(preset.value);
        if (range) setPeriod(range);
        else $('si-from').focus();   // 期間を指定: keep the dates, let them be edited
    });
    $('si-from').addEventListener('change', onDatesChanged);
    $('si-to').addEventListener('change', onDatesChanged);
    $('si-cancel').addEventListener('click', close);
    $('si-submit').addEventListener('click', submit);
    $('share-image-modal').addEventListener('click', (e) => { if (e.target === e.currentTarget) close(); });
}

const sameRange = (a, b) => +a.start === +b.start && +a.end === +b.end;

export function open() {
    wire();
    const { events, start, end } = window.ccShare.monthEvents();
    state.items = toShareItems(events, start, end);
    // D starts on the month on screen, from the same events; another period is fetched on demand.
    state.periodLoad++;
    state.period = { start, end };
    state.layout = 0;
    state.mosaic = mosaicItems(state.items);
    state.images = null;
    state.mosaicImages = null;
    state.monthStart = start;
    state.monthEnd = end;
    state.monthLabel = monthLabel(start);
    showPeriod();
    $('si-submit').textContent = isMobile() ? '画像を作って共有' : '画像をコピーして X を開く';
    $('si-game-max').textContent = String(state.limits.game);
    $('si-cat-max').textContent = String(state.limits.cat);
    $('share-image-modal').hidden = false;
    state.year.year = 0; // follow the month on screen again
    if (state.pattern === 'y') openYear();
    else renderPreview();

    const items = state.items;
    // Every picture any tab needs: the thumbnails (Twitch too, for the calendar) and the channel icons.
    loadImages(items.flatMap((i) => [i.thumb, i.avatar])).then((images) => {
        if (state.items !== items) return; // reopened for another month meanwhile
        state.images = images;
        if (state.pattern === 'y') {
            if (sameRange(state.period, { start: state.monthStart, end: state.monthEnd })) state.mosaicImages = images;
            return; // Y does not use these; leave its picture alone
        }
        if (state.mosaicImages === null && sameRange(state.period, { start: state.monthStart, end: state.monthEnd })) state.mosaicImages = images;
        renderPreview();
    });
}

if (typeof window !== 'undefined') {
    window.ccShareImage = { open };
}
