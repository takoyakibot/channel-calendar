<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $pageTitle = $group ? $group->name . ' | ' . config('app.name', 'Channel Calendar') : config('app.name', 'Channel Calendar');
        $pageUrl = $group ? url('/' . $group->path) : url('/');
        $pageDescription = $group
            ? $group->name . 'の配信スケジュール - ' . config('app.name', 'Channel Calendar')
            : config('app.name', 'Channel Calendar') . ' - 配信スケジュールをまとめてチェック';
        $pageImage = $group?->thumbnail_url;
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $pageUrl }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name', 'Channel Calendar') }}">
    <meta name="twitter:card" content="{{ $pageImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    @if ($pageImage)
        <meta property="og:image" content="{{ $pageImage }}">
        <meta name="twitter:image" content="{{ $pageImage }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/share-image/index.js'])
    <x-ga4 />
    <script>
    (function(){var c=document.documentElement.classList,t;try{t=localStorage.getItem('cc.theme')}catch(e){}
    if(t==='dark'||(!t&&matchMedia('(prefers-color-scheme:dark)').matches))c.add('dark');})();
    </script>
    <style>
        :root {
            --cc-bg: #f9fafb; --cc-surface: #fff; --cc-surface-hover: #f9fafb; --cc-surface-alt: #f3f4f6;
            --cc-text: #111827; --cc-text-sub: #1f2937; --cc-text-secondary: #374151;
            --cc-text-tertiary: #6b7280; --cc-text-muted: #9ca3af;
            --cc-border: #e5e7eb; --cc-border-light: #d1d5db;
            --cc-active-bg: #111827; --cc-active-text: #fff;
            --cc-manual-bg: #eef0f3; --cc-manual-hover: #e3e6ea; --cc-manual-text: #4b5563;
            --cc-modal-overlay: rgba(0,0,0,0.4); --cc-tweet-bg: #f9fafb; --cc-input-bg: #fff;
            --cc-flash-bg: #fef08a; --cc-flash-ring: #facc15;
            --cc-flash-mid: #fef9c3; --cc-flash-mid-ring: #fde047;
            --cc-flash-end: var(--cc-surface);
        }
        .dark {
            --cc-bg: #0c0c0e; --cc-surface: #1a1a1c; --cc-surface-hover: #222224; --cc-surface-alt: #27272a;
            --cc-text: #f4f4f5; --cc-text-sub: #e4e4e7; --cc-text-secondary: #a1a1aa;
            --cc-text-tertiary: #71717a; --cc-text-muted: #52525b;
            --cc-border: #27272a; --cc-border-light: #3f3f46;
            --cc-active-bg: #f4f4f5; --cc-active-text: #18181b;
            --cc-manual-bg: #1e1e22; --cc-manual-hover: #27272a; --cc-manual-text: #a1a1aa;
            --cc-modal-overlay: rgba(0,0,0,0.6); --cc-tweet-bg: #18181b; --cc-input-bg: #27272a;
            --cc-flash-bg: #854d0e; --cc-flash-ring: #a16207;
            --cc-flash-mid: #713f12; --cc-flash-mid-ring: #854d0e;
            --cc-flash-end: var(--cc-surface);
        }
        /* Class rules below (e.g. .modal-overlay { display:flex }) would otherwise
           outrank the preflight [hidden] rule and keep hidden elements visible. */
        [hidden] { display: none !important; }
        .card-meta .time .src-icon { margin-left: 0.3rem; font-size: 0.75rem; font-weight: 400; vertical-align: 0.05em; opacity: 0.8; }
        .card:hover .src-icon { opacity: 1; }

        @keyframes cc-new-flash {
            0%   { background: var(--cc-flash-bg); box-shadow: 0 0 0 3px var(--cc-flash-ring); }
            60%  { background: var(--cc-flash-mid); box-shadow: 0 0 0 3px var(--cc-flash-mid-ring); }
            100% { background: var(--cc-flash-end); box-shadow: 0 0 0 0 transparent; }
        }
        .card.is-new { animation: cc-new-flash 4s ease-out forwards; }
        .fc-event.is-new { animation: cc-new-flash 4s ease-out forwards; border-radius: 0.25rem; }

        .filter-section { margin-bottom: 1rem; }
        .filter-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
        .x-group-search { display: inline-flex; gap: 0.75rem; flex-wrap: wrap; font-size: 0.8125rem; }
        .x-group-search a { color: var(--cc-text-secondary); text-decoration: none; padding: 0.25rem 0.75rem; border: 1px solid var(--cc-border-light); border-radius: 9999px; background: var(--cc-surface); }
        .x-group-search a:hover { background: var(--cc-surface-alt); color: var(--cc-text); }
        .x-group-search .x-group-links { display: inline-flex; gap: 0.75rem; flex-wrap: wrap; }
        .x-keyword-picks { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.25rem; }
        .x-keyword-picks label { position: relative; display: inline-flex; align-items: center; padding: 0.15rem 0.55rem; border: 1px solid var(--cc-border-light); border-radius: 9999px; font-size: 0.75rem; color: var(--cc-text-tertiary); cursor: pointer; user-select: none; }
        .x-keyword-picks label:has(input:checked) { background: var(--cc-active-bg); border-color: var(--cc-active-bg); color: var(--cc-active-text); }
        .x-keyword-picks input { position: absolute; opacity: 0; pointer-events: none; }
        .x-keyword-picks label:focus-within { outline: 2px solid var(--cc-active-bg); outline-offset: 1px; }
        .filter-toggle { display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.25rem 0; font-size: 0.875rem; font-weight: 600; color: var(--cc-text-secondary); background: none; border: none; cursor: pointer; }
        .filter-toggle:hover { color: var(--cc-text); }
        .filter-toggle .arrow { display: inline-block; transition: transform 0.15s; font-size: 0.75rem; }
        .filter-toggle .arrow.collapsed { transform: rotate(-90deg); }
        .channel-filter { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem; }
        .channel-filter label { display: flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem; cursor: pointer; border: 1px solid var(--cc-border); background: var(--cc-surface); }
        .channel-filter label:hover { background-color: var(--cc-surface-alt); }
        .channel-filter .filter-bulk { flex-basis: 100%; display: flex; gap: 0.375rem; }
        .channel-filter .filter-bulk button { padding: 0.2rem 0.6rem; font-size: 0.75rem; border: 1px solid var(--cc-border-light); border-radius: 9999px; background: var(--cc-surface); color: var(--cc-text-secondary); cursor: pointer; }
        .channel-filter .filter-bulk button:hover { background: var(--cc-surface-alt); color: var(--cc-text); }
        .channel-filter img { width: 1.25rem; height: 1.25rem; border-radius: 50%; object-fit: cover; }
        .channel-filter .x-link { margin-left: 0.25rem; font-size: 0.75rem; color: var(--cc-text-tertiary); text-decoration: none; padding: 0 0.2rem; border-radius: 0.25rem; }
        .channel-filter .x-link:hover { color: var(--cc-text); background: var(--cc-border); }
        .modal-hint { margin: 0.375rem 0 0; font-size: 0.75rem; color: var(--cc-text-tertiary); display: flex; flex-direction: column; gap: 0.25rem; }
        .modal-check { display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; color: var(--cc-text); cursor: pointer; }
        .tweet-preview { margin-top: 0.5rem; padding: 0.625rem 0.75rem; background: var(--cc-tweet-bg); border: 1px solid var(--cc-border); border-radius: 0.375rem; }
        .tweet-preview-author { font-size: 0.75rem; font-weight: 600; color: var(--cc-text-secondary); margin-bottom: 0.25rem; }
        .tweet-preview-text { font-size: 0.8125rem; line-height: 1.5; color: var(--cc-text-sub); white-space: pre-wrap; overflow-wrap: anywhere; max-height: 12rem; overflow-y: auto; user-select: text; cursor: text; }
        .tweet-preview-note { margin-top: 0.375rem; font-size: 0.6875rem; color: var(--cc-text-tertiary); }
        .modal-hint-text { font-size: 0.75rem; color: var(--cc-text-tertiary); }
        /* Schedule modal: nothing changes height after it opens. */
        .hint-stack { display: grid; }
        .hint-stack > * { grid-area: 1 / 1; }
        .hint-stack > .is-off { visibility: hidden; }
        .post-box { height: 14rem; display: flex; flex-direction: column; gap: 0.25rem; }
        .post-box .tweet-preview-author { margin-bottom: 0; }
        .post-body { flex: 1; min-height: 0; display: flex; gap: 0.5rem; }
        .post-box .tweet-preview-text { flex: 1; min-width: 0; max-height: none; }
        .post-photos { flex: none; width: 6rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.25rem; }
        .post-photos:empty { display: none; }
        .post-photos img { display: block; width: 100%; border-radius: 0.25rem; }
        #schedule-modal input:disabled { opacity: 0.45; }
        #schedule-modal .modal-actions { align-items: flex-start; }
        #schedule-modal .modal-actions .modal-error { flex: 1; min-width: 0; margin: 0; align-self: center; }
        .modal-hint a { color: #2563eb; text-decoration: none; }
        .modal-hint a:hover { text-decoration: underline; }

        .view-toggle { display: inline-flex; border: 1px solid var(--cc-border-light); border-radius: 0.5rem; overflow: hidden; background: var(--cc-surface); }
        .view-toggle button { padding: 0.375rem 0.875rem; font-size: 0.875rem; color: var(--cc-text-secondary); background: transparent; border: 0; cursor: pointer; }
        .view-toggle button + button { border-left: 1px solid var(--cc-border-light); }
        .view-toggle button.is-active { background: var(--cc-active-bg); color: var(--cc-active-text); }

        .page-head { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-bottom: 1.25rem; }
        .page-head-main { min-width: 0; }
        .page-head-main h1 { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .page-head-actions { display: flex; align-items: center; gap: 0.5rem; flex: none; }
        @media (max-width: 480px) { .page-head-actions .btn-label { display: none; } }
        .view-bar { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.75rem; }
        /* Header drop-down menus (共有 / ☰). */
        .menu { position: relative; }
        .menu-panel { position: absolute; right: 0; top: calc(100% + 0.375rem); z-index: 60; min-width: 14rem; padding: 0.375rem; display: flex; flex-direction: column; background: var(--cc-surface); border: 1px solid var(--cc-border); border-radius: 0.5rem; box-shadow: 0 10px 25px -5px rgb(0 0 0 / 0.15); }
        .menu-panel[hidden] { display: none; }
        .menu-item { display: flex; align-items: center; gap: 0.5rem; width: 100%; padding: 0.5rem 0.625rem; border: 0; border-radius: 0.375rem; background: none; color: var(--cc-text); font: inherit; font-size: 0.875rem; text-align: left; text-decoration: none; white-space: nowrap; cursor: pointer; }
        .menu-item:hover, .menu-item:focus-visible { background: var(--cc-surface-alt); outline: none; }
        .menu-item[hidden] { display: none; }
        .menu-item:disabled { opacity: 0.5; cursor: default; background: none; }
        .menu-item .menu-hint { font-size: 0.75rem; color: var(--cc-text-tertiary); }
        .menu-item.menu-sub { padding: 0.125rem 0.625rem 0.375rem 2.375rem; font-size: 0.75rem; color: var(--cc-text-secondary); }
        .menu-note { width: 17rem; max-width: calc(100vw - 3rem); margin: 0; padding: 0.375rem 0.625rem; font-size: 0.75rem; line-height: 1.6; color: var(--cc-text-secondary); }
        /* Too wide to hang off its own button on a phone: align it to the header instead. */
        @media (max-width: 480px) { .page-head { position: relative; } .menu.menu-wide { position: static; } }
        .menu-icon { width: 1.25rem; flex: none; text-align: center; }
        .menu-icon.line { color: #06c755; font-weight: 700; }
        .menu-sep { height: 1px; margin: 0.25rem 0; background: var(--cc-border); }
        /* No separator with nothing visible after it (the login link stays hidden until cookies are allowed). */
        .menu-sep:not(:has(~ :not([hidden]))) { display: none; }
        .title-row { display: flex; align-items: center; gap: 0.625rem; min-width: 0; }
        .back-link { font-size: 1.25rem; color: var(--cc-text-tertiary); text-decoration: none; line-height: 1; flex: none; }
        .back-link:hover { color: var(--cc-text); }
        .title-row h1 { font-size: 1.5rem; font-weight: 700; color: var(--cc-text); line-height: 1.2; margin: 0; min-width: 0; }
        .subgroup-toggles { display: flex; flex-wrap: wrap; gap: 0.375rem; margin-bottom: 0.75rem; }
        .subgroup-toggles button { padding: 0.3rem 0.75rem; font-size: 0.8125rem; border: 1px solid var(--cc-border-light); border-radius: 9999px; background: var(--cc-surface); color: var(--cc-text-secondary); cursor: pointer; transition: background 0.1s, color 0.1s; }
        .subgroup-toggles button:hover { background: var(--cc-surface-alt); }
        .subgroup-toggles button.is-active { background: var(--cc-active-bg); color: var(--cc-active-text); border-color: var(--cc-active-bg); }
        .subgroup-hint { align-self: center; font-size: 0.75rem; color: var(--cc-text-tertiary); margin-left: 0.25rem; }
        .shared-note { margin: 0 0 0.75rem; padding: 0.5rem 0.75rem; border-radius: 0.375rem; background: var(--cc-surface-alt); border: 1px solid var(--cc-border); font-size: 0.8125rem; color: var(--cc-text-secondary); }
        .shared-note button { margin-left: 0.5rem; padding: 0.125rem 0.625rem; border: 1px solid var(--cc-border-light); border-radius: 0.375rem; background: var(--cc-surface); color: var(--cc-text); font: inherit; font-weight: 700; cursor: pointer; }
        .shared-note a { margin-left: 0.5rem; color: inherit; font-weight: 700; }

        .card .delete-btn { display: none; position: absolute; top: 0.25rem; right: 0.25rem; width: 1.25rem; height: 1.25rem; border-radius: 50%; border: none; background: #ef4444; color: #fff; font-size: 0.625rem; cursor: pointer; line-height: 1; padding: 0; }
        .card:hover .delete-btn { display: flex; align-items: center; justify-content: center; }
        .card { position: relative; }


        .site-footer { margin-top: 2.5rem; padding-top: 1rem; border-top: 1px solid var(--cc-border); display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; font-size: 0.75rem; color: var(--cc-text-tertiary); }
        .site-footer nav { display: flex; flex-wrap: wrap; gap: 0.5rem 1rem; }
        .site-footer a { color: var(--cc-text-tertiary); text-decoration: none; }
        .site-footer a:hover { color: var(--cc-text); text-decoration: underline; }

        .board-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.75rem; flex-wrap: wrap; }
        .board-toolbar .nav { display: inline-flex; gap: 0.25rem; }
        .board-toolbar .nav button { padding: 0.375rem 0.75rem; font-size: 0.875rem; border: 1px solid var(--cc-border-light); border-radius: 0.375rem; background: var(--cc-surface); color: var(--cc-text-secondary); cursor: pointer; }
        .board-toolbar .nav button:hover { background: var(--cc-surface-alt); }
        .board-toolbar .range { font-weight: 600; color: var(--cc-text); }

        .board { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 0.5rem; padding-bottom: 0.5rem; }
        @media (max-width: 767px) { .board { grid-template-columns: 1fr; } .day-col { min-height: 0; } }
        .day-col { background: var(--cc-surface); border: 1px solid var(--cc-border); border-radius: 0.5rem; display: flex; flex-direction: column; min-height: 12rem; min-width: 0; }
        .day-col.is-today { border-color: var(--cc-text); box-shadow: 0 0 0 1px var(--cc-text) inset; }
        .day-col.is-past { opacity: 0.7; }
        .day-head { padding: 0.5rem 0.75rem; border-bottom: 1px solid var(--cc-border); display: flex; align-items: baseline; gap: 0.375rem; }
        .day-head .d { font-size: 1.125rem; font-weight: 700; color: var(--cc-text); }
        .day-head .w { font-size: 0.8125rem; color: var(--cc-text-tertiary); }
        .day-head .w.sun { color: #dc2626; }
        .day-head .w.sat { color: #2563eb; }
        .day-head .today-tag { margin-left: auto; font-size: 0.625rem; font-weight: 700; color: var(--cc-active-text); background: var(--cc-active-bg); padding: 0.125rem 0.5rem; border-radius: 9999px; }
        .day-body { padding: 0.5rem; display: flex; flex-direction: column; gap: 0.5rem; }
        .day-body .empty { color: var(--cc-text-muted); font-size: 0.8125rem; text-align: center; padding: 1rem 0; }

        .card { display: block; min-width: 0; text-decoration: none; color: inherit; border: 1px solid var(--cc-border); border-left: 4px solid #9ca3af; border-radius: 0.375rem; padding: 0.5rem; background: var(--cc-surface); }
        .card:hover { background: var(--cc-surface-hover); border-color: var(--cc-border-light); }
        /* State by background, not by dimming: reserved frames carry a pale tint of the
           channel colour, live ones a red tint; ended ones look like the rest of the page. */
        .card.is-upcoming { background: color-mix(in srgb, var(--ev, #9ca3af) 14%, var(--cc-surface)); }
        .card.is-upcoming:hover { background: color-mix(in srgb, var(--ev, #9ca3af) 24%, var(--cc-surface)); }
        .card.is-live { background: color-mix(in srgb, #dc2626 12%, var(--cc-surface)); border-color: #dc2626; }
        .card.is-live:hover { background: color-mix(in srgb, #dc2626 20%, var(--cc-surface)); border-color: #dc2626; }
        @supports not (background: color-mix(in srgb, red 50%, blue)) {
            .card.is-upcoming { background: var(--cc-surface-alt); }
            .card.is-live { background: #fee2e2; }
            .dark .card.is-live { background: #450a0a; }
        }
        /* Manually entered schedules: dashed, slightly muted, so they read as "unofficial". */
        .card.is-manual { border-style: dashed; border-width: 1px 1px 1px 4px; border-color: #9ca3af; background: var(--cc-manual-bg); }
        .card.is-manual:hover { background: var(--cc-manual-hover); }
        .card.is-manual .card-title { color: var(--cc-manual-text); }
        .card.is-manual .card-meta .time { color: var(--cc-text-secondary); }
        .fc-ev.is-manual { outline: 1px dashed #9ca3af; outline-offset: -1px; border-radius: 0.25rem; opacity: 0.85; }
        .card-head { display: flex; align-items: center; gap: 0.375rem; margin-bottom: 0.3rem; min-width: 0; }
        .avatar { width: 1.75rem; height: 1.75rem; border-radius: 50%; object-fit: cover; flex: none; background: var(--cc-border); }
        .avatar-fallback { width: 1.75rem; height: 1.75rem; border-radius: 50%; flex: none; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; font-size: 0.8125rem; }
        .card-meta { min-width: 0; display: flex; flex-direction: column; flex: 1 1 auto; }
        .card-meta .time { font-weight: 700; font-size: 0.875rem; color: var(--cc-text); line-height: 1.2; white-space: nowrap; }
        .card-meta .ch { font-size: 0.6875rem; color: var(--cc-text-tertiary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .card-title { font-size: 0.78rem; line-height: 1.35; color: var(--cc-text-sub); overflow-wrap: anywhere; display: -webkit-box; -webkit-line-clamp: 5; -webkit-box-orient: vertical; overflow: hidden; }
        /* Optional thumbnails on the board (🖼 toggle): the picture takes the room, the title shrinks to two lines. */
        .card-thumb { display: block; width: 100%; aspect-ratio: 16 / 9; object-fit: cover; border-radius: 0.25rem; margin-top: 0.35rem; background: var(--cc-border); }
        .board.with-thumbs .card-title { -webkit-line-clamp: 2; }
        /* A thumbnail that failed to load (expired Twitch VOD, deleted video): channel-tinted panel with the icon. */
        .card-thumb.thumb-fallback, .fc-ev .fc-ev-thumb.thumb-fallback { --ev: #9ca3af; display: flex; align-items: center; justify-content: center; background: color-mix(in srgb, var(--ev) 30%, var(--cc-surface)); }
        .thumb-fallback .avatar, .thumb-fallback .avatar-fallback { width: 2.25rem; height: 2.25rem; opacity: 0.85; }
        .fc-ev .thumb-fallback .fc-ev-img, .fc-ev .thumb-fallback .fc-ev-dot { width: 1.5rem; height: 1.5rem; opacity: 0.85; }
        .video-btn.is-on { background: var(--cc-active-bg); color: var(--cc-active-text); border-color: var(--cc-active-bg); }
        .badge { display: inline-block; padding: 0.0625rem 0.4rem; border-radius: 9999px; font-size: 0.625rem; font-weight: 700; margin-left: auto; flex: none; }
        .badge.live { background: #dc2626; color: #fff; }
        .badge.done { background: var(--cc-border); color: var(--cc-text-tertiary); }
        .badge.members { background: #f3e8ff; color: #6b21a8; margin-left: 0.25rem; }
        /* Weekly trends panel (issue #50) and tagging (issue #51). */
        .trends-section { margin-bottom: 1rem; }
        .trends { margin-top: 0.5rem; padding: 0.75rem 1rem; background: var(--cc-surface); border: 1px solid var(--cc-border); border-radius: 0.5rem; }
        .trend-cols { display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 0.75rem 1.5rem; }
        .trends h4 { margin: 0 0 0.375rem; font-size: 0.8125rem; font-weight: 700; color: var(--cc-text-secondary); }
        .trends ul { list-style: none; margin: 0; padding: 0; }
        .trend-row { display: flex; align-items: center; gap: 0.5rem; padding: 0.25rem 0.5rem; font-size: 0.875rem; color: var(--cc-text); border-radius: 0.25rem; }
        .trend-row:nth-child(odd) { background: var(--cc-surface-alt); }
        .trend-name { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .trend-count { flex: none; font-weight: 700; font-size: 0.8125rem; }
        .trend-delta { margin-left: 0.25rem; font-size: 0.6875rem; font-weight: 700; }
        .trend-delta.up { color: #dc2626; }
        .trend-delta.down { color: #2563eb; }
        .trend-avatars { display: inline-flex; gap: 0.125rem; margin-left: auto; flex: none; align-items: center; }
        .trend-avatars img, .trend-avatars .fc-ev-dot { width: 1.25rem; height: 1.25rem; border-radius: 50%; object-fit: cover; }
        .trend-more { font-size: 0.6875rem; color: var(--cc-text-tertiary); }
        .trend-empty { font-size: 0.8125rem; color: var(--cc-text-muted); }
        .trend-table { width: 100%; border-collapse: collapse; font-size: 0.8125rem; }
        .trend-table th { text-align: left; font-weight: 600; color: var(--cc-text-tertiary); padding: 0.2rem 0.5rem; white-space: nowrap; }
        .trend-table td { padding: 0.25rem 0.5rem; color: var(--cc-text); }
        .trend-table th.num, .trend-table td.num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .trend-table td.zero { color: var(--cc-text-muted); }
        .trend-table tbody tr:nth-child(odd) { background: var(--cc-surface-alt); }
        .trend-table tr.total td { font-weight: 700; }
        .trend-table .member { display: flex; align-items: center; gap: 0.375rem; min-width: 0; }
        .trend-table .member span.name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .trend-table .member img, .trend-table .member .fc-ev-dot { width: 1.25rem; height: 1.25rem; border-radius: 50%; object-fit: cover; flex: none; }
        /* Figures belong to the previous month/week until the new ones arrive. */
        #trends-panel.is-stale { opacity: 0.5; transition: opacity 0.15s; }
        .unmatched-list { display: flex; flex-wrap: wrap; gap: 0.375rem; margin-top: 0.375rem; }
        .unmatched-chip { display: inline-flex; align-items: center; flex-wrap: wrap; gap: 0.25rem; padding: 0.2rem 0.5rem; border: 1px dashed var(--cc-border-light); border-radius: 0.5rem; font-size: 0.8125rem; color: var(--cc-text); }
        .unmatched-chip.is-busy { opacity: 0.5; pointer-events: none; }
        .unmatched-chip.is-busy .unmatched-actions::after { content: '分類中…'; font-size: 0.6875rem; color: var(--cc-text-tertiary); }
        .unmatched-chip.is-busy .unmatched-btn, .unmatched-chip.is-busy .classify-picker { display: none; }
        /* Classified: stays where it was (no reflow under the cursor) until the next refresh. */
        .unmatched-chip.is-done { border-style: solid; opacity: 0.6; pointer-events: none; }
        .unmatched-chip.is-done .unmatched-term { text-decoration: line-through; }
        .unmatched-done { font-size: 0.6875rem; color: var(--cc-text-secondary); margin-left: 0.25rem; }
        .unmatched-count { color: var(--cc-text-tertiary); font-size: 0.6875rem; }
        .unmatched-actions { display: inline-flex; gap: 0.2rem; margin-left: 0.25rem; }
        .unmatched-btn { padding: 0.1rem 0.45rem; font-size: 0.6875rem; border: 1px solid var(--cc-border-light); border-radius: 9999px; background: var(--cc-surface); color: var(--cc-text-secondary); cursor: pointer; }
        .unmatched-btn:hover { background: var(--cc-surface-alt); color: var(--cc-text); }
        .unmatched-btn.ok { background: var(--cc-active-bg); color: var(--cc-active-text); border-color: var(--cc-active-bg); }
        .classify-picker { display: inline-flex; flex-wrap: wrap; gap: 0.25rem; align-items: center; width: 100%; margin-top: 0.25rem; }
        .classify-picker .classify-term { font-size: 0.75rem; padding: 0.15rem 0.3rem; border: 1px solid var(--cc-border-light); border-radius: 0.25rem; background: var(--cc-input-bg); color: var(--cc-text); width: 9rem; min-width: 0; }
        .classify-picker select { font-size: 0.75rem; padding: 0.15rem 0.3rem; border: 1px solid var(--cc-border-light); border-radius: 0.25rem; background: var(--cc-input-bg); color: var(--cc-text); max-width: 14rem; }
        .trend-status { font-size: 0.75rem; color: #dc2626; margin-top: 0.25rem; }
        .stream-search { padding: 0.3rem 0.6rem; font-size: 0.8125rem; border: 1px solid var(--cc-border-light); border-radius: 9999px; background: var(--cc-input-bg); color: var(--cc-text); width: 14rem; max-width: 100%; }
        .modal.wide { max-width: 40rem; }
        /* "まとめて登録": a pasted announcement read into rows to check before registering. */
        .modal.import { max-width: 48rem; }
        .modal textarea { width: 100%; padding: 0.5rem; border: 1px solid var(--cc-border-light); border-radius: 0.375rem; font-size: 0.875rem; background: var(--cc-input-bg); color: var(--cc-text); resize: vertical; }
        .import-rows { max-height: 55vh; overflow-y: auto; margin-top: 0.5rem; border-top: 1px solid var(--cc-border-light); }
        .import-row { display: grid; grid-template-columns: auto 9rem 6.5rem minmax(0, 1fr) 8.5rem; gap: 0.375rem 0.5rem; align-items: center; padding: 0.5rem 0.25rem; border-bottom: 1px solid var(--cc-border-light); }
        .import-row input:not([type=checkbox]), .import-row select { padding: 0.35rem 0.4rem; border: 1px solid var(--cc-border-light); border-radius: 0.375rem; font-size: 0.8125rem; background: var(--cc-input-bg); color: var(--cc-text); min-width: 0; }
        .import-row .import-title, .import-row .import-status { grid-column: 2 / -1; }
        .import-row .import-status { font-size: 0.75rem; color: var(--cc-text-tertiary); }
        .import-row .import-status.is-error { color: #dc2626; }
        .import-row.is-done { opacity: 0.55; }
        @media (max-width: 640px) {
            .import-row { grid-template-columns: auto minmax(0, 1fr) minmax(0, 1fr); }
            .import-row .import-channel, .import-row .import-platform { grid-column: 2 / -1; }
        }
        .key-status { font-size: 0.875rem; color: var(--cc-text); margin: 0.75rem 0; }
        /* Month share image (#83): pattern tabs, a preview of the real PNG, and the fold steppers for D. */
        .modal.share-image { max-width: 44rem; }
        .si-tabs { display: flex; flex-wrap: wrap; gap: 0.375rem; margin-bottom: 0.75rem; }
        .si-tabs button { flex: 1 0 auto; padding: 0.4rem 0.5rem; font-size: 0.8125rem; border: 1px solid var(--cc-border-light); border-radius: 0.375rem; background: var(--cc-surface); color: var(--cc-text-secondary); cursor: pointer; }
        .si-tabs button.is-active { border-color: var(--cc-active-bg); background: var(--cc-active-bg); color: var(--cc-active-text); font-weight: 700; }
        .si-preview { display: flex; align-items: center; justify-content: center; min-height: 10rem; border: 1px solid var(--cc-border); border-radius: 0.375rem; background: var(--cc-surface-alt); color: var(--cc-text-tertiary); font-size: 0.875rem; overflow: hidden; }
        /* Tall pictures (A/B) shrink to fit so the buttons stay on screen. */
        .si-preview canvas { display: block; width: auto; height: auto; max-width: 100%; max-height: 55vh; }
        .si-steps { display: flex; flex-wrap: wrap; gap: 0.5rem 1.25rem; margin-top: 0.75rem; font-size: 0.8125rem; color: var(--cc-text-secondary); }
        .si-steps > span { display: inline-flex; align-items: center; gap: 0.375rem; }
        .si-steps button { width: 1.75rem; height: 1.75rem; border-radius: 9999px; border: 1px solid var(--cc-border-light); background: var(--cc-surface); color: var(--cc-text); cursor: pointer; }
        .si-steps b { min-width: 1.25rem; text-align: center; color: var(--cc-text); }
        .si-steps .si-layout-btn { width: auto; padding: 0 0.75rem; }
        .si-steps > span[hidden] { display: none; }
        .si-period { display: flex; flex-wrap: wrap; align-items: center; gap: 0.375rem 0.5rem; margin-bottom: 0.75rem; font-size: 0.8125rem; color: var(--cc-text-secondary); }
        .si-period select, .si-period input { padding: 0.25rem 0.4rem; font-size: 0.8125rem; border: 1px solid var(--cc-border-light); border-radius: 0.375rem; background: var(--cc-input-bg); color: var(--cc-text); }
        .si-period .si-period-error { flex-basis: 100%; margin: 0; font-size: 0.75rem; color: #dc2626; }
        .si-note { margin: 0.5rem 0 0; font-size: 0.75rem; color: var(--cc-text-tertiary); min-height: 1em; }
        .search-classify { display: flex; flex-wrap: wrap; align-items: center; gap: 0.375rem; margin: -0.25rem 0 0.75rem; font-size: 0.8125rem; color: var(--cc-text-secondary); }
        .search-results { list-style: none; margin: 0; padding: 0; max-height: 60vh; overflow-y: auto; }
        .search-results li { display: flex; gap: 0.5rem; align-items: flex-start; padding: 0.4rem 0.25rem; border-top: 1px solid var(--cc-border); font-size: 0.8125rem; }
        .search-results li:first-child { border-top: none; }
        .search-results .when { flex: none; width: 5.5rem; color: var(--cc-text-tertiary); font-variant-numeric: tabular-nums; }
        .search-results .who { flex: none; width: 1.25rem; }
        .search-results .who img, .search-results .who .fc-ev-dot { width: 1.25rem; height: 1.25rem; border-radius: 50%; object-fit: cover; }
        .search-results .what { min-width: 0; flex: 1; }
        .search-results .what a { color: var(--cc-text); text-decoration: none; overflow-wrap: anywhere; }
        .search-results .what a:hover { text-decoration: underline; }
        .search-results .meta { display: flex; flex-wrap: wrap; gap: 0.2rem; margin-top: 0.15rem; align-items: center; }
        .search-results .meta .ch { font-size: 0.6875rem; color: var(--cc-text-tertiary); margin-right: 0.25rem; }
        .search-empty { font-size: 0.8125rem; color: var(--cc-text-muted); padding: 0.5rem 0; }
        .card-tags { display: flex; flex-wrap: wrap; gap: 0.2rem; margin-top: 0.3rem; }
        .tag-chip { display: inline-block; padding: 0 0.4rem; border-radius: 9999px; font-size: 0.625rem; font-weight: 600; line-height: 1.5; }
        .tag-chip.game { background: #dbeafe; color: #1e40af; }
        .dark .tag-chip.game { background: #1e3a5f; color: #bfdbfe; }
        .tag-chip.category { background: #dcfce7; color: #166534; }
        .dark .tag-chip.category { background: #14532d; color: #bbf7d0; }
        .tag-chip.add { border: 1px dashed var(--cc-border-light); color: var(--cc-text-muted); cursor: pointer; opacity: 0.6; }
        .tag-chip.add:hover { opacity: 1; color: var(--cc-text); border-color: var(--cc-text-muted); }
        .tag-chip.is-pending { opacity: 0.55; }
        .cc-toast { position: fixed; left: 50%; bottom: 1.25rem; transform: translateX(-50%); z-index: 200; max-width: calc(100vw - 2rem); padding: 0.6rem 1rem; border-radius: 0.5rem; background: #b91c1c; color: #fff; font-size: 0.8125rem; box-shadow: 0 8px 24px rgb(0 0 0 / 0.2); }
        .tag-chip-remove { margin-left: 0.2rem; cursor: pointer; opacity: 0.55; }
        .tag-chip-remove:hover { opacity: 1; color: #dc2626; }
        /* Clips / guest appearances registered from a URL (issue #46, #47). */
        .card.is-post .card-meta .time { font-size: 0.8125rem; }
        .video-btn { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.375rem 0.75rem; font-size: 0.875rem; border: 1px solid var(--cc-border-light); border-radius: 0.5rem; background: var(--cc-surface); color: var(--cc-text-secondary); cursor: pointer; white-space: nowrap; }
        .video-btn:hover { background: var(--cc-surface-alt); color: var(--cc-text); }
        .kind-radios { display: flex; flex-wrap: wrap; gap: 0.5rem 1rem; }
        .kind-radios label { display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.875rem; color: var(--cc-text); cursor: pointer; }
        .member-checks { display: flex; flex-wrap: wrap; gap: 0.375rem; max-height: 10rem; overflow-y: auto; }
        .member-checks label { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.2rem 0.6rem; border: 1px solid var(--cc-border); border-radius: 9999px; font-size: 0.8125rem; color: var(--cc-text); cursor: pointer; }
        .member-checks .member-more { flex-basis: 100%; }
        .member-checks .member-more summary { cursor: pointer; font-size: 0.75rem; color: var(--cc-text-secondary); margin: 0.125rem 0 0.375rem; }
        .member-checks label:has(input:checked) { background: var(--cc-active-bg); color: var(--cc-active-text); border-color: var(--cc-active-bg); }
        .video-preview { margin-top: 0.5rem; padding: 0.5rem 0.625rem; background: var(--cc-tweet-bg); border: 1px solid var(--cc-border); border-radius: 0.375rem; font-size: 0.8125rem; display: flex; gap: 0.5rem; align-items: flex-start; }
        .video-preview img { width: 4.5rem; border-radius: 0.25rem; flex: none; }
        .video-preview .vp-title { font-weight: 600; color: var(--cc-text); overflow-wrap: anywhere; }
        .video-preview .vp-meta { color: var(--cc-text-tertiary); font-size: 0.75rem; margin-top: 0.125rem; }
        .badge.short { background: #fee2e2; color: #991b1b; }
        .dark .badge.short { background: #7f1d1d; color: #fecaca; }
        .badge.upload { background: #dbeafe; color: #1e40af; }
        .dark .badge.upload { background: #1e3a5f; color: #bfdbfe; }
        .badge.new { background: #fde047; color: #713f12; }
        .badge.twitch { background: #9146ff; color: #fff; }
        .fc-ev .badge.twitch { font-size: 0.55rem; padding: 0 0.3rem; margin-left: 0; }
        .badge.tiktok { background: #010101; color: #fff; box-shadow: inset 0 0 0 1px #fe2c55; }
        .fc-ev .badge.tiktok { font-size: 0.55rem; padding: 0 0.3rem; margin-left: 0; }
        .fc-ev .badge.new { font-size: 0.55rem; padding: 0 0.3rem; margin-left: 0; }
        .card-head .badge + .badge { margin-left: 0.25rem; }

        .fc-event { cursor: pointer; }
        .fc-ev { display: flex; align-items: center; gap: 0.25rem; overflow: hidden; padding: 0 0.125rem; }
        .fc-ev img, .fc-ev .fc-ev-dot { width: 1rem; height: 1rem; border-radius: 50%; flex: none; object-fit: cover; }
        .fc-ev .fc-ev-time { font-weight: 700; font-size: 0.7rem; color: var(--cc-text); flex: none; }
        .fc-ev .fc-ev-title { font-size: 0.7rem; color: var(--cc-text-sub); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        /* Month view with the 🖼 toggle on: the thumbnail wraps onto its own line under the title row,
           capped near one day's width so an event spanning midnight doesn't get a double-size picture. */
        .fc-ev.has-thumb { flex-wrap: wrap; padding-bottom: 0.125rem; }
        .fc-ev.has-thumb .fc-ev-title { flex: 1 1 0; min-width: 0; }
        .fc-ev .fc-ev-thumb-row { flex: 0 0 100%; }
        .fc-ev .fc-ev-thumb { display: block; width: 100%; height: auto; max-width: 11rem; aspect-ratio: 16 / 9; border-radius: 0.2rem; background: var(--cc-border); }
        /* Ended entries are not dimmed in the month view either; LIVE is already red. */
        /* Block events (all-day manual entries) sit on the pastel channel colour, not
           on the page surface, so their text must stay dark in both themes. */
        /* Month blocks: a pale tint of the channel colour on the page surface plus a
           solid colour bar on the left (like the board cards), so the theme's text
           colours stay readable whatever the channel colour is. */
        .fc .fc-daygrid-event.cc-tint { --ev: #9ca3af; background-color: color-mix(in srgb, var(--ev) 24%, var(--cc-surface)) !important; border: 1px solid transparent !important; border-left: 3px solid var(--ev) !important; }
        .fc-daygrid-block-event .fc-ev-time { color: var(--cc-text); }
        .fc-daygrid-block-event .fc-ev-title { color: var(--cc-text-sub); }
        @supports not (background: color-mix(in srgb, red 50%, blue)) {
            .fc .fc-daygrid-event.cc-tint { background-color: var(--ev) !important; }
            .fc-daygrid-block-event .fc-ev-time { color: #111827; }
            .fc-daygrid-block-event .fc-ev-title { color: #1f2937; }
        }

        .tooltip { position: absolute; z-index: 50; background: var(--cc-surface); border: 1px solid var(--cc-border); border-radius: 0.5rem; padding: 0.75rem; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); pointer-events: none; max-width: 320px; font-size: 0.875rem; }
        .tooltip .channel-name { font-weight: 600; margin-bottom: 0.25rem; }
        .tooltip .stream-title { color: var(--cc-text-secondary); overflow-wrap: anywhere; }
        .tooltip .stream-time { color: var(--cc-text-tertiary); font-size: 0.75rem; margin-top: 0.25rem; }

        .add-btn { display: flex; align-items: center; justify-content: center; width: 100%; padding: 0.25rem 0; margin-top: auto; border: 1px dashed var(--cc-border-light); border-radius: 0.375rem; background: transparent; color: var(--cc-text-muted); font-size: 1rem; cursor: pointer; transition: background 0.1s, color 0.1s; }
        .add-btn:hover { background: var(--cc-surface-alt); color: var(--cc-text-secondary); border-color: var(--cc-text-muted); }

        /* A modal taller than the viewport scrolls inside the overlay; margin:auto centres it
           only while it fits, so its top and its buttons are never pushed off-screen. */
        .modal-overlay { position: fixed; inset: 0; z-index: 100; background: var(--cc-modal-overlay); display: flex; padding: 1rem; overflow-y: auto; overscroll-behavior: contain; }
        .modal { background: var(--cc-surface); border-radius: 0.75rem; box-shadow: 0 20px 60px rgb(0 0 0 / 0.15); width: 100%; max-width: 24rem; padding: 1.5rem; margin: auto; }
        .modal h3 { font-size: 1rem; font-weight: 700; color: var(--cc-text); margin: 0 0 1rem; }
        .modal .modal-field { display: flex; flex-direction: column; gap: 0.25rem; margin-bottom: 0.75rem; }
        .modal .modal-field label { font-size: 0.75rem; font-weight: 600; color: var(--cc-text-tertiary); }
        /* Not checkboxes: the `background` shorthand would wipe the check-mark image
           and `color` would make the checked fill blend into the surface. */
        .modal .modal-field input:not([type=checkbox]):not([type=radio]), .modal .modal-field select { padding: 0.5rem; border: 1px solid var(--cc-border-light); border-radius: 0.375rem; font-size: 0.875rem; background: var(--cc-input-bg); color: var(--cc-text); }
        .modal .modal-actions { display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1rem; }
        .modal .modal-actions button { padding: 0.5rem 1rem; border-radius: 0.375rem; font-size: 0.875rem; cursor: pointer; }
        .modal .btn-cancel { background: var(--cc-surface); border: 1px solid var(--cc-border-light); color: var(--cc-text-secondary); }
        .modal .btn-cancel:hover { background: var(--cc-surface-alt); }
        .modal .btn-submit { background: var(--cc-active-bg); border: none; color: var(--cc-active-text); }
        .modal .btn-submit:hover { background: var(--cc-text-secondary); }
        .modal .modal-error { color: #dc2626; font-size: 0.75rem; margin-top: 0.5rem; }
        .tag-options { list-style: none; margin: 0.25rem 0 0; padding: 0.25rem; max-height: 14rem; overflow-y: auto; border: 1px solid var(--cc-border-light); border-radius: 0.375rem; background: var(--cc-input-bg); }
        .tag-options li { display: flex; align-items: center; gap: 0.4rem; padding: 0.35rem 0.5rem; border-radius: 0.25rem; font-size: 0.875rem; color: var(--cc-text); cursor: pointer; }
        .tag-options li:hover { background: var(--cc-surface-alt); }
        .tag-options li[aria-selected="true"] { background: var(--cc-active-bg); color: var(--cc-active-text); }
        .tag-options li[aria-disabled="true"] { cursor: default; opacity: 0.5; background: none; color: var(--cc-text); }
        .tag-options li .tag-option-note { margin-left: auto; font-size: 0.6875rem; opacity: 0.75; }
        .tag-options li.tag-option-group { cursor: default; background: none; padding: 0.4rem 0.5rem 0.15rem; font-size: 0.6875rem; font-weight: 600; color: var(--cc-text-tertiary); }
        .tag-options li.tag-option-empty { cursor: default; color: var(--cc-text-muted); background: none; }


        .dark .fc { --fc-border-color: var(--cc-border); --fc-page-bg-color: var(--cc-surface); --fc-neutral-bg-color: var(--cc-surface-alt); --fc-today-bg-color: rgba(255,255,255,0.04); }
        .dark .fc .fc-button { background: var(--cc-surface); border-color: var(--cc-border-light); color: var(--cc-text-secondary); }
        .dark .fc .fc-button:hover { background: var(--cc-surface-alt); }
        .dark .fc .fc-button-active, .dark .fc .fc-button:active { background: var(--cc-active-bg) !important; color: var(--cc-active-text) !important; }
        .dark .fc .fc-col-header-cell-cushion, .dark .fc .fc-daygrid-day-number { color: var(--cc-text); text-decoration: none; }
        .dark .fc .fc-toolbar-title { color: var(--cc-text); }
        .dark .fc .fc-day-today { background: rgba(255,255,255,0.04) !important; }
    </style>
</head>
<body style="background:var(--cc-bg);color:var(--cc-text)">
    <div class="max-w-screen-2xl mx-auto px-4 py-8">
        <header class="page-head">
            <div class="page-head-main">
                <div class="title-row">
                    @if ($group->parent)
                        <a href="{{ url('/' . $group->parent->path) }}" class="back-link">←</a>
                    @else
                        <a href="{{ url('/') }}" class="back-link">←</a>
                    @endif
                    <h1>{{ $group->name }}</h1>
                </div>
            </div>
            <div class="page-head-actions">
                <button type="button" class="video-btn" id="video-post-btn" title="切り抜き動画や、他チャンネルへの出演を URL から登録（ログイン不要）">📎<span class="btn-label"> 動画を登録</span></button>
                @auth
                    <button type="button" class="video-btn" id="import-btn" title="X などの配信予定の告知文を貼り付けて、まとめて登録（Claude API キーが必要）">🤖<span class="btn-label"> まとめて登録</span></button>
                @endauth
                <div class="menu menu-wide">
                    <button type="button" class="video-btn menu-trigger" id="calendar-menu-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="calendar-menu" aria-label="カレンダーに追加" title="自分のカレンダーに配信予定を追加">📅<span class="btn-label"> カレンダーに追加</span></button>
                    <div class="menu-panel" id="calendar-menu" role="menu" aria-labelledby="calendar-menu-btn" hidden>
                        <a class="menu-item" role="menuitem" href="{{ preg_replace('/^https?:/', 'webcal:', url('/api/ical/' . $group->path . '.ics')) }}"><span class="menu-icon">🍎</span><span class="menu-label">iPhone・Mac のカレンダーに追加</span></a>
                        <p class="menu-note">開いた画面で「照会」を選びます。開かないときは Safari でこのページを開いてください。</p>
                        <p class="menu-note"><b>🔔 10 分前に通知を受け取るには</b><br>追加したあと、iPhone の 設定 → アプリ → カレンダー → カレンダーアカウント → 照会したカレンダー → 追加したカレンダー で、<b>「通知を削除」をオフ</b>にします（最初はオンになっていることがあります）。</p>
                        @if ($group->googleCalendar?->published_at)
                            <div class="menu-sep" role="separator"></div>
                            <a class="menu-item" role="menuitem" href="{{ $group->googleCalendar->subscribeUrl() }}" target="_blank" rel="noopener noreferrer"><span class="menu-icon">📅</span><span class="menu-label">Google カレンダーに追加</span></a>
                            <p class="menu-note">スマホで追加できないときは、パソコンのブラウザで開いてください。通知は、パソコンの Google カレンダーの 設定 → 追加したカレンダー →「予定の通知」で追加します。</p>
                        @endif
                        <div class="menu-sep" role="separator"></div>
                        <p class="menu-note">予定の変更も自動で反映されますが、少し時間がかかることがあります。</p>
                    </div>
                </div>
                <div class="menu">
                    <button type="button" class="video-btn menu-trigger" id="share-menu-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="share-menu">共有 <span aria-hidden="true">▾</span></button>
                    <div class="menu-panel" id="share-menu" role="menu" aria-labelledby="share-menu-btn" hidden>
                        <a class="menu-item" role="menuitem" id="share-x-btn"
                           href="https://x.com/intent/tweet?url={{ urlencode($pageUrl) }}&text={{ urlencode($pageTitle) }}"
                           target="_blank" rel="noopener noreferrer"><span class="menu-icon">𝕏</span><span class="menu-label">X で共有</span></a>
                        <label class="menu-item menu-sub" title="Xの共有文に各配信のチャンネル名を入れる">
                            <input type="checkbox" id="share-x-channels" @checked($shareWithChannels)>チャンネル名を入れる
                        </label>
                        <a class="menu-item" role="menuitem"
                           href="https://social-plugins.line.me/lineit/share?url={{ urlencode($pageUrl) }}"
                           target="_blank" rel="noopener noreferrer"><span class="menu-icon line">L</span><span class="menu-label">LINE で共有</span></a>
                        <div class="menu-sep" role="separator"></div>
                        <button type="button" class="menu-item" role="menuitem" id="copy-url-btn"><span class="menu-icon">🔗</span><span class="menu-label">URL をコピー</span></button>
                        <button type="button" class="menu-item" role="menuitem" id="copy-state-url-btn" title="今の表示（ビュー・日付・サムネ・絞り込み）のままのURLをコピー"><span class="menu-icon">📌</span><span class="menu-label">今の表示の URL をコピー</span></button>
                        <button type="button" class="menu-item" role="menuitem" id="share-image-btn" title="この月の配信をサムネイル入りの画像にして共有"><span class="menu-icon">📷</span><span class="menu-label">配信結果を画像で共有</span><span class="menu-hint" id="share-image-hint" hidden>（月表示のみ）</span></button>
                    </div>
                </div>
                <div class="menu">
                    <button type="button" class="video-btn menu-trigger" id="account-menu-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="account-menu" aria-label="メニュー" title="メニュー">☰</button>
                    <div class="menu-panel" id="account-menu" role="menu" aria-labelledby="account-menu-btn" hidden>
                        <button type="button" class="menu-item" role="menuitem" id="theme-toggle"><span class="menu-icon" id="theme-icon">🌙</span><span class="menu-label" id="theme-label">ダークモード</span></button>
                        <div class="menu-sep" role="separator"></div>
                        @guest
                            <a href="{{ route('auth.google') }}" class="menu-item" role="menuitem" data-cc-login><span class="menu-icon">👤</span><span class="menu-label">ログイン</span></a>
                        @else
                            @if (Auth::user()->is_admin)
                                <a href="{{ url('/admin/channels') }}" class="menu-item" role="menuitem"><span class="menu-icon">⚙</span><span class="menu-label">管理画面</span></a>
                            @endif
                            <button type="button" class="menu-item" role="menuitem" id="anthropic-key-btn"><span class="menu-icon">🔑</span><span class="menu-label">Claude API キー</span></button>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="menu-item" role="menuitem"><span class="menu-icon">↩</span><span class="menu-label">ログアウト</span></button>
                            </form>
                        @endguest
                    </div>
                </div>
            </div>
        </header>

        @if ($children->isNotEmpty())
            @if ($children->isNotEmpty())
                <div id="subgroup-toggles" class="subgroup-toggles" role="group" aria-label="サブグループで絞り込み">
                    @foreach ($children as $child)
                        <button type="button" data-group-id="{{ $child->id }}">{{ $child->name }}</button>
                    @endforeach
                    <span class="subgroup-hint" id="subgroup-hint" aria-live="polite">クリックすると、そのグループだけに絞り込みます</span>
                </div>
            @endif
        @endif

        {{-- What the group is up to this week: streams per game / category, who did them,
             and the bracket terms nobody has classified yet (issues #50, #51). --}}
        <div class="trends-section">
            <div class="filter-head">
                <button type="button" id="trends-toggle" class="filter-toggle" aria-expanded="true" aria-controls="trends-panel">
                    <span class="arrow" id="trends-arrow">▼</span>
                    集計結果
                    <span class="subgroup-hint" id="trends-range"></span>
                </button>
                <input type="search" id="stream-search" class="stream-search" placeholder="🔍 配信タイトルを検索" aria-label="配信タイトルを検索">
            </div>
            <div id="trends-panel" class="trends">
                <div class="trend-cols">
                    <div>
                        <h4>🎮 ゲーム</h4>
                        <ul id="trend-games"></ul>
                    </div>
                    <div>
                        <h4>🏷 カテゴリ</h4>
                        <ul id="trend-categories"></ul>
                    </div>
                </div>
                <div id="trend-members-wrap" style="margin-top: 0.75rem;">
                    <h4>📊 本数</h4>
                    <div style="overflow-x: auto;">
                        <table class="trend-table">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th class="num" title="配信（予約枠・ゲリラ）">配信</th>
                                    <th class="num">Short</th>
                                    <th class="num">動画</th>
                                    <th class="num" title="登録された切り抜き">切り抜き</th>
                                    <th class="num" title="他チャンネルへの出演">出演</th>
                                </tr>
                            </thead>
                            <tbody id="trend-totals"></tbody>
                        </table>
                    </div>
                    {{-- Per-member numbers exist for the curious, folded away and in name order — not a ranking. --}}
                    <button type="button" id="trend-members-toggle" class="filter-toggle" aria-expanded="false" aria-controls="trend-members-detail" style="margin-top: 0.375rem; font-size: 0.75rem; font-weight: 500;">
                        <span class="arrow collapsed" id="trend-members-arrow">▼</span>
                        メンバー別の内訳
                    </button>
                    <div id="trend-members-detail" hidden style="overflow-x: auto;">
                        <table class="trend-table">
                            <tbody id="trend-members"></tbody>
                        </table>
                    </div>
                </div>
                <div id="trend-unmatched-wrap" hidden style="margin-top: 0.75rem;">
                    <h4>未分類の語句 <span class="modal-hint-text">— タイトルの【】から拾った語です。分類すると、その語を含む配信すべてに自動でタグが付きます（誰でも操作できます）</span></h4>
                    <div id="trend-unmatched" class="unmatched-list"></div>
                    <div id="trend-status" class="trend-status" hidden></div>
                </div>
            </div>
        </div>

        <div class="filter-section">
            {{-- Rendered collapsed so the list does not flash open before the script applies the saved state. --}}
            <div class="filter-head">
                <button type="button" id="filter-toggle" class="filter-toggle" aria-expanded="false" aria-controls="channel-filter">
                    <span class="arrow collapsed" id="filter-arrow">▼</span>
                    チャンネル
                </button>
                @auth
                    {{-- Filled by the script once the group's channels are known. --}}
                    <span id="x-group-search" class="x-group-search" hidden></span>
                @endauth
            </div>
            <div id="channel-filter" class="channel-filter" hidden></div>
        </div>

        {{-- How the calendar is shown, right above it: board / month and thumbnails. --}}
        <div class="view-bar">
            <div class="view-toggle" role="tablist">
                <button type="button" data-view="board" class="is-active">週ボード</button>
                <button type="button" data-view="month">月</button>
            </div>
            <button type="button" class="video-btn" id="thumb-toggle" aria-pressed="false" title="予定にサムネイルを表示（週ボードではタイトルが短くなります）">🖼 サムネ</button>
        </div>
        {{-- The channel filter is remembered across pages, so a small group can end up with nothing left to show. --}}
        <p id="all-hidden-note" class="shared-note" role="status" hidden>チャンネルがすべて非表示に設定されているため、予定が表示されていません。<button type="button" id="all-hidden-show">すべて表示</button></p>
        <section id="board-view">
            <div class="board-toolbar">
                <div class="nav">
                    <button type="button" id="board-prev" title="1週間戻る">« 前の週</button>
                    <button type="button" id="board-prev-day" title="1日戻る">‹ 前日</button>
                    <button type="button" id="board-today" title="今日から7日間を表示">今日</button>
                    <button type="button" id="board-next-day" title="1日進む">翌日 ›</button>
                    <button type="button" id="board-next" title="1週間進む">次の週 »</button>
                </div>
                <div class="range" id="board-range"></div>
            </div>
            <div id="board" class="board"></div>
        </section>

        <section id="month-view" hidden>
            <div id="calendar"></div>
        </section>

        <footer class="site-footer">
            <span>配信情報は YouTube Data API を利用して取得しています。各配信・チャンネルの権利はそれぞれの運営者および YouTube に帰属します。</span>
            <nav>
                <a href="{{ url('/terms') }}">利用規約</a>
                <a href="{{ url('/privacy') }}">プライバシーポリシー</a>
                <a href="https://www.youtube.com/t/terms" target="_blank" rel="noopener noreferrer">YouTube 利用規約</a>
                <a href="#" data-cc-reset>Cookie 設定</a>
            </nav>
        </footer>
    </div>

    <div id="tooltip" class="tooltip" hidden></div>

    @auth
    <div id="schedule-modal" class="modal-overlay" hidden>
        <div class="modal">
            <h3>予定を登録 — <span id="modal-date-label"></span></h3>
            <div class="modal-field">
                <label for="modal-channel">チャンネル</label>
                <select id="modal-channel"></select>
            </div>
            <div class="modal-field">
                <label for="modal-title">タイトル</label>
                <input type="text" id="modal-title" placeholder="配信タイトル" maxlength="255">
            </div>
            <div class="modal-field">
                <label for="modal-platform">配信先</label>
                <select id="modal-platform">
                    <option value="">YouTube / Twitch</option>
                    <option value="tiktok">TikTok LIVE</option>
                </select>
            </div>
            <div class="modal-field">
                <label class="modal-check">
                    <input type="checkbox" id="modal-all-day" checked>
                    時間未定（その日のどこかで配信）
                </label>
                {{-- Both hints share one grid cell, so switching platform doesn't change the height. --}}
                <span class="modal-hint-text hint-stack" id="modal-all-day-hint">
                    <span data-platform="">時間が分かっている場合だけチェックを外して入力してください。公式の配信枠が立てば、この予定は自動的に消えます。</span>
                    <span data-platform="tiktok" class="is-off">時間が分かっている場合だけチェックを外して入力してください。TikTok LIVE は自動で取り込めないため、この予定はその日（時間指定なら3時間後）まで残ります。</span>
                </span>
            </div>
            <div class="modal-field">
                <label for="modal-time">時間</label>
                <input type="time" id="modal-time" value="20:00" disabled>
            </div>
            <div class="modal-field">
                <label for="modal-source-url">情報元URL（任意）</label>
                <input type="url" id="modal-source-url" placeholder="https://x.com/... 告知ツイートなど" maxlength="2048">
                <p class="modal-hint">
                    <a id="modal-x-search" href="#" target="_blank" rel="noopener noreferrer" style="visibility: hidden">𝕏 このチャンネルの告知を X で探す ↗</a>
                </p>
                {{-- A fixed-height box that is always shown, so loading the post moves nothing.
                     The post text is selectable, so the relevant part can be copied into the title. --}}
                <div id="modal-tweet-preview" class="tweet-preview post-box">
                    <div class="modal-hint-text" id="modal-preview-status">X の投稿 URL を入れると、ここに本文が出ます。</div>
                    <div class="tweet-preview-author" id="modal-tweet-author"></div>
                    <div class="post-body">
                        <div class="tweet-preview-text" id="modal-tweet-text"></div>
                        <div class="post-photos" id="modal-tweet-photos"></div>
                    </div>
                    <div class="tweet-preview-note">必要な部分を選択してコピーし、タイトルに貼り付けてください。</div>
                </div>
            </div>
            <div class="modal-actions">
                {{-- Beside the buttons rather than above them, so an error doesn't push them down. --}}
                <p id="modal-error" class="modal-error" hidden></p>
                <button type="button" class="btn-cancel" id="modal-cancel">キャンセル</button>
                <button type="button" class="btn-submit" id="modal-submit">登録</button>
            </div>
        </div>
    </div>

    {{-- The signed-in user's own Claude API key, for "まとめて登録". --}}
    <div id="key-modal" class="modal-overlay" hidden>
        <div class="modal">
            <h3>🔑 Claude API キー</h3>
            <p class="modal-hint-text">告知文からのまとめて登録に使います。料金はこのキーの Anthropic アカウントに請求されます（Claude Haiku 5.5 で、1 回 1 円未満が目安）。キーは暗号化して保存し、画面には表示しません。</p>
            <p id="key-status" class="key-status"></p>
            <div class="modal-field">
                <label for="key-input">登録するキー</label>
                <input type="password" id="key-input" autocomplete="off" spellcheck="false" placeholder="sk-ant-…" maxlength="300">
                <a class="modal-hint-text" href="https://console.anthropic.com/settings/keys" target="_blank" rel="noopener noreferrer">キーを発行する（Claude Console）↗</a>
            </div>
            <p id="key-error" class="modal-error" hidden></p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" id="key-delete" hidden>削除</button>
                <button type="button" class="btn-cancel" id="key-cancel">閉じる</button>
                <button type="button" class="btn-submit" id="key-save">保存</button>
            </div>
        </div>
    </div>

    {{-- "まとめて登録": Claude reads a pasted announcement into rows; the person checks them before they are registered. --}}
    <div id="import-modal" class="modal-overlay" hidden>
        <div class="modal import">
            <h3>🤖 告知文からまとめて登録</h3>
            <div id="import-step-text">
                <div class="modal-field">
                    <label for="import-text">配信予定の告知文</label>
                    <textarea id="import-text" rows="10" maxlength="5000" placeholder="例）今週の配信予定&#10;12/8(月) 21:00 雑談&#10;12/10(水) 20:00〜 歌枠&#10;12/12(金) 時間未定 ゲーム"></textarea>
                    <span class="modal-hint-text">X の告知などをそのまま貼り付けてください。登録した Claude API キーで読み取り、登録の前に結果を確認できます。</span>
                </div>
                <p id="import-error" class="modal-error" hidden></p>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" id="import-cancel">キャンセル</button>
                    <button type="button" class="btn-submit" id="import-read">読み取る</button>
                </div>
            </div>
            <div id="import-step-review" hidden>
                <p class="modal-hint-text">チェックした予定を登録します。チャンネルや日時が違っていれば直してください。時刻が空欄の予定は「時間未定」で登録されます。</p>
                <div id="import-rows" class="import-rows"></div>
                <p id="import-review-error" class="modal-error" hidden></p>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" id="import-back">文章に戻る</button>
                    <button type="button" class="btn-submit" id="import-submit">登録</button>
                </div>
            </div>
        </div>
    </div>
    @endauth

    {{-- Clips / guest appearances: anyone can register one from a URL; the date comes from the video. --}}
    <div id="video-modal" class="modal-overlay" hidden>
        <div class="modal">
            <h3>切り抜き・出演を登録</h3>
            <div class="modal-field">
                <label for="vp-url">YouTube 動画の URL</label>
                <input type="url" id="vp-url" placeholder="https://www.youtube.com/watch?v=… / https://youtu.be/…" maxlength="2048">
                <span class="modal-hint-text">切り抜きチャンネルの動画や、メンバーがゲスト出演した他チャンネルの動画を登録できます（ログイン不要）。動画の公開日時の欄に載ります。</span>
                <span id="vp-status" class="modal-hint-text" hidden></span>
                <div id="vp-preview" class="video-preview" hidden>
                    <img id="vp-thumb" alt="" hidden>
                    <div>
                        <div class="vp-title" id="vp-title"></div>
                        <div class="vp-meta" id="vp-meta"></div>
                    </div>
                </div>
            </div>
            <div class="modal-field">
                <label>種別</label>
                <div class="kind-radios">
                    <label><input type="radio" name="vp-kind" value="clip" checked> 切り抜き</label>
                    <label><input type="radio" name="vp-kind" value="guest"> コラボ出演（他チャンネルにゲスト出演）</label>
                </div>
            </div>
            <div class="modal-field">
                <label>該当するメンバー</label>
                <div id="vp-members" class="member-checks"></div>
                <span class="modal-hint-text">タイトル・概要欄から見つかったメンバーにはチェックが入っています。違っていれば直してください。</span>
            </div>
            <p id="vp-error" class="modal-error" hidden></p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" id="vp-cancel">キャンセル</button>
                <button type="button" class="btn-submit" id="vp-submit" disabled>登録</button>
            </div>
        </div>
    </div>

    {{-- Month share image (#83): the dialog is driven by resources/js/share-image/index.js. --}}
    <div id="share-image-modal" class="modal-overlay" hidden>
        <div class="modal share-image">
            <h3 id="si-heading">📷 配信結果を共有</h3>
            <div id="si-tabs" class="si-tabs" role="tablist">
                <button type="button" role="tab" data-pattern="a">カレンダー</button>
                <button type="button" role="tab" data-pattern="b">まとめ＋カレンダー</button>
                <button type="button" role="tab" data-pattern="d">ジャンル別</button>
                <button type="button" role="tab" data-pattern="r">ランキング</button>
            </div>
            <div id="si-period" class="si-period" hidden>
                <label for="si-preset">期間</label>
                <select id="si-preset"></select>
                <input type="date" id="si-from" aria-label="開始日">
                <span>〜</span>
                <input type="date" id="si-to" aria-label="終了日">
                <p id="si-period-error" class="si-period-error" role="alert" hidden></p>
            </div>
            <div id="si-preview" class="si-preview"></div>
            <div id="si-steps" class="si-steps">
                <span>ゲーム：<button type="button" data-step="game" data-delta="-1" aria-label="減らす">‹</button><b id="si-game-max">2</b><button type="button" data-step="game" data-delta="1" aria-label="増やす">›</button>本以下は「その他ゲーム」へ</span>
                <span>それ以外：<button type="button" data-step="cat" data-delta="-1" aria-label="減らす">‹</button><b id="si-cat-max">1</b><button type="button" data-step="cat" data-delta="1" aria-label="増やす">›</button>本以下は「その他」へ</span>
                <span id="si-layout-wrap" hidden><button type="button" id="si-layout" class="si-layout-btn">↻ 別の配置</button><b id="si-layout-pos">1/1</b></span>
            </div>
            <p id="si-note" class="si-note"></p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" id="si-cancel">キャンセル</button>
                <button type="button" class="btn-submit" id="si-submit">画像を作って共有</button>
            </div>
        </div>
    </div>

    {{-- Title search results; opened from the search box or from an unclassified term's 🔍. --}}
    <div id="search-modal" class="modal-overlay" hidden>
        <div class="modal wide">
            <h3 id="search-title">配信を検索</h3>
            <div id="search-classify" class="search-classify" hidden></div>
            <ul id="search-results" class="search-results"></ul>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" id="search-close">閉じる</button>
            </div>
        </div>
    </div>

    {{-- Add a game / category tag to one stream (issue #51): anyone can add, only admins remove. --}}
    <div id="tag-modal" class="modal-overlay" hidden>
        <div class="modal">
            <h3>タグを付ける</h3>
            <p class="modal-hint-text" id="tag-modal-title" style="margin: -0.5rem 0 0.75rem;"></p>
            <div class="modal-field">
                <label for="tag-query">タグを検索（なければ新しく作れます）</label>
                <input type="text" id="tag-query" maxlength="60" placeholder="例: マイクラ、歌枠" autocomplete="off"
                       role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="tag-options">
                <ul id="tag-options" class="tag-options" role="listbox" aria-label="タグの候補"></ul>
                <div id="tag-new-kind" class="kind-radios" style="margin-top: 0.25rem;" hidden>
                    <span class="modal-hint-text">新しいタグの種別:</span>
                    <label><input type="radio" name="tag-new-kind" value="game" checked> ゲーム</label>
                    <label><input type="radio" name="tag-new-kind" value="category"> カテゴリ</label>
                </div>
                <span class="modal-hint-text">↑↓で選んで Enter、またはクリックで選んで「付ける」。何も入力しなければ、最近使ったタグが上に出ます。新しいタグ名はそのまま辞書に入り、同じ語を含む他の配信にも自動で付きます。付けたタグを外せるのは管理者だけです。</span>
            </div>
            <p id="tag-error" class="modal-error" hidden></p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" id="tag-cancel">キャンセル</button>
                <button type="button" class="btn-submit" id="tag-submit">付ける</button>
            </div>
        </div>
    </div>

    <div id="cc-toast" class="cc-toast" role="alert" hidden></div>

    <x-cookie-consent />
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.11/locales/ja.global.min.js"></script>
    <script>
    (function(){
        var btn = document.getElementById('theme-toggle');
        var icon = document.getElementById('theme-icon');
        var label = document.getElementById('theme-label');
        function syncIcon() {
            var dark = document.documentElement.classList.contains('dark');
            icon.textContent = dark ? '☀️' : '🌙';
            label.textContent = dark ? 'ライトモード' : 'ダークモード';
        }
        syncIcon();
        btn.addEventListener('click', function() {
            var isDark = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('cc.theme', isDark ? 'dark' : 'light'); } catch(e) {}
            syncIcon();
        });
    })();
    // Header menus (共有 / ☰): toggle on the button, close on an outside click or Esc,
    // arrow keys move between items. Picking an item closes the menu.
    function closeHeaderMenus(except) {
        document.querySelectorAll('.menu-trigger[aria-expanded="true"]').forEach(function (t) {
            if (t === except) return;
            t.setAttribute('aria-expanded', 'false');
            document.getElementById(t.getAttribute('aria-controls')).hidden = true;
        });
    }
    (function(){
        function items(panel) {
            return Array.from(panel.querySelectorAll('.menu-item[role="menuitem"]')).filter(function (el) { return !el.hidden && !el.disabled; });
        }
        document.querySelectorAll('.menu-trigger').forEach(function (trigger) {
            var panel = document.getElementById(trigger.getAttribute('aria-controls'));
            function open(focusFirst) {
                closeHeaderMenus(trigger);
                trigger.setAttribute('aria-expanded', 'true');
                panel.hidden = false;
                if (focusFirst) { var first = items(panel)[0]; if (first) first.focus(); }
            }
            trigger.addEventListener('click', function () {
                if (panel.hidden) { open(false); } else { closeHeaderMenus(); }
            });
            trigger.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown') { e.preventDefault(); open(true); }
            });
            panel.addEventListener('keydown', function (e) {
                var list = items(panel);
                var i = list.indexOf(document.activeElement);
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    var next = e.key === 'ArrowDown' ? i + 1 : i - 1;
                    list[(next + list.length) % list.length].focus();
                } else if (e.key === 'Escape') {
                    closeHeaderMenus();
                    trigger.focus();
                }
            });
            // Links and plain actions close the menu; copy buttons close it themselves after
            // showing "コピーしました", and the theme switch stays open to show the new label.
            panel.addEventListener('click', function (e) {
                var item = e.target.closest('.menu-item[role="menuitem"]');
                if (!item || item.id === 'theme-toggle' || item.id === 'copy-url-btn' || item.id === 'copy-state-url-btn') return;
                closeHeaderMenus();
            });
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.menu')) closeHeaderMenus();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeHeaderMenus();
        });
    })();
    // "コピーしました" on the menu item, then the menu closes.
    function flashCopied(btn) {
        var label = btn.querySelector('.menu-label');
        var original = label.textContent;
        label.textContent = 'コピーしました ✓';
        setTimeout(function () { label.textContent = original; closeHeaderMenus(); }, 1200);
    }
    var GROUP_SLUG = @json($group?->path, JSON_UNESCAPED_SLASHES);
    var GROUP_NAME = @json($group?->name);
    var CHILD_GROUPS = @json($children->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values());
    var CHILD_CHANNEL_MAP = @json($childChannelMap);
    var X_SEARCH_KEYWORDS = @json(\App\Support\XSearchKeywords::global());

    // "from:handle (global kws OR channel kws ...)" on X, newest first.
    function xSearchUrl(handle, extraKeywords) {
        var all = X_SEARCH_KEYWORDS.concat(extraKeywords || []).filter(function (k, i, arr) { return k && arr.indexOf(k) === i; });
        var terms = all.join(' OR ');
        return 'https://x.com/search?q=' + encodeURIComponent('from:' + handle + (terms ? ' (' + terms + ')' : '')) + '&f=live';
    }

    // "(from:a OR from:b ...) (kws ...)" for several accounts at once. X caps a
    // query around 500 characters, so long rosters are split into several links.
    var X_QUERY_MAX = 480;
    // keywords: exactly the ones to OR together (the group button lets people pick them).
    function xGroupSearchUrls(handles, keywords) {
        var all = (keywords || []).filter(function (k, i, arr) { return k && arr.indexOf(k) === i; });
        var terms = all.length ? ' (' + all.join(' OR ') + ')' : '';
        var urls = [];
        var batch = [];
        function flush() {
            if (!batch.length) return;
            var q = '(' + batch.map(function (h) { return 'from:' + h; }).join(' OR ') + ')' + terms;
            urls.push('https://x.com/search?q=' + encodeURIComponent(q) + '&f=live');
            batch = [];
        }
        handles.forEach(function (h) {
            var candidate = batch.concat([h]).map(function (x) { return 'from:' + x; }).join(' OR ').length + 2 + terms.length;
            if (batch.length && candidate > X_QUERY_MAX) flush();
            batch.push(h);
        });
        flush();
        return urls;
    }
    var IS_LOGGED_IN = @json(Auth::check());
    var IS_ADMIN = @json((bool) Auth::user()?->is_admin);
    var CSRF_TOKEN = @json(csrf_token());
    // A page left open past the session lifetime still holds the token it was rendered
    // with, and the server refuses it with a 419. csrfFetch sends the current token and,
    // on a 419, picks up a live one from /api/session (the remember cookie signs the user
    // back in on the way) and sends once more, so nothing typed is lost. ensureSession
    // runs as a form opens: if the page has sat a while it refreshes the token up front,
    // and when the login itself is gone it reloads now rather than after the typing.
    var SESSION_CHECK_AFTER_MS = 10 * 60 * 1000;
    var sessionCheckedAt = Date.now();
    var sessionRefreshing = null;
    function refreshSession() {
        if (!sessionRefreshing) {
            sessionRefreshing = fetch('/api/session', { headers: { Accept: 'application/json' }, cache: 'no-store' })
                .then(function (res) {
                    if (!res.ok) throw new Error('/api/session ' + res.status);
                    return res.json();
                })
                .then(function (data) {
                    CSRF_TOKEN = data.csrf_token;
                    sessionCheckedAt = Date.now();
                    return data;
                })
                .finally(function () { sessionRefreshing = null; });
        }
        return sessionRefreshing;
    }
    function ensureSession(requiresLogin) {
        if (Date.now() - sessionCheckedAt < SESSION_CHECK_AFTER_MS) return;
        refreshSession().then(function (data) {
            if (requiresLogin && IS_LOGGED_IN && !data.authenticated) {
                alert('ログインの有効期限が切れたため、ページを再読み込みします。');
                location.reload();
            }
        }).catch(function () {});
    }
    function csrfFetch(url, options) {
        function send() {
            var headers = Object.assign({}, options.headers, { 'X-CSRF-TOKEN': CSRF_TOKEN });
            return fetch(url, Object.assign({}, options, { headers: headers }));
        }
        return send().then(function (res) {
            if (res.status !== 419) {
                if (res.ok) sessionCheckedAt = Date.now();
                return res;
            }
            // A 419 is refused before anything runs, so sending again is safe.
            return refreshSession().then(send, function () { return res; });
        });
    }
    var CURRENT_USER_ID = @json(Auth::id());
    var ANTHROPIC_KEY_HINT = @json(\App\Http\Controllers\Api\AnthropicKeyController::hint(Auth::user()?->anthropicApiKey()));

    function apiUrl(path, params) {
        var parts = Object.keys(params).map(function (k) {
            return k + '=' + encodeURIComponent(params[k]);
        });
        if (GROUP_SLUG) {
            parts.push('group=' + encodeURIComponent(GROUP_SLUG));
        }
        return path + '?' + parts.join('&');
    }

    document.addEventListener('DOMContentLoaded', function () {
        var WEEKDAYS = ['日', '月', '火', '水', '木', '金', '土'];
        var BOARD_DAYS = 7;

        var boardEl = document.getElementById('board');
        var rangeEl = document.getElementById('board-range');
        var calendarEl = document.getElementById('calendar');
        var tooltipEl = document.getElementById('tooltip');
        var filterEl = document.getElementById('channel-filter');
        var boardView = document.getElementById('board-view');
        var monthView = document.getElementById('month-view');
        var toggleButtons = document.querySelectorAll('.view-toggle button');
        var filterToggleBtn = document.getElementById('filter-toggle');
        var filterArrow = document.getElementById('filter-arrow');

        var hiddenChannels = {};
        // A shared link sets the opening state: ?view=board|month&date=YYYY-MM-DD&thumbs=1|0&ch=1,2
        // (channels shown), &sub=3,4 (subgroups selected), and which panels are open:
        // &trends=1|0 (集計結果), &members=1|0 (メンバー別の内訳), &channels=1|0 (チャンネル).
        // It is for this page view only: while it is in effect nothing is written to
        // localStorage or the server prefs, so the viewer's own settings stay as they were.
        var urlState = (function () {
            var q = new URLSearchParams(window.location.search);
            var s = {};
            var view = q.get('view');
            if (view === 'board' || view === 'month') { s.view = view; }
            var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(q.get('date') || '');
            if (m) {
                var d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
                if (d.getMonth() === Number(m[2]) - 1 && d.getDate() === Number(m[3])) { s.date = d; }
            }
            var thumbs = q.get('thumbs');
            if (thumbs === '1' || thumbs === '0') { s.thumbs = thumbs === '1'; }
            var ch = (q.get('ch') || '').split(',').map(Number).filter(function (n) { return Number.isInteger(n) && n > 0; });
            if (ch.length) { s.ch = ch; }
            var childIds = CHILD_GROUPS.map(function (g) { return g.id; });
            var sub = (q.get('sub') || '').split(',').map(Number).filter(function (n) { return childIds.indexOf(n) !== -1; });
            if (sub.length) { s.sub = sub; }
            ['trends', 'members', 'channels'].forEach(function (k) {
                var v = q.get(k);
                if (v === '1' || v === '0') { s[k] = v === '1'; }
            });
            return Object.keys(s).length ? s : null;
        })();
        var persistState = !urlState;
        var sharedNote = null;
        if (urlState) {
            sharedNote = document.createElement('p');
            sharedNote.className = 'shared-note';
            sharedNote.textContent = '共有リンクの表示です（ここでの切り替えは保存されません）';
            var backLink = document.createElement('a');
            backLink.href = window.location.pathname;
            backLink.textContent = 'いつもの表示に戻す';
            sharedNote.appendChild(backLink);
            boardView.parentNode.insertBefore(sharedNote, boardView);
        }
        // The board opens on the Monday of the current week; the nav buttons may then
        // shift it, and "今日" puts today in the leftmost column.
        var boardStart = urlState && urlState.date ? startOfDay(urlState.date) : mondayOf(new Date());
        var highlightEventId = null;  // event id to flash after the next render (newly added schedule)
        var channelList = [];         // active channels from /api/channels, used by the filter and the schedule modal
        // Collapsed by default; an explicit choice (this browser, or server prefs for
        // logged-in users applied later) wins.
        var filterCollapsed = true;
        try {
            var savedFilterState = localStorage.getItem('cc.filterCollapsed');
            if (savedFilterState !== null) { filterCollapsed = savedFilterState === '1'; }
        } catch (e) {}
        if (urlState && urlState.channels !== undefined) { filterCollapsed = !urlState.channels; }
        filterEl.hidden = filterCollapsed;
        filterArrow.classList.toggle('collapsed', filterCollapsed);
        filterToggleBtn.addEventListener('click', function () {
            filterCollapsed = !filterCollapsed;
            filterEl.hidden = filterCollapsed;
            filterArrow.classList.toggle('collapsed', filterCollapsed);
            filterToggleBtn.setAttribute('aria-expanded', String(!filterCollapsed));
            if (persistState) { try { localStorage.setItem('cc.filterCollapsed', filterCollapsed ? '1' : '0'); } catch (e) {} }
            syncPrefsToServer();
        });
        var boardEvents = [];
        var calendar = null;

        // Thumbnails on the board cards and month view, off by default; remembered per browser.
        var showThumbs = false;
        try { showThumbs = localStorage.getItem('cc.thumbs') === '1'; } catch (e) {}
        if (urlState && urlState.thumbs !== undefined) { showThumbs = urlState.thumbs; }
        var thumbToggleBtn = document.getElementById('thumb-toggle');
        function applyThumbs() {
            boardEl.classList.toggle('with-thumbs', showThumbs);
            if (thumbToggleBtn) {
                thumbToggleBtn.classList.toggle('is-on', showThumbs);
                thumbToggleBtn.setAttribute('aria-pressed', String(showThumbs));
            }
        }
        applyThumbs();
        if (thumbToggleBtn) {
            thumbToggleBtn.addEventListener('click', function () {
                showThumbs = !showThumbs;
                if (persistState) { try { localStorage.setItem('cc.thumbs', showThumbs ? '1' : '0'); } catch (e) {} }
                applyThumbs();
                renderBoard();
                if (calendar) { calendar.refetchEvents(); }
            });
        }
        // We store YouTube's 120×90 "default" thumbnail; the 320×180 "mqdefault" exists at the same path.
        function thumbUrl(url) {
            return /i\.ytimg\.com\//.test(url) ? url.replace(/\/default(_live)?\.jpg/, '/mqdefault$1.jpg') : url;
        }
        // Stored thumbnails can die later (Twitch drops VODs after a week or so, videos get deleted);
        // swap a broken one for a panel in the channel colour so the layout and the card stay intact.
        // The channel icon on a tinted 16:9 frame: for a picture that fails to load, and for
        // manual entries, which have no picture of their own.
        function thumbFallback(props, color, cls, avatarSize) {
            var box = document.createElement('div');
            box.className = cls + ' thumb-fallback';
            box.style.setProperty('--ev', color || '#9ca3af');
            box.appendChild(avatarNode(props, color, avatarSize));
            return box;
        }
        function hasThumb(props) { return !!props.thumbnail_url || props.status === 'manual'; }
        function thumbNode(props, color, cls, avatarSize) {
            if (!props.thumbnail_url) return thumbFallback(props, color, cls, avatarSize);
            var img = document.createElement('img');
            img.className = cls;
            img.src = thumbUrl(props.thumbnail_url);
            img.alt = '';
            img.loading = 'lazy';
            img.addEventListener('error', function () {
                img.replaceWith(thumbFallback(props, color, cls, avatarSize));
            });
            return img;
        }

        // "New since your last visit": entries first seen after the previous visit
        // carry a NEW badge for this whole visit. Nothing is new on a first visit.
        var newSince = null;
        try {
            var storedVisit = localStorage.getItem('cc.lastVisitAt');
            if (storedVisit) newSince = new Date(storedVisit);
        } catch (e) {}
        function markVisited() {
            try { localStorage.setItem('cc.lastVisitAt', new Date().toISOString()); } catch (e) {}
        }
        function isNewEvent(ev) {
            var props = ev.extendedProps;
            if (!newSince || !props.created_at || props.status === 'completed') return false;
            return new Date(props.created_at) > newSince;
        }
        // Event ids on the board before an auto-refresh; cards not in it are flashed.
        var flashBaseline = null;

        function startOfDay(d) {
            return new Date(d.getFullYear(), d.getMonth(), d.getDate());
        }
        function addDays(d, n) {
            return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n);
        }
        function mondayOf(d) {
            var day = startOfDay(d);
            return addDays(day, -((day.getDay() + 6) % 7));  // getDay(): 0 = Sunday
        }
        function dateKey(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }
        function fmtTime(d) {
            return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        }
        function fmtShort(d) {
            return (d.getMonth() + 1) + '/' + d.getDate() + '(' + WEEKDAYS[d.getDay()] + ')';
        }
        var activeSubgroups = {};
        CHILD_GROUPS.forEach(function (g) { activeSubgroups[g.id] = !(urlState && urlState.sub) || urlState.sub.indexOf(g.id) !== -1; });
        var hasSubgroups = CHILD_GROUPS.length > 0;

        function isVisibleBySubgroup(channelId) {
            if (!hasSubgroups) return true;
            // All subgroups active = no filter: also show channels attached directly to this group.
            if (CHILD_GROUPS.every(function (g) { return !!activeSubgroups[g.id]; })) return true;
            for (var gid in activeSubgroups) {
                if (!activeSubgroups[gid]) continue;
                var chs = CHILD_CHANNEL_MAP[gid] || [];
                if (chs.indexOf(channelId) !== -1) return true;
            }
            return false;
        }

        function isVisible(ev) {
            var chId = ev.extendedProps.channel_id;
            return !hiddenChannels[chId] && isVisibleBySubgroup(chId);
        }

        function avatarNode(props, color, size) {
            if (props.channel_thumbnail_url) {
                var img = document.createElement('img');
                img.className = size;
                img.src = props.channel_thumbnail_url;
                img.alt = '';
                img.loading = 'lazy';
                return img;
            }
            var span = document.createElement('span');
            span.className = size === 'avatar' ? 'avatar-fallback' : 'fc-ev-dot';
            span.style.backgroundColor = color || '#9ca3af';
            if (size === 'avatar') {
                span.textContent = (props.channel_name || '?').charAt(0);
            }
            return span;
        }

        // YouTube is the default and goes unmarked; other platforms get a small badge.
        var PLATFORM_BADGES = {
            twitch: { label: 'Twitch', title: 'Twitch の配信' },
            tiktok: { label: 'TikTok', title: 'TikTok LIVE の配信（手動登録）' },
        };
        function platformBadge(platform) {
            var info = PLATFORM_BADGES[platform];
            if (!info) return null;
            var b = document.createElement('span');
            b.className = 'badge ' + platform;
            b.textContent = info.label;
            b.title = info.title;
            return b;
        }

        function buildCard(ev) {
            var props = ev.extendedProps;
            var start = new Date(ev.start);
            var a = document.createElement('a');
            var isPost = props.status === 'posted';  // clip / guest appearance on another channel
            a.className = 'card'
                + (props.status === 'completed' ? ' is-done' : '')
                + (props.status === 'upcoming' ? ' is-upcoming' : '')
                + (props.status === 'live' ? ' is-live' : '')
                + (props.status === 'manual' ? ' is-manual' : '')
                + (isPost ? ' is-post' : '');
            a.style.setProperty('--ev', ev.color || '#9ca3af');
            a.dataset.eventId = String(ev.id);
            if (ev.url) a.href = ev.url;
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            a.title = isPost
                ? (props.members || []).map(function (m) { return m.name; }).join(', ') + ' — ' + props.source_channel_name + '\n' + ev.title
                : props.channel_name + ' ' + fmtTime(start) + '\n' + ev.title;
            a.style.borderLeftColor = ev.color || '#9ca3af';

            var head = document.createElement('div');
            head.className = 'card-head';
            head.appendChild(avatarNode(props, ev.color, 'avatar'));

            var meta = document.createElement('div');
            meta.className = 'card-meta';
            var time = document.createElement('span');
            time.className = 'time';
            if (isPost) {
                time.textContent = props.type === 'clip' ? '切り抜き' : '出演';
            } else if (props.type === 'short' || props.type === 'upload') {
                time.textContent = props.type === 'short' ? 'Short' : '動画';
            } else if (props.status === 'manual') {
                time.textContent = props.is_all_day ? '手動' : '手動 ' + fmtTime(start);
            } else {
                time.textContent = fmtTime(start);
            }
            var ch = document.createElement('span');
            ch.className = 'ch';
            // The avatar already says which member; for posts the news is where the video is.
            ch.textContent = isPost ? props.source_channel_name : props.channel_name;
            meta.appendChild(time);
            meta.appendChild(ch);
            head.appendChild(meta);

            if (props.type === 'short' || props.type === 'upload') {
                var typeBadge = document.createElement('span');
                typeBadge.className = 'badge ' + props.type;
                typeBadge.textContent = props.type === 'short' ? 'Short' : '動画';
                head.appendChild(typeBadge);
            }
            var platBadge = platformBadge(props.platform);
            if (platBadge) { head.appendChild(platBadge); }
            if (isNewEvent(ev)) {
                var fresh = document.createElement('span');
                fresh.className = 'badge new';
                fresh.textContent = 'NEW';
                fresh.title = '前回の訪問以降に追加された予定';
                head.appendChild(fresh);
            }
            if (props.status === 'live') {
                var live = document.createElement('span');
                live.className = 'badge live';
                live.textContent = 'LIVE';
                head.appendChild(live);
            } else if (props.status === 'completed') {
                var done = document.createElement('span');
                done.className = 'badge done';
                done.textContent = '終了';
                head.appendChild(done);
            }
            if (props.is_members_only) {
                var members = document.createElement('span');
                members.className = 'badge members';
                members.textContent = '🔒 メン限';
                members.title = 'メンバー限定配信';
                head.appendChild(members);
            }

            var title = document.createElement('div');
            title.className = 'card-title';
            title.textContent = ev.title;

            a.appendChild(head);
            if (showThumbs && hasThumb(props)) {
                a.appendChild(thumbNode(props, ev.color, 'card-thumb', 'avatar'));
            }
            a.appendChild(title);

            // Game / category chips, plus a "＋" that opens the tag dialog (streams only).
            if (!isPost && props.status !== 'manual') {
                var tagsRow = document.createElement('div');
                tagsRow.className = 'card-tags';
                (props.tags || []).forEach(function (t) {
                    var chip = document.createElement('span');
                    chip.className = 'tag-chip ' + t.kind + (t.pending ? ' is-pending' : '');
                    chip.textContent = t.name;
                    // Admins can take a tag off; it stays off even if the title matches the dictionary.
                    if (IS_ADMIN && !t.pending) {
                        var rm = document.createElement('span');
                        rm.className = 'tag-chip-remove';
                        rm.setAttribute('role', 'button');
                        rm.setAttribute('aria-label', '「' + t.name + '」を外す');
                        rm.title = 'このタグを外す（管理者）';
                        rm.textContent = '×';
                        rm.addEventListener('click', function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            if (!confirm('「' + t.name + '」をこの配信から外しますか？')) return;
                            csrfFetch('/api/streams/' + ev.id + '/tags/' + t.id, {
                                method: 'DELETE',
                                headers: { Accept: 'application/json' },
                            }).then(function (res) {
                                if (res.ok) { loadBoard(); return; }
                                return res.json().catch(function () { return {}; }).then(function (d) { alert(errorText(res.status, d, '外せませんでした。')); });
                            }).catch(function () { alert('外せませんでした。'); });
                        });
                        chip.appendChild(rm);
                    }
                    tagsRow.appendChild(chip);
                });
                var addChip = document.createElement('span');
                addChip.className = 'tag-chip add';
                addChip.setAttribute('role', 'button');
                addChip.textContent = '＋';
                addChip.title = 'ゲーム・カテゴリのタグを付ける';
                addChip.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); openTagModal(ev); });
                tagsRow.appendChild(addChip);
                a.appendChild(tagsRow);
            }

            if (props.status === 'manual') {
                if (props.source_url) {
                    // A manual entry has no YouTube URL; the whole card links to its source,
                    // signalled by a small link icon next to the 手動 label.
                    a.href = props.source_url;
                    var srcIcon = document.createElement('span');
                    srcIcon.className = 'src-icon';
                    srcIcon.textContent = '🔗';
                    srcIcon.title = '情報元を開く';
                    srcIcon.setAttribute('aria-label', '情報元あり');
                    time.appendChild(srcIcon);
                } else if (!ev.url) {
                    a.removeAttribute('href');
                    a.style.cursor = 'default';
                }
            }

            if (props.status === 'manual' && IS_LOGGED_IN && props.manual_schedule_id) {
                var delBtn = document.createElement('button');
                delBtn.className = 'delete-btn';
                delBtn.textContent = '×';
                delBtn.title = '削除';
                delBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (!confirm('この予定を削除しますか？')) return;
                    csrfFetch('/api/manual-schedules/' + props.manual_schedule_id, {
                        method: 'DELETE',
                        headers: { Accept: 'application/json' },
                    }).then(function (res) {
                        if (res.ok) { loadBoard(); if (calendar) calendar.refetchEvents(); }
                        else { res.json().catch(function () { return {}; }).then(function (d) { alert(errorText(res.status, d, '削除に失敗しました。')); }); }
                    }).catch(function () { alert('削除に失敗しました。'); });
                });
                a.appendChild(delBtn);
            }

            return a;
        }

        // After creating a manual schedule: jump the board to its week if needed,
        // re-render, then flash the new card so it is easy to spot.
        function focusNewEvent(eventId, whenIso) {
            highlightEventId = String(eventId);
            var when = startOfDay(new Date(whenIso));
            var windowEnd = addDays(boardStart, BOARD_DAYS);
            if (when < boardStart || when >= windowEnd) {
                boardStart = mondayOf(when);
            }
            loadBoard();
            if (calendar) calendar.refetchEvents();
        }
        function focusNewSchedule(created) {
            focusNewEvent('ms_' + created.id, created.scheduled_at);
        }

        function flashHighlightedCard() {
            if (!highlightEventId) return;
            var el = boardEl.querySelector('[data-event-id="' + highlightEventId + '"]');
            if (!el) return;
            el.classList.add('is-new');
            el.scrollIntoView({ block: 'center', behavior: 'smooth' });
            setTimeout(function () { el.classList.remove('is-new'); }, 4000);
            highlightEventId = null;
        }

        // Channels of this page that the sub-group buttons let through, ticked in the filter or not.
        function channelsInScope() {
            return channelList.filter(function (c) { return isVisibleBySubgroup(c.id); });
        }
        var allHiddenNote = document.getElementById('all-hidden-note');
        function syncAllHiddenNote() {
            var scope = channelsInScope();
            allHiddenNote.hidden = !scope.length || scope.some(function (c) { return !hiddenChannels[c.id]; });
        }
        document.getElementById('all-hidden-show').addEventListener('click', function () { setChannelsShown(channelsInScope(), true); });

        // Runs after every filter change and load, in the month view too.
        function renderBoard() {
            syncAllHiddenNote();
            boardEl.textContent = '';
            var todayKey = dateKey(new Date());
            var byDay = {};
            boardEvents.filter(isVisible).forEach(function (ev) {
                var key = dateKey(new Date(ev.start));
                (byDay[key] = byDay[key] || []).push(ev);
            });

            for (var i = 0; i < BOARD_DAYS; i++) {
                var day = addDays(boardStart, i);
                var key = dateKey(day);
                var col = document.createElement('div');
                col.className = 'day-col' + (key === todayKey ? ' is-today' : '') + (key < todayKey ? ' is-past' : '');

                var head = document.createElement('div');
                head.className = 'day-head';
                var d = document.createElement('span');
                d.className = 'd';
                d.textContent = (day.getMonth() + 1) + '/' + day.getDate();
                var w = document.createElement('span');
                w.className = 'w' + (day.getDay() === 0 ? ' sun' : day.getDay() === 6 ? ' sat' : '');
                w.textContent = WEEKDAYS[day.getDay()];
                head.appendChild(d);
                head.appendChild(w);
                if (key === todayKey) {
                    var tag = document.createElement('span');
                    tag.className = 'today-tag';
                    tag.textContent = '今日';
                    head.appendChild(tag);
                }
                col.appendChild(head);

                var body = document.createElement('div');
                body.className = 'day-body';
                var list = (byDay[key] || []).slice().sort(function (a, b) {
                    // All-day manual entries first, then streams, then videos/shorts at the end.
                    var aAll = a.extendedProps.is_all_day ? 0 : 1;
                    var bAll = b.extendedProps.is_all_day ? 0 : 1;
                    if (aAll !== bAll) return aAll - bAll;
                    var aVideo = (a.extendedProps.type === 'short' || a.extendedProps.type === 'upload' || a.extendedProps.status === 'posted') ? 1 : 0;
                    var bVideo = (b.extendedProps.type === 'short' || b.extendedProps.type === 'upload' || b.extendedProps.status === 'posted') ? 1 : 0;
                    if (aVideo !== bVideo) return aVideo - bVideo;
                    return new Date(a.start) - new Date(b.start);
                });
                if (list.length === 0) {
                    var empty = document.createElement('div');
                    empty.className = 'empty';
                    empty.textContent = '予定なし';
                    body.appendChild(empty);
                } else {
                    list.forEach(function (ev) { body.appendChild(buildCard(ev)); });
                }
                if (IS_LOGGED_IN) {
                    var addBtn = document.createElement('button');
                    addBtn.type = 'button';
                    addBtn.className = 'add-btn';
                    addBtn.textContent = '+';
                    addBtn.title = '予定を追加';
                    addBtn.dataset.date = key;
                    addBtn.addEventListener('click', function () { openModal(this.dataset.date); });
                    body.appendChild(addBtn);
                }
                col.appendChild(body);
                boardEl.appendChild(col);
            }

            rangeEl.textContent = fmtShort(boardStart) + ' 〜 ' + fmtShort(addDays(boardStart, BOARD_DAYS - 1));
            if (flashBaseline) {
                boardEl.querySelectorAll('.card').forEach(function (el) {
                    if (flashBaseline[el.dataset.eventId]) return;
                    el.classList.add('is-new');
                    setTimeout(function () { el.classList.remove('is-new'); }, 4000);
                });
                flashBaseline = null;
            }
            flashHighlightedCard();
        }

        // A list from the site's own API. A failed answer is an error, not "no events":
        // retried twice, then the caller shows a notice instead of an empty calendar.
        function fetchJson(url, attempt) {
            attempt = attempt || 0;
            var retry = function () {
                return new Promise(function (res) { setTimeout(res, 1000 * (attempt + 1)); })
                    .then(function () { return fetchJson(url, attempt + 1); });
            };
            return fetch(url, { headers: { Accept: 'application/json' } }).then(function (r) {
                if (r.ok) return r.json();
                if (attempt < 2 && (r.status === 429 || r.status >= 500)) return retry();
                throw new Error(url + ' ' + r.status);
            }, function (e) {
                // Network hiccup (offline for a moment, connection reset): same retry.
                if (attempt < 2) return retry();
                throw e;
            });
        }
        function fetchList(path, params) { return fetchJson(apiUrl(path, params)); }
        // What to tell the person when a request was refused. Expired page / login and the
        // rate limit get their own wording; 5xx bodies are Laravel's generic "Server Error".
        function errorText(status, data, fallback) {
            if (status === 419) return 'ページを開いてから時間がたったため送信できませんでした。再読み込みしてからやり直してください。';
            if (status === 401) return 'ログインが切れています。再読み込みしてログインし直してください。';
            if (status === 429) return '操作が続いたため受け付けられませんでした。少し待ってからやり直してください。';
            if (status >= 500) return fallback;
            data = data || {};
            var first = data.errors ? Object.keys(data.errors).map(function (k) { return data.errors[k][0]; })[0] : null;
            return first || data.message || fallback;
        }
        function showLoadError(what) {
            showToast((what || '配信') + 'を読み込めませんでした。時間をおいて再読み込みしてください。');
        }

        // FullCalendar turns url: null into href="null", which a middle-click, Ctrl+click,
        // 「新しいタブで開く」 or a long press follows to a 404. A manual entry links to its
        // source (as its board card does); one with neither has no link at all.
        function withLink(ev) {
            var u = ev.url || (ev.extendedProps && ev.extendedProps.source_url) || '';
            if (u) ev.url = u; else delete ev.url;
            return ev;
        }

        function loadBoard(opts) {
            var end = addDays(boardStart, BOARD_DAYS);
            var params = { start: boardStart.toISOString(), end: end.toISOString() };
            Promise.all([
                fetchList('/api/streams', params),
                fetchList('/api/manual-schedules', params),
                fetchList('/api/video-posts', params),
            ]).then(function (results) {
                boardEvents = results[0].concat(results[1], results[2]);
                lastLoadedAt = Date.now();
                markVisited();
                renderBoard();
                loadTrends(opts);
            }).catch(function () { boardEvents = []; renderBoard(); showLoadError(); });
        }

        // Keep the page current without reloads: the server re-checks streams every
        // 10 minutes (live / ended / new frames), so poll a little more often than
        // that. Skip hidden tabs and open modals; catch up as soon as the tab is back.
        var AUTO_REFRESH_MS = 5 * 60 * 1000;
        var lastLoadedAt = 0;
        function refreshIfDue(force) {
            if (document.hidden) return;
            if (modalOverlay && !modalOverlay.hidden) return;
            var videoModalEl = document.getElementById('video-modal');
            if (videoModalEl && !videoModalEl.hidden) return;
            var tagModalEl = document.getElementById('tag-modal');
            if (tagModalEl && !tagModalEl.hidden) return;
            var searchModalEl = document.getElementById('search-modal');
            if (searchModalEl && !searchModalEl.hidden) return;
            if (!force && Date.now() - lastLoadedAt < AUTO_REFRESH_MS) return;
            flashBaseline = {};
            boardEvents.forEach(function (ev) { flashBaseline[String(ev.id)] = true; });
            loadBoard();
            if (calendar && !monthView.hidden) calendar.refetchEvents();
        }
        setInterval(function () { refreshIfDue(false); }, 60 * 1000);
        document.addEventListener('visibilitychange', function () { refreshIfDue(false); });

        document.getElementById('board-prev').addEventListener('click', function () {
            boardStart = addDays(boardStart, -BOARD_DAYS);
            loadBoard();
        });
        document.getElementById('board-next').addEventListener('click', function () {
            boardStart = addDays(boardStart, BOARD_DAYS);
            loadBoard();
        });
        document.getElementById('board-prev-day').addEventListener('click', function () {
            boardStart = addDays(boardStart, -1);
            loadBoard();
        });
        document.getElementById('board-next-day').addEventListener('click', function () {
            boardStart = addDays(boardStart, 1);
            loadBoard();
        });
        document.getElementById('board-today').addEventListener('click', function () {
            boardStart = startOfDay(new Date());
            loadBoard();
        });

        // One month-grid entry. Shared by the calendar and the off-screen copy the share image is
        // made from (thumbnails always on there, and no per-visitor NEW badge).
        function monthEventContent(arg, withThumbs) {
            var props = arg.event.extendedProps;
            var wrap = document.createElement('div');
            wrap.className = 'fc-ev'
                + (props.status === 'completed' ? ' is-done' : '')
                + (props.status === 'manual' ? ' is-manual' : '');
            wrap.appendChild(avatarNode(props, arg.event.backgroundColor || arg.event.borderColor, 'fc-ev-img'));
            var t = document.createElement('span');
            t.className = 'fc-ev-time';
            t.textContent = props.status === 'posted' ? (props.type === 'clip' ? '切り抜き' : '出演')
                : props.type === 'short' ? 'Short'
                : props.type === 'upload' ? '動画'
                : props.status === 'live' ? 'LIVE'
                : (props.status === 'manual' ? (props.is_all_day ? '手動' : '手動 ' + fmtTime(arg.event.start)) : fmtTime(arg.event.start));
            if (props.status === 'live') { t.style.color = '#dc2626'; }
            var ti = document.createElement('span');
            ti.className = 'fc-ev-title';
            ti.textContent = (props.is_members_only ? '🔒 ' : '') + arg.event.title;
            wrap.appendChild(t);
            wrap.appendChild(ti);
            var platB = platformBadge(props.platform);
            if (platB) { wrap.appendChild(platB); }
            if (isNewEvent(arg.event)) {
                var nb = document.createElement('span');
                nb.className = 'badge new';
                nb.textContent = 'NEW';
                wrap.appendChild(nb);
            }
            if (withThumbs && hasThumb(props)) {
                var th = thumbNode(props, arg.event.backgroundColor || arg.event.borderColor, 'fc-ev-thumb', 'fc-ev-img');
                var thRow = document.createElement('div');
                thRow.className = 'fc-ev-thumb-row';
                thRow.appendChild(th);
                wrap.classList.add('has-thumb');
                wrap.appendChild(thRow);
            }
            return { domNodes: [wrap] };
        }

        function ensureCalendar() {
            if (calendar) { return; }
            calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                initialDate: (urlState && urlState.date) || new Date(),
                locale: 'ja',
                // Ended streams and videos carry their real end, so anything that truly
                // runs past midnight shows on both days. Events whose end is unknown
                // (reservations, live streams) must not be padded to an hour, or a
                // 23:45 start would spill onto the next day.
                defaultTimedEventDuration: '00:00:01',
                // Every entry as a block with the channel colour behind it — otherwise
                // only events with an end past midnight get a background and the rest
                // show as dots, which reads as two different kinds of thing.
                eventDisplay: 'block',
                headerToolbar: { left: 'prev,next today', center: 'title', right: '' },
                // Month navigation drives the summary panel while the month view is up.
                // Waits until the clicking stops, so flipping through months fetches
                // only the month that is landed on and the calendar's own requests go first.
                datesSet: function () { scheduleTrends(); },
                dayMaxEvents: false,
                displayEventTime: false,
                events: function (info, successCallback, failureCallback) {
                    var p = { start: info.startStr, end: info.endStr };
                    Promise.all([
                        fetchList('/api/streams', p),
                        fetchList('/api/manual-schedules', p),
                        fetchList('/api/video-posts', p),
                    ]).then(function (results) {
                        successCallback(results[0].concat(results[1], results[2]).filter(isVisible).map(withLink));
                    }).catch(function (e) { showLoadError(); failureCallback(e); });
                },
                eventDidMount: function (info) {
                    // Hand the channel colour to CSS as a variable; the tint follows the theme.
                    info.el.style.setProperty('--ev', info.event.backgroundColor || info.event.borderColor || '#9ca3af');
                    info.el.classList.add('cc-tint');
                    if (highlightEventId && String(info.event.id) === highlightEventId) {
                        info.el.classList.add('is-new');
                        setTimeout(function () { info.el.classList.remove('is-new'); }, 4000);
                    }
                },
                eventContent: function (arg) { return monthEventContent(arg, showThumbs); },
                eventClick: function (info) {
                    info.jsEvent.preventDefault();
                    if (info.event.url) {
                        window.open(info.event.url, '_blank', 'noopener,noreferrer');
                    }
                },
                eventMouseEnter: function (info) {
                    var props = info.event.extendedProps;
                    tooltipEl.textContent = '';
                    var name = document.createElement('div');
                    name.className = 'channel-name';
                    name.textContent = props.channel_name + (PLATFORM_BADGES[props.platform] ? '（' + PLATFORM_BADGES[props.platform].label + '）' : '');
                    var title = document.createElement('div');
                    title.className = 'stream-title';
                    title.textContent = info.event.title;
                    var time = document.createElement('div');
                    time.className = 'stream-time';
                    time.textContent = new Date(info.event.start).toLocaleString('ja-JP') + (props.status === 'live' ? '  LIVE' : props.status === 'completed' ? '  終了' : '');
                    tooltipEl.appendChild(name);
                    tooltipEl.appendChild(title);
                    tooltipEl.appendChild(time);
                    tooltipEl.hidden = false;
                    var rect = info.el.getBoundingClientRect();
                    tooltipEl.style.top = (rect.bottom + window.scrollY + 8) + 'px';
                    tooltipEl.style.left = (rect.left + window.scrollX) + 'px';
                },
                eventMouseLeave: function () { tooltipEl.hidden = true; },
                height: 'auto',
            });
            calendar.render();
        }

        // Month share image (#83): what the share dialog (resources/js/share-image) needs from this page.
        var shareImageBtn = document.getElementById('share-image-btn');
        shareImageBtn.addEventListener('click', function () { if (window.ccShareImage) window.ccShareImage.open(); });
        window.ccShare = {
            // Everything loaded for the month grid; the dialog keeps only the month itself.
            monthEvents: function () {
                return { events: calendar.getEvents(), start: calendar.view.currentStart, end: calendar.view.currentEnd };
            },
            // The heading: the group, or the one channel left by the filter (empty on the top page).
            title: function () {
                var shown = channelList.filter(function (c) { return !hiddenChannels[c.id] && isVisibleBySubgroup(c.id); });
                if (shown.length === 1 && channelList.length > 1) return shown[0].name;
                return GROUP_NAME || '';
            },
            stateUrl: function () { return stateUrl(); },
            // Gives the picture its own URL whose card on X is that picture; null when that is not possible.
            uploadCard: !IS_LOGGED_IN ? null : function (jpeg, title, url) {
                var body = new FormData();
                body.append('image', jpeg, 'share.jpg');
                body.append('title', title.slice(0, 200));
                body.append('url', url);
                return csrfFetch('/api/share-images', { method: 'POST', headers: { Accept: 'application/json' }, body: body })
                    .then(function (res) { return res.ok ? res.json() : null; })
                    .then(function (d) { return d && d.url; });
            },
            // Any other period (the genre mosaic and ranking): same APIs and channel filters as the month grid.
            fetchEvents: function (start, end) {
                var p = { start: start.toISOString(), end: end.toISOString() };
                return Promise.all([
                    fetchList('/api/streams', p),
                    fetchList('/api/video-posts', p),
                ]).then(function (results) {
                    return results[0].concat(results[1]).filter(isVisible).map(function (e) {
                        return { id: e.id, title: e.title, start: e.start, end: e.end, backgroundColor: e.color, extendedProps: e.extendedProps || {} };
                    });
                });
            },
        };

        function setView(view) {
            var isBoard = view !== 'month';
            boardView.hidden = !isBoard;
            monthView.hidden = isBoard;
            // Built from the month grid, so it is greyed out on the week board rather than hidden.
            shareImageBtn.disabled = isBoard;
            document.getElementById('share-image-hint').hidden = !isBoard;
            toggleButtons.forEach(function (b) { b.classList.toggle('is-active', b.dataset.view === (isBoard ? 'board' : 'month')); });
            if (!isBoard) {
                ensureCalendar();
                calendar.updateSize();
            }
            if (persistState) { try { localStorage.setItem('cc.view', isBoard ? 'board' : 'month'); } catch (e) {} }
            loadTrends();  // week of the board, or month of the calendar
        }
        toggleButtons.forEach(function (b) {
            b.addEventListener('click', function () { setView(b.dataset.view); syncPrefsToServer(); });
        });

        // Toggle buttons are rendered server-side; wire them up here.
        var subgroupContainer = document.getElementById('subgroup-toggles');
        if (subgroupContainer) {
            function refreshSubgroupUI() {
                renderBoard();
                loadTrends();
                if (calendar) { calendar.refetchEvents(); }
            }
            var subgroupButtons = Array.from(subgroupContainer.querySelectorAll('button[data-group-id]'));
            var subgroupHint = document.getElementById('subgroup-hint');
            function syncSubgroupButtons() {
                subgroupButtons.forEach(function (b) {
                    b.classList.toggle('is-active', !!activeSubgroups[Number(b.dataset.groupId)]);
                });
                if (subgroupHint) {
                    subgroupHint.textContent = allSubgroupsActive()
                        ? 'クリックすると、そのグループだけに絞り込みます'
                        : 'クリックで追加・解除。すべて外すと全表示に戻ります';
                }
            }
            function allSubgroupsActive() {
                return CHILD_GROUPS.every(function (g) { return !!activeSubgroups[g.id]; });
            }
            function noSubgroupActive() {
                return CHILD_GROUPS.every(function (g) { return !activeSubgroups[g.id]; });
            }
            subgroupButtons.forEach(function (btn) {
                var id = Number(btn.dataset.groupId);
                btn.addEventListener('click', function () {
                    if (allSubgroupsActive()) {
                        // "Everything shown" is the neutral state: the first click narrows to just this group.
                        CHILD_GROUPS.forEach(function (g) { activeSubgroups[g.id] = false; });
                        activeSubgroups[id] = true;
                    } else {
                        activeSubgroups[id] = !activeSubgroups[id];
                        // Deselecting the last group would show nothing; fall back to everything.
                        if (noSubgroupActive()) {
                            CHILD_GROUPS.forEach(function (g) { activeSubgroups[g.id] = true; });
                        }
                    }
                    syncSubgroupButtons();
                    refreshSubgroupUI();
                });
            });
            syncSubgroupButtons();
        }

        function saveHiddenChannels() {
            if (!persistState) return;
            try { localStorage.setItem('cc.hiddenChannels', JSON.stringify(Object.keys(hiddenChannels))); } catch (e) {}
        }
        function loadHiddenChannels() {
            try {
                var saved = localStorage.getItem('cc.hiddenChannels');
                if (saved) { JSON.parse(saved).forEach(function (id) { hiddenChannels[Number(id)] = true; }); }
            } catch (e) {}
        }
        loadHiddenChannels();
        function setChannelsShown(channels, shown) {
            channels.forEach(function (c) {
                if (shown) { delete hiddenChannels[c.id]; } else { hiddenChannels[c.id] = true; }
            });
            filterEl.querySelectorAll('label[data-channel-id]').forEach(function (label) {
                label.querySelector('input[type=checkbox]').checked = !hiddenChannels[label.dataset.channelId];
            });
            saveHiddenChannels();
            syncPrefsToServer();
            renderBoard();
            loadTrends();
            if (calendar) { calendar.refetchEvents(); }
        }

        fetchList('/api/channels', {})
            .then(function (channels) {
                // A shared link's ?ch= shows just those channels; ids not in this group are ignored.
                if (urlState && urlState.ch) {
                    var wanted = {};
                    urlState.ch.forEach(function (id) { wanted[id] = true; });
                    if (channels.some(function (c) { return wanted[c.id]; })) {
                        hiddenChannels = {};
                        channels.forEach(function (c) { if (!wanted[c.id]) { hiddenChannels[c.id] = true; } });
                    } else {
                        // Nothing usable in ?ch=; if that was all the link carried, it is a normal visit.
                        delete urlState.ch;
                        if (!Object.keys(urlState).length) {
                            urlState = null;
                            persistState = true;
                            sharedNote.remove();
                        }
                    }
                }
                // One click to show or hide every channel, then fine-tune below.
                var bulk = document.createElement('div');
                bulk.className = 'filter-bulk';
                [['all', 'すべて表示'], ['none', 'すべて非表示']].forEach(function (pair) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = pair[1];
                    b.addEventListener('click', function () {
                        setChannelsShown(channels, pair[0] === 'all');
                    });
                    bulk.appendChild(b);
                });
                filterEl.appendChild(bulk);

                channels.forEach(function (ch) {
                    var label = document.createElement('label');
                    label.dataset.channelId = ch.id;
                    var checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.checked = !hiddenChannels[ch.id];
                    checkbox.addEventListener('change', function () {
                        if (this.checked) { delete hiddenChannels[ch.id]; } else { hiddenChannels[ch.id] = true; }
                        saveHiddenChannels();
                        syncPrefsToServer();
                        renderBoard();
                        loadTrends();
                        if (calendar) { calendar.refetchEvents(); }
                    });
                    label.appendChild(checkbox);
                    if (ch.thumbnail_url) {
                        var img = document.createElement('img');
                        img.src = ch.thumbnail_url;
                        img.alt = '';
                        label.appendChild(img);
                    } else {
                        var dot = document.createElement('span');
                        dot.style.cssText = 'display:inline-block;width:.75rem;height:.75rem;border-radius:50%;background:' + ch.color;
                        label.appendChild(dot);
                    }
                    label.appendChild(document.createTextNode(ch.name));
                    if (IS_LOGGED_IN && ch.x_handle) {
                        var xLink = document.createElement('a');
                        xLink.className = 'x-link';
                        xLink.href = xSearchUrl(ch.x_handle, ch.x_search_keywords);
                        xLink.target = '_blank';
                        xLink.rel = 'noopener noreferrer';
                        xLink.title = 'X で ' + ch.name + ' の告知を探す';
                        xLink.textContent = '𝕏';
                        xLink.addEventListener('click', function (e) { e.stopPropagation(); });
                        label.appendChild(xLink);
                    }
                    filterEl.appendChild(label);
                });
                channelList = channels;
                renderGroupXSearch();
                initFromPrefs();
            }).catch(function () { showLoadError('チャンネル一覧'); initFromPrefs(); });

        // One X search covering every channel of this page that has an X account.
        function renderGroupXSearch() {
            var box = document.getElementById('x-group-search');
            if (!box) return;
            var withX = channelList.filter(function (c) { return c.x_handle; });
            if (!withX.length) { box.hidden = true; return; }
            var keywords = X_SEARCH_KEYWORDS.slice();
            withX.forEach(function (c) { (c.x_search_keywords || []).forEach(function (k) { if (keywords.indexOf(k) === -1) keywords.push(k); }); });
            // Remember the ones switched off, so keywords added later start switched on.
            var off = {};
            try { (JSON.parse(localStorage.getItem('cc.xKeywordsOff') || '[]') || []).forEach(function (k) { off[k] = true; }); } catch (e) {}
            var handles = withX.map(function (c) { return c.x_handle; });

            box.textContent = '';
            var links = document.createElement('span');
            links.className = 'x-group-links';
            var picks = document.createElement('span');
            picks.className = 'x-keyword-picks';
            picks.setAttribute('role', 'group');
            picks.setAttribute('aria-label', '検索するキーワード');
            box.appendChild(links);
            box.appendChild(picks);

            function renderLinks() {
                var chosen = keywords.filter(function (k) { return !off[k]; });
                var urls = xGroupSearchUrls(handles, chosen);
                links.textContent = '';
                urls.forEach(function (u, i) {
                    var a = document.createElement('a');
                    a.href = u;
                    a.target = '_blank';
                    a.rel = 'noopener noreferrer';
                    a.textContent = urls.length > 1
                        ? '𝕏 グループの告知を探す (' + (i + 1) + '/' + urls.length + ')'
                        : '𝕏 グループの告知を探す（' + withX.length + 'アカウント）';
                    a.title = chosen.length
                        ? '登録済みの X アカウントすべてを対象に「' + chosen.join('・') + '」のどれかを含む投稿を探します'
                        : '登録済みの X アカウントすべての投稿を新しい順に表示します（キーワードなし）';
                    links.appendChild(a);
                });
            }
            keywords.forEach(function (k) {
                var label = document.createElement('label');
                var cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.checked = !off[k];
                cb.addEventListener('change', function () {
                    if (cb.checked) { delete off[k]; } else { off[k] = true; }
                    try { localStorage.setItem('cc.xKeywordsOff', JSON.stringify(Object.keys(off))); } catch (e) {}
                    renderLinks();
                });
                label.appendChild(cb);
                label.appendChild(document.createTextNode(k));
                picks.appendChild(label);
            });
            renderLinks();
            box.hidden = false;
        }

        var modalOverlay = document.getElementById('schedule-modal');
        var modalDate = '';
        var PREVIEW_IDLE = modalOverlay ? document.getElementById('modal-preview-status').textContent : '';

        // "Find announcements on X" link follows the channel chosen in the modal.
        function updateModalXSearch() {
            var link = document.getElementById('modal-x-search');
            var select = document.getElementById('modal-channel');
            if (!link || !select) return;
            var ch = channelList.find(function (c) { return String(c.id) === String(select.value); });
            if (ch && ch.x_handle) {
                link.href = xSearchUrl(ch.x_handle, ch.x_search_keywords);
                link.style.visibility = '';
            } else {
                link.style.visibility = 'hidden';
            }
        }
        if (modalOverlay) {
            document.getElementById('modal-channel').addEventListener('change', updateModalXSearch);
            document.getElementById('modal-all-day').addEventListener('change', function () {
                document.getElementById('modal-time').disabled = this.checked;
            });
            // TikTok LIVE can't be fetched, so its entry is never replaced by a real stream.
            document.getElementById('modal-platform').addEventListener('change', function () {
                var platform = this.value;
                document.querySelectorAll('#modal-all-day-hint > [data-platform]').forEach(function (el) {
                    el.classList.toggle('is-off', el.dataset.platform !== platform);
                });
            });

            // Paste a post URL → pick the channel whose X account posted it, then pull
            // the post itself so its text can be copied into the title.
            var TWEET_URL = /^https?:\/\/(?:www\.|mobile\.)?(?:x\.com|twitter\.com)\/([A-Za-z0-9_]{1,15})\/status\/\d+/i;
            var previewStatus = document.getElementById('modal-preview-status');
            function selectChannelByXHandle(handle) {
                if (!handle) return null;
                var ch = channelList.find(function (c) { return c.x_handle && c.x_handle.toLowerCase() === handle.toLowerCase(); });
                if (!ch) return null;
                var select = document.getElementById('modal-channel');
                if (select.querySelector('option[value="' + ch.id + '"]')) {
                    select.value = String(ch.id);
                    updateModalXSearch();
                }
                return ch;
            }
            function hideTweetPreview() {
                document.getElementById('modal-tweet-text').textContent = '';
                document.getElementById('modal-tweet-author').textContent = '';
                document.getElementById('modal-tweet-photos').replaceChildren();
            }
            // Schedules are often announced as a picture: thumbnails that open full size.
            function showTweetPhotos(photos) {
                var box = document.getElementById('modal-tweet-photos');
                box.replaceChildren.apply(
                    box,
                    photos.map(function (photo, i) {
                        var link = document.createElement('a');
                        link.href = photo.url;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        var img = document.createElement('img');
                        img.referrerPolicy = 'no-referrer';
                        img.alt = '投稿の画像 ' + (i + 1) + '（クリックで拡大）';
                        img.src = photo.thumb;
                        link.appendChild(img);
                        return link;
                    })
                );
            }
            function postedAtLabel(iso) {
                return iso ? '・' + new Date(iso).toLocaleString('ja-JP', { timeZone: 'Asia/Tokyo', month: 'numeric', day: 'numeric', hour: '2-digit', minute: '2-digit' }) + ' 投稿' : '';
            }
            document.getElementById('modal-source-url').addEventListener('change', function () {
                var url = this.value.trim();
                var match = url.match(TWEET_URL);
                if (!match) { previewStatus.textContent = PREVIEW_IDLE; hideTweetPreview(); return; }
                var matched = selectChannelByXHandle(match[1]);
                previewStatus.textContent = '投稿を読み込み中…';
                hideTweetPreview();
                fetch('/api/tweet-preview?url=' + encodeURIComponent(url), { headers: { Accept: 'application/json' } })
                    .then(function (res) { return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; }); })
                    .then(function (r) {
                        if (!r.ok) { previewStatus.textContent = errorText(r.status, r.data, '投稿を取得できませんでした。'); hideTweetPreview(); return; }
                        matched = selectChannelByXHandle(r.data.author_handle) || matched;
                        previewStatus.textContent = matched
                            ? 'チャンネルを「' + matched.name + '」に設定しました。'
                            : '投稿者 @' + (r.data.author_handle || match[1]) + ' に一致するチャンネルがないため、チャンネルは手動で選んでください。';
                        // Show the whole post; the first line is usually a greeting, so leave
                        // picking the title to the person registering.
                        document.getElementById('modal-tweet-author').textContent = (r.data.author_name || '') + (r.data.author_handle ? ' @' + r.data.author_handle : '') + postedAtLabel(r.data.posted_at);
                        document.getElementById('modal-tweet-text').textContent = r.data.text || '';
                        showTweetPhotos(r.data.photos || []);
                    })
                    .catch(function () { previewStatus.textContent = '投稿を取得できませんでした。'; hideTweetPreview(); });
            });
        }
        function openModal(dateStr) {
            if (!modalOverlay) return;
            ensureSession(true);
            modalDate = dateStr;
            var parts = dateStr.split('-');
            document.getElementById('modal-date-label').textContent = parts[1] + '/' + parts[2];
            document.getElementById('modal-error').hidden = true;
            document.getElementById('modal-title').value = '';
            document.getElementById('modal-source-url').value = '';
            var platformSelect = document.getElementById('modal-platform');
            platformSelect.value = '';
            platformSelect.dispatchEvent(new Event('change'));
            document.getElementById('modal-preview-status').textContent = PREVIEW_IDLE;
            document.getElementById('modal-tweet-author').textContent = '';
            document.getElementById('modal-tweet-text').textContent = '';

            var modalChannel = document.getElementById('modal-channel');
            if (modalChannel.options.length === 0) {
                channelList.forEach(function (ch) {
                    var o = document.createElement('option');
                    o.value = ch.id;
                    o.textContent = ch.name;
                    modalChannel.appendChild(o);
                });
            }
            try {
                var saved = localStorage.getItem('cc.lastChannel');
                if (saved && modalChannel.querySelector('option[value="' + saved + '"]')) {
                    modalChannel.value = saved;
                }
            } catch (e) {}

            updateModalXSearch();
            modalOverlay.hidden = false;
            document.getElementById('modal-title').focus();
        }
        function closeModal() {
            if (modalOverlay) modalOverlay.hidden = true;
        }
        if (modalOverlay) {
            // Close on a genuine backdrop click only: a text-selection drag that starts
            // inside the dialog and ends on the backdrop also fires "click" on the
            // backdrop, so require the press to have started there as well.
            var pressedOnBackdrop = false;
            modalOverlay.addEventListener('mousedown', function (e) {
                pressedOnBackdrop = (e.target === modalOverlay);
            });
            modalOverlay.addEventListener('click', function (e) {
                if (e.target === modalOverlay && pressedOnBackdrop) closeModal();
                pressedOnBackdrop = false;
            });
            document.getElementById('modal-cancel').addEventListener('click', closeModal);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modalOverlay.hidden) closeModal();
            });
            var modalSubmitBtn = document.getElementById('modal-submit');
            modalSubmitBtn.addEventListener('click', function () {
                var errEl = document.getElementById('modal-error');
                errEl.hidden = true;
                var channelId = document.getElementById('modal-channel').value;
                var title = document.getElementById('modal-title').value.trim();
                var allDay = document.getElementById('modal-all-day').checked;
                var time = allDay ? '00:00' : document.getElementById('modal-time').value;
                var sourceUrl = document.getElementById('modal-source-url').value.trim();
                var platform = document.getElementById('modal-platform').value;
                if (!channelId || !title || !time) {
                    errEl.textContent = 'すべての項目を入力してください。';
                    errEl.hidden = false;
                    return;
                }
                modalSubmitBtn.disabled = true;
                try { localStorage.setItem('cc.lastChannel', channelId); } catch (e) {}
                // "YYYY-MM-DDTHH:MM" without an offset is parsed as browser-local time;
                // send the absolute instant so the server does not read it as UTC.
                var datetime = new Date(modalDate + 'T' + time).toISOString();
                csrfFetch('/api/manual-schedules', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ channel_id: Number(channelId), title: title, source_url: sourceUrl || null, scheduled_at: datetime, is_all_day: allDay, platform: platform || null }),
                }).then(function (res) {
                    if (res.ok) {
                        closeModal();
                        return res.json().then(focusNewSchedule);
                    } else {
                        return res.json().catch(function () { return {}; }).then(function (data) {
                            errEl.textContent = errorText(res.status, data, 'エラーが発生しました。');
                            errEl.hidden = false;
                        });
                    }
                }).catch(function () {
                    errEl.textContent = 'エラーが発生しました。';
                    errEl.hidden = false;
                }).finally(function () { modalSubmitBtn.disabled = false; });
            });
        }

        // "まとめて登録": the person pastes a schedule announcement, Claude reads it into
        // rows on their own API key (/api/manual-schedules/extract), they check and fix
        // the rows, and each checked row is registered as an ordinary manual entry.
        var keyModal = document.getElementById('key-modal');
        var importModal = document.getElementById('import-modal');
        if (keyModal && importModal) {
            var keyHint = ANTHROPIC_KEY_HINT;
            var afterKeySaved = null;   // reopen the import dialog once a key is registered

            function bindModalClose(overlay, close) {
                // Same rule as the other dialogs: only a press that starts on the backdrop closes it.
                var pressed = false;
                overlay.addEventListener('mousedown', function (e) { pressed = (e.target === overlay); });
                overlay.addEventListener('click', function (e) {
                    if (e.target === overlay && pressed) close();
                    pressed = false;
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && !overlay.hidden) close();
                });
            }
            function setError(el, text) { el.textContent = text || ''; el.hidden = !text; }
            function sendJson(url, method, body) {
                return csrfFetch(url, {
                    method: method,
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: body === undefined ? undefined : JSON.stringify(body),
                }).then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; });
                });
            }

            // --- The key
            var keyInput = document.getElementById('key-input');
            var keyError = document.getElementById('key-error');
            var keySave = document.getElementById('key-save');
            var keyDelete = document.getElementById('key-delete');
            function renderKeyStatus() {
                document.getElementById('key-status').textContent = keyHint ? '登録済み：' + keyHint : '未登録';
                keyDelete.hidden = !keyHint;
            }
            function openKeyModal(then) {
                ensureSession(true);
                afterKeySaved = then || null;
                keyInput.value = '';
                setError(keyError, '');
                renderKeyStatus();
                keyModal.hidden = false;
                keyInput.focus();
            }
            function closeKeyModal() {
                keyModal.hidden = true;
                keyInput.value = '';
                afterKeySaved = null;
            }
            bindModalClose(keyModal, closeKeyModal);
            document.getElementById('key-cancel').addEventListener('click', closeKeyModal);
            document.getElementById('anthropic-key-btn').addEventListener('click', function () { openKeyModal(); });
            keySave.addEventListener('click', function () {
                var key = keyInput.value.trim();
                if (!key) { setError(keyError, 'キーを入力してください。'); return; }
                keySave.disabled = true;
                keySave.textContent = '確認中…';
                setError(keyError, '');
                sendJson('/api/anthropic-key', 'PUT', { key: key }).then(function (r) {
                    if (!r.ok) { setError(keyError, errorText(r.status, r.data, '保存できませんでした。')); return; }
                    keyHint = r.data.hint;
                    var then = afterKeySaved;
                    closeKeyModal();
                    showToast('Claude API キーを保存しました。');
                    if (then) then();
                }).catch(function () {
                    setError(keyError, '保存できませんでした。');
                }).finally(function () {
                    keySave.disabled = false;
                    keySave.textContent = '保存';
                });
            });
            keyDelete.addEventListener('click', function () {
                if (!confirm('登録した Claude API キーを削除しますか？')) return;
                sendJson('/api/anthropic-key', 'DELETE').then(function (r) {
                    if (!r.ok) { setError(keyError, errorText(r.status, r.data, '削除できませんでした。')); return; }
                    keyHint = null;
                    renderKeyStatus();
                    showToast('Claude API キーを削除しました。');
                }).catch(function () { setError(keyError, '削除できませんでした。'); });
            });

            // --- Reading and registering
            var importText = document.getElementById('import-text');
            var importError = document.getElementById('import-error');
            var importRead = document.getElementById('import-read');
            var importRowsEl = document.getElementById('import-rows');
            var importReviewError = document.getElementById('import-review-error');
            var importSubmit = document.getElementById('import-submit');
            var importRows = [];

            function showImportStep(review) {
                document.getElementById('import-step-text').hidden = review;
                document.getElementById('import-step-review').hidden = !review;
            }
            function openImportModal() {
                if (!keyHint) { openKeyModal(openImportModal); return; }
                ensureSession(true);
                setError(importError, '');
                showImportStep(false);
                importModal.hidden = false;
                importText.focus();
            }
            // The pasted text is kept on close, so a stray click does not lose it.
            function closeImportModal() { importModal.hidden = true; }
            bindModalClose(importModal, closeImportModal);
            document.getElementById('import-btn').addEventListener('click', openImportModal);
            document.getElementById('import-cancel').addEventListener('click', closeImportModal);
            document.getElementById('import-back').addEventListener('click', function () {
                showImportStep(false);
                importText.focus();
            });

            // A timed entry must start in the future; an all-day one only needs its day not to be over.
            function importIsPast(date, time) {
                var at = new Date(date + 'T' + (time || '00:00'));
                if (isNaN(at)) return false;
                return (time ? at : addDays(at, 1)) <= new Date();
            }
            function importField(tag, attrs) {
                var el = document.createElement(tag);
                Object.keys(attrs).forEach(function (k) { el[k] = attrs[k]; });
                return el;
            }
            function renderImportRows(rows) {
                importRowsEl.textContent = '';
                importRows = rows.map(function (row) {
                    var el = importField('div', { className: 'import-row' });
                    var check = importField('input', { type: 'checkbox', title: '登録する' });
                    var date = importField('input', { type: 'date', value: row.date, required: true });
                    var time = importField('input', { type: 'time', value: row.time || '', title: '空欄なら時間未定' });
                    var channel = importField('select', { className: 'import-channel' });
                    channel.appendChild(importField('option', { value: '', textContent: 'チャンネルを選択' + (row.channel_text ? '（' + row.channel_text + '）' : '') }));
                    channelList.forEach(function (ch) {
                        channel.appendChild(importField('option', { value: String(ch.id), textContent: ch.name }));
                    });
                    channel.value = row.channel_id ? String(row.channel_id) : '';
                    var platform = importField('select', { className: 'import-platform' });
                    platform.appendChild(importField('option', { value: '', textContent: 'YouTube / Twitch' }));
                    platform.appendChild(importField('option', { value: 'tiktok', textContent: 'TikTok LIVE' }));
                    platform.value = row.platform || '';
                    var title = importField('input', { type: 'text', className: 'import-title', value: row.title, maxLength: 255, placeholder: '配信タイトル' });
                    var status = importField('span', { className: 'import-status' });

                    var past = importIsPast(row.date, row.time);
                    check.checked = !!channel.value && !past;
                    if (past) status.textContent = '過去の日時のため、チェックを外しています。';
                    else if (!channel.value) status.textContent = 'チャンネルが分からなかったので、選んでからチェックしてください。';

                    [check, date, time, channel, platform, title, status].forEach(function (c) { el.appendChild(c); });
                    importRowsEl.appendChild(el);
                    return { el: el, check: check, date: date, time: time, channel: channel, platform: platform, title: title, status: status, done: false };
                });
            }
            function setRowStatus(row, text, isError) {
                row.status.textContent = text || '';
                row.status.classList.toggle('is-error', !!isError);
            }

            importRead.addEventListener('click', function () {
                var text = importText.value.trim();
                if (!text) { setError(importError, '告知文を貼り付けてください。'); return; }
                importRead.disabled = true;
                importRead.textContent = '読み取り中…';
                setError(importError, '');
                var body = { text: text };
                if (GROUP_SLUG) body.group = GROUP_SLUG;
                sendJson('/api/manual-schedules/extract', 'POST', body).then(function (r) {
                    if (!r.ok) { setError(importError, errorText(r.status, r.data, '読み取れませんでした。')); return; }
                    var rows = r.data.schedules || [];
                    if (!rows.length) { setError(importError, '配信予定が見つかりませんでした。'); return; }
                    renderImportRows(rows);
                    setError(importReviewError, '');
                    showImportStep(true);
                }).catch(function () {
                    setError(importError, '読み取れませんでした。時間をおいてお試しください。');
                }).finally(function () {
                    importRead.disabled = false;
                    importRead.textContent = '読み取る';
                });
            });

            importSubmit.addEventListener('click', function () {
                setError(importReviewError, '');
                var targets = importRows.filter(function (row) { return !row.done && row.check.checked; });
                if (!targets.length) { setError(importReviewError, '登録する予定にチェックを入れてください。'); return; }
                var invalid = false;
                targets.forEach(function (row) {
                    var missing = !row.channel.value ? 'チャンネル' : !row.date.value ? '日付' : !row.title.value.trim() ? 'タイトル' : '';
                    setRowStatus(row, missing ? missing + 'を入力してください。' : '', !!missing);
                    if (missing) invalid = true;
                });
                if (invalid) return;

                importSubmit.disabled = true;
                var created = 0, failed = 0;
                // One at a time: the same endpoint and checks as a single entry, and a
                // failure (past time, rate limit) stays on its own row.
                targets.reduce(function (chain, row) {
                    return chain.then(function () {
                        var time = row.time.value;
                        setRowStatus(row, '登録中…');
                        return sendJson('/api/manual-schedules', 'POST', {
                            channel_id: Number(row.channel.value),
                            title: row.title.value.trim(),
                            source_url: null,
                            // Browser-local, as in the single-entry dialog.
                            scheduled_at: new Date(row.date.value + 'T' + (time || '00:00')).toISOString(),
                            is_all_day: !time,
                            platform: row.platform.value || null,
                        }).then(function (r) {
                            if (r.ok) {
                                created++;
                                row.done = true;
                                row.check.checked = false;
                                row.el.querySelectorAll('input, select').forEach(function (c) { c.disabled = true; });
                                row.el.classList.add('is-done');
                                setRowStatus(row, '登録しました。');
                            } else {
                                failed++;
                                setRowStatus(row, errorText(r.status, r.data, '登録できませんでした。'), true);
                            }
                        }, function () {
                            failed++;
                            setRowStatus(row, '登録できませんでした。', true);
                        });
                    });
                }, Promise.resolve()).then(function () {
                    importSubmit.disabled = false;
                    if (created) {
                        loadBoard();
                        if (calendar) calendar.refetchEvents();
                    }
                    if (!failed) {
                        closeImportModal();
                        importText.value = '';
                        showToast(created + ' 件の予定を登録しました。');
                    } else {
                        setError(importReviewError, (created ? created + ' 件を登録しました。' : '') + '登録できなかった予定は、理由を見て直してから、もう一度「登録」を押してください。');
                    }
                });
            });
        }

        // "動画を登録": clips and guest appearances on other channels, open to everyone.
        // The URL is resolved server-side (title, channel, publish date, suggested
        // members); the person confirms the kind and members, and the card lands on
        // the video's publish date.
        var videoModal = document.getElementById('video-modal');
        if (videoModal) {
            var vpUrl = document.getElementById('vp-url');
            var vpStatus = document.getElementById('vp-status');
            var vpPreview = document.getElementById('vp-preview');
            var vpMembers = document.getElementById('vp-members');
            var vpError = document.getElementById('vp-error');
            var vpSubmit = document.getElementById('vp-submit');
            var vpReady = null;  // preview of the current URL once it resolved and may be registered

            function vpSetStatus(text) { vpStatus.textContent = text || ''; vpStatus.hidden = !text; }
            // Every active channel, not just this page's: the guest may belong to another
            // group, and on a one-member page the only member may be the host itself.
            var vpAllChannels = null;
            function vpLoadAllChannels() {
                if (vpAllChannels) return Promise.resolve(vpAllChannels);
                // Not cached on failure, so the next open tries again.
                return fetchJson('/api/channels')
                    .then(function (rows) { vpAllChannels = rows; return rows; })
                    .catch(function () { showLoadError('メンバー一覧'); return []; });
            }
            function vpMemberChip(ch, checkedIds) {
                var label = document.createElement('label');
                var cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.value = String(ch.id);
                cb.checked = checkedIds.indexOf(ch.id) !== -1;
                label.appendChild(cb);
                label.appendChild(document.createTextNode(' ' + ch.name));
                return label;
            }
            // This page's members first; everyone else folded under "ほかのメンバー", opened when
            // one of them was detected or the page has nobody to pick. The host's own channel
            // is left out: its stream is imported already.
            function vpRenderMembers(checkedIds, sourceMemberId) {
                vpMembers.textContent = '';
                var pageIds = {};
                channelList.forEach(function (ch) { pageIds[ch.id] = true; });
                var mine = channelList.filter(function (ch) { return ch.id !== sourceMemberId; });
                var others = (vpAllChannels || []).filter(function (ch) { return !pageIds[ch.id] && ch.id !== sourceMemberId; });
                mine.forEach(function (ch) { vpMembers.appendChild(vpMemberChip(ch, checkedIds)); });
                if (!others.length) {
                    if (!mine.length) {
                        var none = document.createElement('span');
                        none.className = 'modal-hint-text';
                        none.textContent = '選べるメンバーがいません。';
                        vpMembers.appendChild(none);
                    }
                    return;
                }
                var more = document.createElement('details');
                more.className = 'member-more';
                more.open = !mine.length || others.some(function (ch) { return checkedIds.indexOf(ch.id) !== -1; });
                var summary = document.createElement('summary');
                summary.textContent = mine.length ? 'ほかのメンバー（' + others.length + '）' : 'メンバー（' + others.length + '）';
                more.appendChild(summary);
                var box = document.createElement('div');
                box.className = 'member-checks';
                others.forEach(function (ch) { box.appendChild(vpMemberChip(ch, checkedIds)); });
                more.appendChild(box);
                vpMembers.appendChild(more);
            }
            function openVideoModal() {
                ensureSession(false);
                vpUrl.value = '';
                vpReady = null;
                vpSubmit.disabled = true;
                vpError.hidden = true;
                vpPreview.hidden = true;
                vpSetStatus('');
                vpRenderMembers([]);
                vpLoadAllChannels().then(function () { if (!vpReady && !videoModal.hidden && !vpUrl.value.trim()) vpRenderMembers([]); });
                videoModal.hidden = false;
                vpUrl.focus();
            }
            function closeVideoModal() { videoModal.hidden = true; }
            document.getElementById('video-post-btn').addEventListener('click', openVideoModal);
            document.getElementById('vp-cancel').addEventListener('click', closeVideoModal);
            var vpPressedOnBackdrop = false;
            videoModal.addEventListener('mousedown', function (e) { vpPressedOnBackdrop = (e.target === videoModal); });
            videoModal.addEventListener('click', function (e) {
                if (e.target === videoModal && vpPressedOnBackdrop) closeVideoModal();
                vpPressedOnBackdrop = false;
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !videoModal.hidden) closeVideoModal();
            });

            vpUrl.addEventListener('change', function () {
                var url = vpUrl.value.trim();
                vpReady = null;
                vpSubmit.disabled = true;
                vpPreview.hidden = true;
                vpError.hidden = true;
                if (!url) { vpSetStatus(''); return; }
                vpSetStatus('動画情報を読み込み中…');
                fetch('/api/video-posts/preview?url=' + encodeURIComponent(url), { headers: { Accept: 'application/json' } })
                    .then(function (res) { return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; }); })
                    .then(function (r) {
                        if (!r.ok) {
                            vpSetStatus(errorText(r.status, r.data, '動画を取得できませんでした。'));
                            return;
                        }
                        var d = r.data;
                        document.getElementById('vp-title').textContent = d.title || '';
                        var when = d.published_at ? new Date(d.published_at) : null;
                        document.getElementById('vp-meta').textContent = (d.source_channel_name || '')
                            + (when ? ' · ' + fmtShort(when) + ' ' + fmtTime(when) + ' 公開' : '');
                        var thumb = document.getElementById('vp-thumb');
                        if (d.thumbnail_url) { thumb.src = d.thumbnail_url; thumb.hidden = false; } else { thumb.hidden = true; }
                        vpPreview.hidden = false;
                        return vpLoadAllChannels().then(function () {
                            vpRenderMembers(d.detected_channel_ids || [], d.source_member_id);
                            if (d.already_registered) { vpSetStatus('この動画は登録済みです。'); return; }
                            vpSetStatus((d.detected_channel_ids || []).length ? '' : 'メンバーを自動で判定できませんでした。該当するメンバーにチェックを入れてください。');
                            vpReady = d;
                            vpSubmit.disabled = false;
                        });
                    })
                    .catch(function () { vpSetStatus('動画を取得できませんでした。'); });
            });

            vpSubmit.addEventListener('click', function () {
                if (!vpReady) return;
                vpError.hidden = true;
                var ids = Array.from(vpMembers.querySelectorAll('input:checked')).map(function (cb) { return Number(cb.value); });
                if (!ids.length) {
                    vpError.textContent = '該当するメンバーを 1 人以上選んでください。';
                    vpError.hidden = false;
                    return;
                }
                var kindInput = document.querySelector('input[name="vp-kind"]:checked');
                vpSubmit.disabled = true;
                csrfFetch('/api/video-posts', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ url: vpUrl.value.trim(), kind: kindInput ? kindInput.value : 'clip', channel_ids: ids }),
                }).then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; });
                }).then(function (r) {
                    if (r.ok) {
                        closeVideoModal();
                        focusNewEvent(r.data.id, r.data.start);
                        return;
                    }
                    vpError.textContent = errorText(r.status, r.data, 'エラーが発生しました。');
                    vpError.hidden = false;
                    vpSubmit.disabled = false;
                }).catch(function () {
                    vpError.textContent = 'エラーが発生しました。';
                    vpError.hidden = false;
                    vpSubmit.disabled = false;
                });
            });
        }

        // ---- Weekly trends (issue #50) and tagging (issue #51) ----
        var tagList = [];
        function loadTags() {
            return fetchJson('/api/tags')
                .then(function (tags) { tagList = tags; return tags; })
                .catch(function () { showLoadError('タグ一覧'); return tagList; });   // keep the last good list
        }
        function kindLabel(kind) { return kind === 'game' ? 'ゲーム' : 'カテゴリ'; }

        var trendsPanel = document.getElementById('trends-panel');
        var trendsToggle = document.getElementById('trends-toggle');
        var trendsArrow = document.getElementById('trends-arrow');
        var trendStatus = document.getElementById('trend-status');
        var trendsCollapsed = false;
        try { trendsCollapsed = localStorage.getItem('cc.trendsCollapsed') === '1'; } catch (e) {}
        if (urlState && urlState.trends !== undefined) { trendsCollapsed = !urlState.trends; }
        function applyTrendsCollapsed() {
            trendsPanel.hidden = trendsCollapsed;
            trendsArrow.classList.toggle('collapsed', trendsCollapsed);
            trendsToggle.setAttribute('aria-expanded', String(!trendsCollapsed));
        }
        if (trendsPanel) {
            applyTrendsCollapsed();
            trendsToggle.addEventListener('click', function () {
                trendsCollapsed = !trendsCollapsed;
                applyTrendsCollapsed();
                if (persistState) { try { localStorage.setItem('cc.trendsCollapsed', trendsCollapsed ? '1' : '0'); } catch (e) {} }
            });
        }
        function setTrendStatus(text) {
            if (!trendStatus) return;
            trendStatus.textContent = text || '';
            trendStatus.hidden = !text;
        }

        function renderTrendList(el, rows) {
            el.textContent = '';
            if (!rows.length) {
                var li0 = document.createElement('li');
                li0.className = 'trend-empty';
                li0.textContent = 'この期間はまだありません';
                el.appendChild(li0);
                return;
            }
            rows.forEach(function (row) {
                var li = document.createElement('li');
                li.className = 'trend-row';
                var name = document.createElement('span');
                name.className = 'trend-name';
                name.textContent = row.name;
                var count = document.createElement('span');
                count.className = 'trend-count';
                count.textContent = row.count + '本';
                var delta = row.count - row.prev_count;
                if (delta !== 0) {
                    var d = document.createElement('span');
                    d.className = 'trend-delta ' + (delta > 0 ? 'up' : 'down');
                    d.textContent = (delta > 0 ? '▲' : '▼') + Math.abs(delta);
                    d.title = (trendsPeriod === 'month' ? '先月 ' : '先週 ') + row.prev_count + '本';
                    count.appendChild(d);
                }
                var av = document.createElement('span');
                av.className = 'trend-avatars';
                row.members.slice(0, 8).forEach(function (m) {
                    av.appendChild(avatarNode({ channel_thumbnail_url: m.thumbnail_url, channel_name: m.name }, m.color, 'fc-ev-img'));
                });
                if (row.members.length > 8) {
                    var more = document.createElement('span');
                    more.className = 'trend-more';
                    more.textContent = '+' + (row.members.length - 8);
                    av.appendChild(more);
                }
                av.title = row.members.map(function (m) { return m.name; }).join(', ');
                li.appendChild(name);
                li.appendChild(count);
                li.appendChild(av);
                el.appendChild(li);
            });
        }

        // Output for the period: one row for the whole page, one per sub-group,
        // and (folded away, name order) the per-member breakdown.
        var COUNT_COLS = ['streams', 'shorts', 'uploads', 'clips', 'guests'];
        function countRow(labelNode, sums, prevStreams, extraClass) {
            var tr = document.createElement('tr');
            if (extraClass) tr.className = extraClass;
            var who = document.createElement('td');
            who.appendChild(labelNode);
            tr.appendChild(who);
            COUNT_COLS.forEach(function (col) {
                var td = document.createElement('td');
                td.className = 'num' + (sums[col] ? '' : ' zero');
                td.textContent = String(sums[col]);
                if (col === 'streams' && prevStreams !== null && sums.streams - prevStreams !== 0) {
                    var delta = sums.streams - prevStreams;
                    var d = document.createElement('span');
                    d.className = 'trend-delta ' + (delta > 0 ? 'up' : 'down');
                    d.textContent = (delta > 0 ? '▲' : '▼') + Math.abs(delta);
                    d.title = (trendsPeriod === 'month' ? '先月 ' : '先週 ') + prevStreams + '本';
                    td.appendChild(d);
                }
                tr.appendChild(td);
            });
            return tr;
        }
        function sumRows(rows) {
            var sums = { streams: 0, shorts: 0, uploads: 0, clips: 0, guests: 0, prev_streams: 0 };
            rows.forEach(function (m) {
                COUNT_COLS.forEach(function (col) { sums[col] += m[col]; });
                sums.prev_streams += m.prev_streams;
            });
            return sums;
        }
        function renderMembers(rows) {
            var totals = document.getElementById('trend-totals');
            var tbody = document.getElementById('trend-members');
            var wrap = document.getElementById('trend-members-wrap');
            if (!totals || !tbody || !wrap) return;
            totals.textContent = '';
            tbody.textContent = '';
            wrap.hidden = !rows.length;

            var all = sumRows(rows);
            var allLabel = document.createElement('span');
            allLabel.textContent = '全体';
            totals.appendChild(countRow(allLabel, all, all.prev_streams, 'total'));
            // Sub-groups of this page; a channel in several counts in each.
            CHILD_GROUPS.forEach(function (g) {
                var ids = CHILD_CHANNEL_MAP[g.id] || [];
                var part = sumRows(rows.filter(function (m) { return ids.indexOf(m.id) !== -1; }));
                var label = document.createElement('span');
                label.textContent = g.name;
                totals.appendChild(countRow(label, part, part.prev_streams, ''));
            });

            rows.slice().sort(function (a, b) { return a.name.localeCompare(b.name, 'ja'); }).forEach(function (m) {
                var cell = document.createElement('div');
                cell.className = 'member';
                cell.appendChild(avatarNode({ channel_thumbnail_url: m.thumbnail_url, channel_name: m.name }, m.color, 'fc-ev-img'));
                var nm = document.createElement('span');
                nm.className = 'name';
                nm.textContent = m.name;
                cell.appendChild(nm);
                tbody.appendChild(countRow(cell, m, m.prev_streams, ''));
            });
        }
        var membersToggle = document.getElementById('trend-members-toggle');
        if (membersToggle) {
            var membersDetail = document.getElementById('trend-members-detail');
            var membersArrow = document.getElementById('trend-members-arrow');
            var membersOpen = false;
            try { membersOpen = localStorage.getItem('cc.trendMembersOpen') === '1'; } catch (e) {}
            if (urlState && urlState.members !== undefined) { membersOpen = urlState.members; }
            function applyMembersOpen() {
                membersDetail.hidden = !membersOpen;
                membersArrow.classList.toggle('collapsed', !membersOpen);
                membersToggle.setAttribute('aria-expanded', String(membersOpen));
            }
            applyMembersOpen();
            membersToggle.addEventListener('click', function () {
                membersOpen = !membersOpen;
                applyMembersOpen();
                if (persistState) { try { localStorage.setItem('cc.trendMembersOpen', membersOpen ? '1' : '0'); } catch (e) {} }
            });
        }

        // Unclassified bracket terms: one click teaches the dictionary.
        function renderUnmatched(items) {
            var wrap = document.getElementById('trend-unmatched-wrap');
            var el = document.getElementById('trend-unmatched');
            if (!wrap || !el) return;
            el.textContent = '';
            wrap.hidden = !items.length;
            items.forEach(function (item) {
                var chip = document.createElement('div');
                chip.className = 'unmatched-chip';
                chip.dataset.term = item.term;
                var label = document.createElement('span');
                label.className = 'unmatched-term';
                label.textContent = item.display;
                label.title = item.count + '本の配信タイトルに出現';
                var cnt = document.createElement('span');
                cnt.className = 'unmatched-count';
                cnt.textContent = '×' + item.count;
                chip.appendChild(label);
                chip.appendChild(cnt);
                var actions = document.createElement('span');
                actions.className = 'unmatched-actions';
                var look = document.createElement('button');
                look.type = 'button';
                look.className = 'unmatched-btn';
                look.textContent = '🔍';
                look.title = 'この語を含む配信を見る';
                look.addEventListener('click', function () { openSearch(item.display, item); });
                actions.appendChild(look);
                [['game', '🎮 ゲーム'], ['category', '🏷 カテゴリ'], ['ignore', '無視']].forEach(function (pair) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'unmatched-btn ' + pair[0];
                    b.textContent = pair[1];
                    b.addEventListener('click', function () {
                        if (pair[0] === 'ignore') { classifyTerm(item.term, 'ignore', null, null, chip); return; }
                        showClassifyPicker(chip, item, pair[0]);
                    });
                    actions.appendChild(b);
                });
                chip.appendChild(actions);
                el.appendChild(chip);
            });
        }
        // "Is this a new tag, or a spelling of an existing one?"
        function showClassifyPicker(chip, item, kind) {
            var old = chip.querySelector('.classify-picker');
            if (old) old.remove();
            var picker = document.createElement('span');
            picker.className = 'classify-picker';
            // The words to register: what was picked up, trimmed by hand when it caught
            // extra text (「マイクラ建築」 → 「マイクラ」). Titles that contain it match.
            var input = document.createElement('input');
            input.type = 'text';
            input.className = 'classify-term';
            input.value = item.display;
            input.maxLength = 80;
            input.setAttribute('aria-label', '登録する語句');
            var sel = document.createElement('select');
            var optNew = document.createElement('option');
            optNew.value = '';
            function labelNew() { optNew.textContent = '新しい' + kindLabel(kind) + '「' + (input.value.trim() || item.display) + '」'; }
            labelNew();
            input.addEventListener('input', labelNew);
            sel.appendChild(optNew);
            tagList.filter(function (t) { return t.kind === kind; }).forEach(function (t) {
                var o = document.createElement('option');
                o.value = String(t.id);
                o.textContent = '既存: ' + t.name;
                sel.appendChild(o);
            });
            var ok = document.createElement('button');
            ok.type = 'button';
            ok.className = 'unmatched-btn ok';
            ok.textContent = '決定';
            var cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.className = 'unmatched-btn';
            cancel.textContent = '×';
            function submit() {
                var words = input.value.trim();
                if (!words) { input.focus(); return; }
                var edited = words !== item.display;
                classifyTerm(edited ? words : item.term, kind, sel.value ? Number(sel.value) : null, words, chip, item.term);
            }
            ok.addEventListener('click', submit);
            input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); submit(); } });
            cancel.addEventListener('click', function () { picker.remove(); });
            picker.appendChild(input);
            picker.appendChild(sel);
            picker.appendChild(ok);
            picker.appendChild(cancel);
            chip.appendChild(picker);
            input.focus();
        }
        function markClassified(chip, text) {
            chip.classList.remove('is-busy');
            chip.classList.add('is-done');
            chip.querySelectorAll('.unmatched-actions, .classify-picker, .unmatched-done').forEach(function (n) { n.remove(); });
            var note = document.createElement('span');
            note.className = 'unmatched-done';
            note.textContent = text;
            chip.appendChild(note);
        }
        // listedTerm: the unmatched entry the chip stands for, when the words sent were trimmed from it.
        function classifyTerm(term, kind, tagId, name, chip, listedTerm) {
            chip.classList.add('is-busy');
            setTrendStatus('');
            csrfFetch('/api/terms/classify', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ term: term, kind: kind, tag_id: tagId, name: name }),
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; });
            }).then(function (r) {
                if (!r.ok) {
                    chip.classList.remove('is-busy');
                    setTrendStatus(errorText(r.status, r.data, 'エラーが発生しました。'));
                    return;
                }
                closeSearch();   // when classified from the search results
                var done = kind === 'ignore' ? '無視しました'
                    : '✓ ' + kindLabel(kind) + '「' + ((r.data.tag && r.data.tag.name) || name || term) + '」';
                markClassified(chip, done);
                // The same term's chip in the panel, when classified from the search modal.
                document.querySelectorAll('#trend-unmatched .unmatched-chip').forEach(function (c) {
                    if (c.dataset.term === (listedTerm || term)) markClassified(c, done);
                });
                // Ignoring changes no tag, so nothing else needs fetching. Otherwise refresh
                // tags and rankings, but leave the unmatched list as is so chips don't move.
                if (kind !== 'ignore') loadTags().then(function () { loadBoard({ keepUnmatched: true }); });
            }).catch(function () {
                chip.classList.remove('is-busy');
                setTrendStatus('エラーが発生しました。');
            });
        }

        // Only the latest request may draw: an older one that answers late would
        // otherwise put last month's figures under this month.
        var trendsSeq = 0;
        var trendsTimer = null;
        function scheduleTrends() {
            if (!trendsPanel) return;
            trendsSeq++;   // whatever is in flight is now out of date
            trendsPanel.classList.add('is-stale');
            clearTimeout(trendsTimer);
            trendsTimer = setTimeout(function () { trendsTimer = null; loadTrends(); }, 600);
        }

        var trendsPeriod = 'week';
        function mdLabel(iso) { var p = iso.split('-'); return Number(p[1]) + '/' + Number(p[2]); }
        function loadTrends(opts) {
            if (!trendsPanel) return;
            var keepUnmatched = !!(opts && opts.keepUnmatched);
            // The board sums up its Monday-to-Sunday week; the month view its month.
            var monthMode = monthView && !monthView.hidden && calendar;
            var params = monthMode
                ? { period: 'month', date: dateKey(calendar.getDate()) }
                : { period: 'week', date: dateKey(mondayOf(boardStart)) };
            // Follow the board's filters: sub-group toggles and hidden channels
            // narrow the trends too (omitted when everything is on show).
            if (channelList.length) {
                var shown = channelList.filter(function (c) { return !hiddenChannels[c.id] && isVisibleBySubgroup(c.id); });
                if (shown.length !== channelList.length) {
                    params.channels = shown.map(function (c) { return c.id; }).join(',') || '0';
                }
            }
            clearTimeout(trendsTimer);
            trendsTimer = null;
            var seq = ++trendsSeq;
            fetchList('/api/trends', params)
                .then(function (d) {
                    if (seq !== trendsSeq) return;
                    trendsPanel.classList.remove('is-stale');
                    trendsPeriod = d.period;
                    document.getElementById('trends-range').textContent = d.period === 'month'
                        ? d.start.slice(0, 4) + '年' + Number(d.start.slice(5, 7)) + '月'
                        : mdLabel(d.start) + ' 〜 ' + mdLabel(d.end);
                    renderTrendList(document.getElementById('trend-games'), d.tags.filter(function (t) { return t.kind === 'game'; }));
                    renderTrendList(document.getElementById('trend-categories'), d.tags.filter(function (t) { return t.kind === 'category'; }));
                    renderMembers(d.members || []);
                    if (!keepUnmatched) renderUnmatched(d.unmatched || []);
                })
                .catch(function () {
                    if (seq !== trendsSeq) return;
                    trendsPanel.classList.remove('is-stale');
                    showLoadError('集計');
                });
        }

        // Title search: from the box in the summary head, or from a term's 🔍 (then
        // the classify buttons sit above the list so the call can be made right there).
        var searchModal = document.getElementById('search-modal');
        var searchInput = document.getElementById('stream-search');
        function closeSearch() { if (searchModal) searchModal.hidden = true; }
        function openSearch(q, term) {
            if (!searchModal || !q) return;
            var title = document.getElementById('search-title');
            var classify = document.getElementById('search-classify');
            var list = document.getElementById('search-results');
            title.textContent = '「' + q + '」を含む配信';
            list.textContent = '';
            classify.textContent = '';
            classify.hidden = !term;
            if (term) {
                var lead = document.createElement('span');
                lead.textContent = 'この語は…';
                classify.appendChild(lead);
                var host = document.createElement('div');
                host.className = 'unmatched-chip';
                host.style.border = 'none';
                host.style.padding = '0';
                [['game', '🎮 ゲーム'], ['category', '🏷 カテゴリ'], ['ignore', '無視']].forEach(function (pair) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'unmatched-btn ' + pair[0];
                    b.textContent = pair[1];
                    b.addEventListener('click', function () {
                        if (pair[0] === 'ignore') { classifyTerm(term.term, 'ignore', null, null, host); closeSearch(); return; }
                        showClassifyPicker(host, term, pair[0]);
                    });
                    host.appendChild(b);
                });
                classify.appendChild(host);
            }
            var loading = document.createElement('li');
            loading.className = 'search-empty';
            loading.textContent = '検索中…';
            list.appendChild(loading);
            searchModal.hidden = false;
            fetchList('/api/streams/search', { q: q })
                .then(function (rows) {
                    list.textContent = '';
                    title.textContent = '「' + q + '」を含む配信（' + rows.length + '件' + (rows.length >= 50 ? '・新しい順に50件まで' : '') + '）';
                    if (!rows.length) {
                        var none = document.createElement('li');
                        none.className = 'search-empty';
                        none.textContent = '見つかりませんでした。';
                        list.appendChild(none);
                        return;
                    }
                    rows.forEach(function (s) {
                        var li = document.createElement('li');
                        var when = document.createElement('span');
                        when.className = 'when';
                        var d = new Date(s.start);
                        when.textContent = (d.getMonth() + 1) + '/' + d.getDate() + ' ' + fmtTime(d);
                        var who = document.createElement('span');
                        who.className = 'who';
                        who.title = s.channel.name;
                        who.appendChild(avatarNode({ channel_thumbnail_url: s.channel.thumbnail_url, channel_name: s.channel.name }, s.channel.color, 'fc-ev-img'));
                        var what = document.createElement('div');
                        what.className = 'what';
                        var a = document.createElement('a');
                        a.href = s.url;
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
                        a.textContent = s.title;
                        what.appendChild(a);
                        var meta = document.createElement('div');
                        meta.className = 'meta';
                        var ch = document.createElement('span');
                        ch.className = 'ch';
                        ch.textContent = s.channel.name + (s.platform === 'twitch' ? '（Twitch）' : '') + (s.type === 'short' ? '・Short' : s.type === 'upload' ? '・動画' : '');
                        meta.appendChild(ch);
                        (s.tags || []).forEach(function (t) {
                            var chip = document.createElement('span');
                            chip.className = 'tag-chip ' + t.kind;
                            chip.textContent = t.name;
                            meta.appendChild(chip);
                        });
                        what.appendChild(meta);
                        li.appendChild(when);
                        li.appendChild(who);
                        li.appendChild(what);
                        list.appendChild(li);
                    });
                })
                .catch(function () {
                    list.textContent = '';
                    var err = document.createElement('li');
                    err.className = 'search-empty';
                    err.textContent = '検索できませんでした。';
                    list.appendChild(err);
                });
        }
        if (searchModal) {
            var searchPressedOnBackdrop = false;
            searchModal.addEventListener('mousedown', function (e) { searchPressedOnBackdrop = (e.target === searchModal); });
            searchModal.addEventListener('click', function (e) {
                if (e.target === searchModal && searchPressedOnBackdrop) closeSearch();
                searchPressedOnBackdrop = false;
            });
            document.getElementById('search-close').addEventListener('click', closeSearch);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !searchModal.hidden) closeSearch();
            });
        }
        if (searchInput) {
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); openSearch(searchInput.value.trim(), null); }
            });
        }

        // Tag dialog for one stream card.
        var tagModal = document.getElementById('tag-modal');
        var tagModalStreamId = null;
        var tagModalEvent = null;
        var tagModalAttached = {};   // tag id → true for tags already on this stream
        var tagOptions = [];         // what the list shows: { tag } or { create: name }
        var tagSelected = -1;
        var TAG_OPTION_LIMIT = 50;
        // The last few tags this browser added, offered first while the box is empty.
        var RECENT_TAGS_KEY = 'cc.recentTagIds';
        var RECENT_TAGS_MAX = 5;
        function recentTagIds() {
            try {
                var ids = JSON.parse(localStorage.getItem(RECENT_TAGS_KEY) || '[]');
                return Array.isArray(ids) ? ids.filter(function (id) { return typeof id === 'number'; }) : [];
            } catch (e) { return []; }
        }
        function rememberRecentTag(id) {
            var ids = [id].concat(recentTagIds().filter(function (x) { return x !== id; })).slice(0, RECENT_TAGS_MAX);
            try { localStorage.setItem(RECENT_TAGS_KEY, JSON.stringify(ids)); } catch (e) {}
        }
        var tagQuery = document.getElementById('tag-query');
        var tagOptionsEl = document.getElementById('tag-options');
        var tagNewKind = document.getElementById('tag-new-kind');

        // Width, case and hiragana/katakana insensitive, so "まいくら" finds "マイクラ".
        function tagNorm(s) {
            return String(s || '').normalize('NFKC').toLowerCase()
                .replace(/[ァ-ヶ]/g, function (c) { return String.fromCharCode(c.charCodeAt(0) - 0x60); });
        }
        // 0 = name starts with the query, 1 = name contains it, 2 = only an alias does, -1 = no match.
        function tagRank(t, words) {
            var name = tagNorm(t.name);
            var hay = name + ' ' + (t.aliases || []).map(tagNorm).join(' ');
            if (!words.every(function (w) { return hay.indexOf(w) !== -1; })) return -1;
            if (name.indexOf(words[0]) === 0) return 0;
            return words.every(function (w) { return name.indexOf(w) !== -1; }) ? 1 : 2;
        }
        function selectableTagOption(i) {
            var o = tagOptions[i];
            return o && (o.create || !tagModalAttached[o.tag.id]);
        }
        function renderTagOptions() {
            var raw = tagQuery.value.trim();
            var words = tagNorm(raw).split(/\s+/).filter(Boolean);
            var matches = tagList
                .map(function (t, i) { return { tag: t, rank: words.length ? tagRank(t, words) : 0, i: i }; })
                .filter(function (m) { return m.rank !== -1; })
                .sort(function (a, b) { return a.rank - b.rank || a.i - b.i; });
            var exact = raw && tagList.some(function (t) {
                return tagNorm(t.name) === tagNorm(raw) || (t.aliases || []).some(function (a) { return tagNorm(a) === tagNorm(raw).replace(/\s+/g, ''); });
            });
            var recent = [];
            if (!words.length) {
                var byId = {};
                tagList.forEach(function (t) { byId[t.id] = t; });
                recent = recentTagIds().map(function (id) { return byId[id]; }).filter(Boolean);
                var isRecent = {};
                recent.forEach(function (t) { isRecent[t.id] = true; });
                matches = matches.filter(function (m) { return !isRecent[m.tag.id]; });
            }
            tagOptions = recent.map(function (t) { return { tag: t, recent: true }; })
                .concat(matches.slice(0, TAG_OPTION_LIMIT).map(function (m) { return { tag: m.tag }; }));
            if (raw && !exact) tagOptions.push({ create: raw });

            // Typing picks the best match, an empty box the most recent tag, so Enter adds it.
            tagSelected = -1;
            if (words.length || recent.length) {
                for (var i = 0; i < tagOptions.length; i++) { if (selectableTagOption(i)) { tagSelected = i; break; } }
            }

            tagOptionsEl.textContent = '';
            function groupHeader(text) {
                var h = document.createElement('li');
                h.className = 'tag-option-group';
                h.setAttribute('role', 'presentation');
                h.textContent = text;
                tagOptionsEl.appendChild(h);
            }
            tagOptions.forEach(function (o, i) {
                if (recent.length && i === 0) groupHeader('最近使ったタグ');
                if (recent.length && i === recent.length) groupHeader('すべてのタグ');
                var li = document.createElement('li');
                li.id = 'tag-option-' + i;
                li.setAttribute('role', 'option');
                if (o.create) {
                    li.textContent = '＋「' + o.create + '」を新しいタグとして作る';
                } else {
                    var chip = document.createElement('span');
                    chip.className = 'tag-chip ' + o.tag.kind;
                    chip.textContent = kindLabel(o.tag.kind);
                    li.appendChild(chip);
                    li.appendChild(document.createTextNode(o.tag.name));
                    if (tagModalAttached[o.tag.id]) {
                        li.setAttribute('aria-disabled', 'true');
                        var note = document.createElement('span');
                        note.className = 'tag-option-note';
                        note.textContent = '付いています';
                        li.appendChild(note);
                    }
                }
                li.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep focus in the box
                li.addEventListener('click', function () { if (selectableTagOption(i)) setTagSelected(i); });
                li.addEventListener('dblclick', function () { if (selectableTagOption(i)) { setTagSelected(i); submitTag(); } });
                tagOptionsEl.appendChild(li);
            });
            if (!tagOptions.length) {
                var empty = document.createElement('li');
                empty.className = 'tag-option-empty';
                empty.textContent = tagList.length ? '一致するタグはありません。' : 'タグはまだありません。名前を入力すると作れます。';
                tagOptionsEl.appendChild(empty);
            }
            setTagSelected(tagSelected);
        }
        function setTagSelected(i) {
            tagSelected = i;
            Array.prototype.forEach.call(tagOptionsEl.children, function (li) {
                if (li.getAttribute('role') === 'option') li.setAttribute('aria-selected', li.id === 'tag-option-' + i ? 'true' : 'false');
            });
            var cur = document.getElementById('tag-option-' + i);
            if (cur) {
                tagQuery.setAttribute('aria-activedescendant', cur.id);
                cur.scrollIntoView({ block: 'nearest' });
            } else {
                tagQuery.removeAttribute('aria-activedescendant');
            }
            tagNewKind.hidden = !(tagOptions[i] && tagOptions[i].create);
        }
        function moveTagSelection(step) {
            if (!tagOptions.length) return;
            var i = tagSelected;
            for (var n = 0; n < tagOptions.length; n++) {
                i = i < 0 ? (step > 0 ? 0 : tagOptions.length - 1) : (i + step + tagOptions.length) % tagOptions.length;
                if (selectableTagOption(i)) { setTagSelected(i); return; }
            }
        }

        function openTagModal(ev) {
            if (!tagModal) return;
            ensureSession(false);
            tagModalStreamId = ev.id;
            tagModalEvent = ev;
            tagModalAttached = {};
            ((ev.extendedProps && ev.extendedProps.tags) || []).forEach(function (t) { tagModalAttached[t.id] = true; });
            document.getElementById('tag-modal-title').textContent = ev.title;
            document.getElementById('tag-error').hidden = true;
            tagQuery.value = '';
            renderTagOptions();
            tagModal.hidden = false;
            // Only after it is shown: a hidden list ignores scrollTop and keeps the last position.
            tagOptionsEl.scrollTop = 0;
            tagQuery.focus();
        }
        function closeTagModal() { if (tagModal) tagModal.hidden = true; }
        if (tagModal) {
            var tagPressedOnBackdrop = false;
            tagModal.addEventListener('mousedown', function (e) { tagPressedOnBackdrop = (e.target === tagModal); });
            tagModal.addEventListener('click', function (e) {
                if (e.target === tagModal && tagPressedOnBackdrop) closeTagModal();
                tagPressedOnBackdrop = false;
            });
            document.getElementById('tag-cancel').addEventListener('click', closeTagModal);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !tagModal.hidden) closeTagModal();
            });
            tagQuery.addEventListener('input', function () {
                document.getElementById('tag-error').hidden = true;
                renderTagOptions();
            });
            tagQuery.addEventListener('keydown', function (e) {
                if (e.isComposing || e.keyCode === 229) return; // IME conversion in progress
                if (e.key === 'ArrowDown') { e.preventDefault(); moveTagSelection(1); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); moveTagSelection(-1); }
                else if (e.key === 'Enter') { e.preventDefault(); submitTag(); }
            });
            document.getElementById('tag-submit').addEventListener('click', submitTag);
        }
        var toastTimer = null;
        function showToast(text) {
            var el = document.getElementById('cc-toast');
            if (!el) { alert(text); return; }
            el.textContent = text;
            el.hidden = false;
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { el.hidden = true; }, 6000);
        }
        // The board may have been reloaded while the request was in flight, so look the card up again.
        function boardEventById(id) {
            return boardEvents.filter(function (e) { return String(e.id) === String(id); })[0] || null;
        }
        function setEventTags(id, fn) {
            var ev = boardEventById(id);
            if (!ev) return;
            ev.extendedProps.tags = fn((ev.extendedProps.tags || []).slice());
            renderBoard();
        }

        // Optimistic: close at once and show the chip greyed; the server answer
        // replaces it, a failure takes it off again and says so.
        function submitTag() {
            var errEl = document.getElementById('tag-error');
            errEl.hidden = true;
            var opt = selectableTagOption(tagSelected) ? tagOptions[tagSelected] : null;
            var kindInput = document.querySelector('input[name="tag-new-kind"]:checked');
            if (!opt) {
                errEl.textContent = '候補からタグを選んでください（なければ名前を入力すると新しく作れます）。';
                errEl.hidden = false;
                return;
            }
            var streamId = tagModalStreamId;
            var kind = opt.create ? (kindInput ? kindInput.value : 'game') : opt.tag.kind;
            var name = opt.create ? opt.create : opt.tag.name;
            var placeholder = { id: opt.create ? 'pending-' + Date.now() : opt.tag.id, name: name, kind: kind, pending: true };
            var hadBefore = {};
            Object.keys(tagModalAttached).forEach(function (k) { hadBefore[k] = true; });

            closeTagModal();
            setEventTags(streamId, function (tags) { tags.push(placeholder); return tags; });
            if (!opt.create) rememberRecentTag(opt.tag.id);

            function rollBack(message) {
                setEventTags(streamId, function (tags) { return tags.filter(function (t) { return t !== placeholder; }); });
                showToast('「' + name + '」を付けられませんでした。' + (message ? '（' + message + '）' : '時間をおいて、もう一度お試しください。'));
            }

            csrfFetch('/api/streams/' + streamId + '/tags', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(opt.create ? { name: opt.create, kind: kind } : { tag_id: opt.tag.id }),
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; });
            }).then(function (r) {
                if (r.status === 409) { loadBoard(); return; }   // already on the stream: just show the real state
                if (!r.ok) {
                    rollBack(errorText(r.status, r.data, ''));
                    return;
                }
                var tags = r.data.tags || [];
                setEventTags(streamId, function () { return tags; });
                if (opt.create) {
                    // A typed name may become a new tag or resolve to an existing one via an
                    // alias: the id is whichever tag the stream did not have before.
                    var added = tags.filter(function (t) { return !hadBefore[t.id]; })[0];
                    if (added) rememberRecentTag(added.id);
                    // The new tag also landed on other streams that mention it.
                    loadTags().then(function () { loadBoard(); });
                } else {
                    loadTrends();
                }
            }).catch(function () { rollBack(''); });
        }
        loadTags();

        // The digest is fetched on click so it reflects what is live/reserved right now.
        // The tab is opened synchronously first, or popup blockers eat the post-fetch open.
        var shareXBtn = document.getElementById('share-x-btn');
        if (shareXBtn) {
            shareXBtn.addEventListener('click', function (e) {
                e.preventDefault();
                var fallback = shareXBtn.href;
                var win = window.open('', '_blank');
                var withChannels = document.getElementById('share-x-channels');
                var params = withChannels && !withChannels.checked ? { channels: 0 } : {};
                // On failure X still opens, with the plain page link (the fallback).
                fetchList('/api/share-digest', params)
                    .then(function (d) { return d.text ? 'https://x.com/intent/tweet?text=' + encodeURIComponent(d.text) : fallback; })
                    .catch(function () { return fallback; })
                    .then(function (url) {
                        if (win) {
                            win.opener = null;
                            win.location.href = url;
                        } else {
                            window.location.href = url;
                        }
                    });
            });
        }

        var copyUrlBtn = document.getElementById('copy-url-btn');
        if (copyUrlBtn) {
            copyUrlBtn.addEventListener('click', function () {
                navigator.clipboard.writeText(window.location.href).then(function () {
                    flashCopied(copyUrlBtn);
                });
            });
        }

        // The URL of what is on screen now: view, the week/month shown, thumbnails, filters and open panels.
        function stateUrl() {
            var isMonth = !monthView.hidden;
            var parts = [
                'view=' + (isMonth ? 'month' : 'board'),
                'date=' + dateKey(isMonth && calendar ? calendar.getDate() : boardStart),
                'thumbs=' + (showThumbs ? '1' : '0'),
            ];
            var shown = channelList.filter(function (c) { return !hiddenChannels[c.id]; });
            if (shown.length && shown.length < channelList.length) {
                parts.push('ch=' + shown.map(function (c) { return c.id; }).join(','));
            }
            var selectedSubs = CHILD_GROUPS.filter(function (g) { return activeSubgroups[g.id]; });
            if (selectedSubs.length < CHILD_GROUPS.length) {
                parts.push('sub=' + selectedSubs.map(function (g) { return g.id; }).join(','));
            }
            if (trendsPanel) { parts.push('trends=' + (trendsCollapsed ? '0' : '1')); }
            if (membersToggle) { parts.push('members=' + (membersOpen ? '1' : '0')); }
            parts.push('channels=' + (filterCollapsed ? '0' : '1'));
            return window.location.origin + window.location.pathname + '?' + parts.join('&');
        }
        var copyStateUrlBtn = document.getElementById('copy-state-url-btn');
        if (copyStateUrlBtn) {
            copyStateUrlBtn.addEventListener('click', function () {
                navigator.clipboard.writeText(stateUrl()).then(function () {
                    flashCopied(copyStateUrlBtn);
                });
            });
        }

        function syncPrefsToServer() {
            if (!IS_LOGGED_IN || !persistState) return;
            var data = {
                hidden_channels: Object.keys(hiddenChannels).map(Number),
                view: document.querySelector('.view-toggle button.is-active')?.dataset.view || 'board',
                filter_collapsed: filterCollapsed,
            };
            csrfFetch('/api/preferences', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(data),
            }).catch(function () {});
        }

        function initFromPrefs() {
            // A shared link wins over the server prefs (and isn't saved back to them).
            function fromThisBrowser() {
                var savedView = 'board';
                try { savedView = localStorage.getItem('cc.view') || 'board'; } catch (e) {}
                setView((urlState && urlState.view) || savedView);
                loadBoard();
            }
            if (!IS_LOGGED_IN || urlState) { fromThisBrowser(); return; }
            fetchJson('/api/preferences')
                .then(function (prefs) {
                    if (prefs.hidden_channels && prefs.hidden_channels.length) {
                        hiddenChannels = {};
                        prefs.hidden_channels.forEach(function (id) { hiddenChannels[id] = true; });
                        try { localStorage.setItem('cc.hiddenChannels', JSON.stringify(prefs.hidden_channels.map(String))); } catch (e) {}
                        filterEl.querySelectorAll('input[type=checkbox]').forEach(function (cb) {
                            var chId = Number(cb.closest('label')?.dataset?.channelId);
                            if (chId) cb.checked = !hiddenChannels[chId];
                        });
                    }
                    if (prefs.filter_collapsed !== undefined && prefs.filter_collapsed !== null) {
                        filterCollapsed = prefs.filter_collapsed;
                        filterEl.hidden = filterCollapsed;
                        filterArrow.classList.toggle('collapsed', filterCollapsed);
                    }
                    setView(prefs.view || 'board');
                    loadBoard();
                })
                .catch(function () {
                    // Fall back to what this browser remembers rather than resetting the view.
                    showLoadError('表示設定');
                    fromThisBrowser();
                });
        }

    });
    </script>
</body>
</html>
