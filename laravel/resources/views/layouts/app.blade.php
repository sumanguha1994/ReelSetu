<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f9ff">
    <meta name="description" content="ReelSetu — Create, share and grow your short videos.">
    <title>{{ config('app.name', 'ReelSetu') }}</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/svg+xml" href="/reelsetu-asset/assets/icon.svg">
    <link rel="apple-touch-icon" href="/reelsetu-asset/assets/icon.svg">
    <link rel="manifest" href="/reelsetu-asset/manifest.json">
    <meta name="theme-color" content="#2563eb">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    @yield('content')
    @stack('scripts')
</body>
</html>