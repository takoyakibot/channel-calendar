<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $share->title }}</title>
    <meta name="robots" content="noindex">
    <meta property="og:title" content="{{ $share->title }}">
    <meta property="og:url" content="{{ url('/s/' . $share->key) }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name', 'Channel Calendar') }}">
    <meta property="og:image" content="{{ $share->imageUrl() }}">
    <meta property="og:image:width" content="{{ $width }}">
    <meta property="og:image:height" content="{{ $height }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $share->title }}">
    <meta name="twitter:image" content="{{ $share->imageUrl() }}">
    {{-- People go on to the calendar; X's crawler runs no script and reads the card above. --}}
    <script>location.replace(@json(url($share->target)));</script>
</head>
<body style="margin: 0; padding: 1rem; font-family: sans-serif; text-align: center;">
    <p><a href="{{ url($share->target) }}">カレンダーを見る</a></p>
    <img src="{{ $share->imageUrl() }}" alt="{{ $share->title }}" style="max-width: 100%; height: auto;">
</body>
</html>
