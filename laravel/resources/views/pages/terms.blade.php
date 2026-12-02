<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f9ff">
    <title>Terms of Service - ReelSetu</title>
    <link rel="manifest" href="{{ asset('reelsetu/manifest.json') }}">
    <link rel="icon" href="{{ asset('reelsetu/assets/icon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('reelsetu/assets/style.css') }}">
</head>
<body>
    <main class="app-shell">
        <div class="card" style="max-width: 700px; margin: 60px auto; padding: 40px;">
            <div class="brand" style="justify-content: center; margin-bottom: 32px;">
                <div class="brand-mark" aria-hidden="true">▶</div>
                <div><h1>ReelSetu</h1><p>Terms of Service</p></div>
            </div>

            <article style="line-height: 1.7; color: var(--ink);">
                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">1. Acceptance</h2>
                <p>By using ReelSetu, you agree to these Terms. If you disagree, do not use the service.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">2. Eligibility</h2>
                <p>You must be 13+ years old (or the minimum age in your jurisdiction). By signing in with Google, you confirm you meet this requirement.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">3. Free Trial & Access</h2>
                <p>New users receive a free trial based on registration order: first 9 users get free forever (Beta), users 10-49 get 30 days, 50-99 get 13 days, 100+ get 5 days. After trial, a paid plan is required to continue publishing. Trial status is determined at registration and never changes.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">4. Connected Accounts</h2>
                <p>You may connect Facebook Pages, Instagram Professional accounts, and YouTube channels. You must have admin rights on those accounts. We store encrypted OAuth tokens. You can disconnect at any time.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">5. Content & Publishing</h2>
                <p>You are responsible for all content you publish. Comply with each platform's community guidelines and terms. We do not pre-moderate but may remove content violating laws or these Terms.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">6. Prohibited Uses</h2>
                <p>Do not: spam, infringe copyright, impersonate others, distribute malware, automate excessively, or violate platform APIs. Abuse may result in account suspension.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">7. Disclaimers</h2>
                <p>ReelSetu is provided "as is" without warranties. We don't guarantee platform API availability, publishing success, or analytics accuracy.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">8. Limitation of Liability</h2>
                <p>To the maximum extent permitted by law, we are not liable for indirect, incidental, or consequential damages. Our total liability shall not exceed fees paid in the last 12 months.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">9. Termination</h2>
                <p>We may suspend or terminate accounts for Terms violations. You may delete your account anytime in settings.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">10. Governing Law</h2>
                <p>These Terms are governed by the laws of India. Disputes resolved in courts of Bangalore.</p>

                <h2 style="font-size: 20px; margin-top: 32px; margin-bottom: 12px;">11. Changes</h2>
                <p>We may modify these Terms. Continued use constitutes acceptance. Last updated: {{ now()->format('F j, Y') }}.</p>
            </article>

            <div style="margin-top: 32px; text-align: center;">
                <a href="{{ route('login') }}" style="color: var(--blue); font-weight: 500; text-decoration: none;">← Back to Login</a>
            </div>
        </div>
        <footer style="text-align: center; padding: 20px; color: var(--muted); font-size: 13px;">Made with 💙 by ReelSetu</footer>
    </main>
</body>
</html>