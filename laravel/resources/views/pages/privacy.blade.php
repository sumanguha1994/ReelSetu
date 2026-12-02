<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f9ff">
    <title>Privacy Policy - ReelSetu</title>
    <link rel="manifest" href="{{ asset('reelsetu/manifest.json') }}">
    <link rel="icon" href="{{ asset('reelsetu/assets/icon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('reelsetu/assets/style.css') }}">
</head>
<body>
    <main class="app-shell">
        <div class="card" style="max-width: 700px; margin: 60px auto; padding: 40px;">
            <div class="brand" style="justify-content: center; margin-bottom: 32px;">
                <div class="brand-mark" aria-hidden="true">▶</div>
                <div><h1>ReelSetu</h1><p>Privacy Policy</p></div>
            </div>

            <article style="line-height: 1.7; color: var(--ink);">
                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">1. Information We Collect</h2>
                <p>We collect information you provide directly when you sign in with Google: your name, email address, and profile picture. We also collect device identifiers (via encrypted cookie), IP address, and usage data to prevent abuse and improve the service.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">2. How We Use Your Information</h2>
                <p>Your data is used to: authenticate your account, provide the ReelSetu dashboard, publish content to connected social platforms, show analytics, prevent fraud and abuse, and comply with legal obligations.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">3. Data Sharing</h2>
                <p>We do not sell your personal data. We share data only with: Google (for authentication), Meta/Facebook/Instagram and YouTube (when you connect those accounts and publish content), and service providers who process data on our behalf under strict contracts.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">4. Data Retention</h2>
                <p>We retain your account data while your account is active. You may request deletion at any time. Analytics and abuse logs may be retained longer for security and legal compliance.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">5. Your Rights</h2>
                <p>You can access, correct, or delete your data. You can disconnect connected social accounts at any time. Contact us at <a href="mailto:privacy@reelsetu.app" style="color: var(--blue);">privacy@reelsetu.app</a> for requests.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">6. Security</h2>
                <p>We use encryption for stored tokens, HTTPS for all traffic, and secure session handling. Social platform tokens are encrypted at rest using Laravel's encryption.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">7. Changes</h2>
                <p>We may update this policy. Continued use constitutes acceptance. Last updated: {{ now()->format('F j, Y') }}.</p>
            </article>

            <div style="margin-top: 32px; text-align: center;">
                <a href="{{ route('login') }}" style="color: var(--blue); font-weight: 500; text-decoration: none;">← Back to Login</a>
            </div>
        </div>
        <footer style="text-align: center; padding: 20px; color: var(--muted); font-size: 13px;">Made with 💙 by ReelSetu</footer>
    </main>
</body>
</html>