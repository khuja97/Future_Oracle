<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo['title'] ?? 'Future Oracle' }}</title>
    <meta name="description" content="{{ $seo['description'] ?? 'Future Oracle - AI NBA Predictions' }}">
    <meta property="og:title" content="{{ $seo['title'] ?? 'Future Oracle' }}">
    <meta property="og:description" content="{{ $seo['description'] ?? 'Future Oracle - AI NBA Predictions' }}">
    <meta property="og:type" content="website">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
</head>
<body class="antialiased text-slate-200 bg-slate-950">
    <div id="root"></div>
</body>
</html>
