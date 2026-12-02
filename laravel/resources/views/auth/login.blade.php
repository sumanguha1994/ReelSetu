<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f9ff">
    <title>{{ __('dashboard.login_title') }} - {{ __('dashboard.app_name') }}</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/svg+xml" href="{{ asset('reelsetu-asset/assets/icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('reelsetu-asset/assets/icon.svg') }}">
    <link rel="manifest" href="{{ asset('reelsetu-asset/manifest.json') }}">
    <meta name="theme-color" content="#2563eb">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="ReelSetu">
    <link rel="stylesheet" href="{{ asset('reelsetu-asset/assets/style.css') }}">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <style>
        .auth-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .auth-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .auth-container {
            width: 100%;
            max-width: 420px;
        }
        .auth-brand {
            text-align: center;
            margin-bottom: 32px;
        }
        .auth-brand .brand-mark {
            margin: 0 auto 16px;
        }
        .auth-brand h1 {
            font-size: 31px;
            letter-spacing: -1.2px;
            margin: 0;
            font-weight: 700;
        }
        .auth-brand p {
            margin: 8px 0 0;
            color: #4e5c7c;
            font-size: 14px;
        }
        .hero-card {
            background: #f1f6ff;
            border-radius: 20px;
            padding: 32px 24px;
            text-align: center;
            margin-bottom: 24px;
            border: 1px solid #e8edfa;
        }
        .hero-mascot {
            font-size: 64px;
            margin-bottom: 16px;
            filter: drop-shadow(0 8px 7px #abc5ef66);
        }
        .hero-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--ink);
            margin: 0 0 12px;
        }
        .hero-text {
            color: var(--muted);
            font-size: 15px;
            margin: 0;
            line-height: 1.5;
        }
        .login-card {
            background: rgba(255,255,255,.94);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 32px;
        }
        .turnstile-container {
            margin-bottom: 20px;
            display: flex;
            justify-content: center;
        }
        .google-btn {
            width: 100%;
            padding: 14px 22px;
            border: 1px solid var(--line);
            border-radius: 17px;
            background: var(--surface);
            color: var(--ink);
            font: 600 15px inherit;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: background .18s ease, border-color .18s ease, box-shadow .18s ease;
            box-shadow: var(--shadow);
        }
        .google-btn:hover:not(:disabled) {
            background: #f8fbff;
            border-color: var(--blue);
            box-shadow: 0 4px 12px #4285f42b;
        }
        .google-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .google-btn .google-logo {
            width: 20px;
            height: 20px;
        }
        .login-footer {
            margin-top: 20px;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
        }
        .login-footer a {
            color: var(--blue);
            text-decoration: none;
            font-weight: 500;
        }
        .login-footer a:hover {
            text-decoration: underline;
        }
        .alert-banner {
            padding: 14px 16px;
            border-radius: 14px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .alert-banner.warning {
            background: #fff8e1;
            border: 1px solid #ffe082;
            color: #f57f17;
        }
        .alert-banner.error {
            background: #fdeaea;
            border: 1px solid #f5c6cb;
            color: #c0392b;
        }
        .alert-banner .icon {
            flex-shrink: 0;
            margin-top: 2px;
        }
        @media (prefers-reduced-motion: no-preference) {
            .google-btn { transition: background .18s ease, border-color .18s ease, box-shadow .18s ease; }
            .google-btn:active { transform: scale(.98); }
        }
    </style>
</head>
<body>
    <div class="auth-shell">
        <main class="auth-main">
            <div class="auth-container">
                <div class="auth-brand">
                    <div class="brand-mark" aria-hidden="true">▶</div>
                    <h1>{{ __('dashboard.app_name') }}</h1>
                    <p>{{ __('dashboard.tagline') }} <span>✨</span></p>
                </div>

                <div class="hero-card">
                    <div class="hero-mascot">🤖</div>
                    <h2 class="hero-title">{{ __('dashboard.login_welcome') }}</h2>
                    <p class="hero-text">{{ __('dashboard.login_hero') }}</p>
                </div>

                <div class="login-card">
                    @if (session('error'))
                        <div class="alert-banner error">
                            <span class="icon">⚠</span>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="alert-banner warning">
                            <span class="icon">⚠</span>
                            <span>{{ session('warning') }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('google.login.start') }}" id="loginForm">
                        @csrf

                        <div class="turnstile-container">
                            <div class="cf-turnstile" data-sitekey="{{ env('TURNSTILE_SITE_KEY') }}" data-callback="onTurnstileSuccess" data-expired-callback="onTurnstileExpired"></div>
                        </div>

                        <button type="submit" class="google-btn" id="googleBtn" disabled>
                            <svg class="google-logo" viewBox="0 0 24 24">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                            </svg>
                            <span>{{ __('dashboard.continue_google') }}</span>
                        </button>
                    </form>

                    <p class="login-footer">
                        {{ __('dashboard.login_footer') }}<br>
                        <a href="{{ route('privacy') }}">{{ __('dashboard.privacy') }}</a> · <a href="{{ route('terms') }}">{{ __('dashboard.terms') }}</a>
                    </p>
                </div>
            </div>
        </main>
        <footer style="text-align: center; padding: 20px; color: var(--muted); font-size: 13px;">Made with 💙 by ReelSetu</footer>
    </div>

    <script>
        let turnstilePassed = false;

        function onTurnstileSuccess(token) {
            turnstilePassed = true;
            const btn = document.getElementById('googleBtn');
            if (btn) btn.disabled = false;
            
            // Add the token to the form
            const form = document.getElementById('loginForm');
            let input = form.querySelector('input[name="cf-turnstile-response"]');
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'cf-turnstile-response';
                form.appendChild(input);
            }
            input.value = token;
        }

        function onTurnstileExpired() {
            turnstilePassed = false;
            const btn = document.getElementById('googleBtn');
            if (btn) btn.disabled = true;
        }

        // PWA install
        let deferredInstallPrompt = null;
        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredInstallPrompt = event;
        });

        // Service worker (don't cache login/auth routes)
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('{{ asset('reelsetu-asset/service-worker.js') }}').catch(console.warn);
            });
        }
    </script>
</body>
</html>