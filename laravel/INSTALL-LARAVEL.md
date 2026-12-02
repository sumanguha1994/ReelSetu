# Laravel integration

- Copy `public/reelsetu/` to your Laravel `public/reelsetu/` directory.
- Copy `resources/views/reelsetu/dashboard.blade.php` to the same path in your Laravel project.
- Ensure your main layout (`layouts.app`) includes `@stack('styles')` in `<head>` and `@yield('content')` in `<body>`.
- Add `Route::view('/reelsetu', 'reelsetu.dashboard');` to `routes/web.php`.
- Open `/reelsetu`.

The Blade view uses `/reelsetu/assets/...` URLs. Adjust if your app uses a URL prefix or custom asset host.
