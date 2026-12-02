<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f9ff">
    <title>Select Pages - ReelSetu</title>
    <link rel="manifest" href="{{ asset('reelsetu/manifest.json') }}">
    <link rel="icon" href="{{ asset('reelsetu/assets/icon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('reelsetu/assets/style.css') }}">
</head>
<body>
    <main class="app-shell">
        <div class="card" style="max-width: 600px; margin: 60px auto; padding: 32px;">
            <div class="brand" style="justify-content: center; margin-bottom: 24px;">
                <div class="brand-mark" aria-hidden="true">▶</div>
                <div><h1>ReelSetu</h1><p>Select Facebook Pages to Connect</p></div>
            </div>

            <p style="color: var(--muted); margin-bottom: 24px; text-align: center;">
                We found {{ $pages->count() }} Facebook Page(s). Select the ones you want to connect.
                Instagram accounts linked to these pages will be connected automatically.
            </p>

            <form method="POST" action="{{ route('meta.pages.select') }}">
                @csrf

                @foreach ($pages as $page)
                    <label class="page-option" style="display: block; padding: 16px; border: 1px solid var(--line); border-radius: 14px; margin-bottom: 12px; cursor: pointer; transition: border-color .18s ease, box-shadow .18s ease; background: var(--surface);">
                        <input type="checkbox" name="pages[]" value="{{ $page['id'] }}" checked style="width: 20px; height: 20px; accent-color: var(--blue); margin-right: 12px; vertical-align: middle;">
                        <div style="display: inline-flex; flex-direction: column; vertical-align: middle;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                @if (!empty($page['picture']['data']['url']))
                                    <img src="{{ $page['picture']['data']['url'] }}" alt="" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                @else
                                    <div class="social facebook" style="width: 40px; height: 40px; display: grid; place-items: center; background: #1877f2; color: white; border-radius: 50%; font-weight: bold;">f</div>
                                @endif
                                <div>
                                    <strong style="font-size: 15px; color: var(--ink);">{{ $page['name'] }}</strong>
                                    <small style="color: var(--muted); display: block; margin-top: 2px;">{{ $page['category'] ?? 'Facebook Page' }}</small>
                                </div>
                            </div>
                            @if (!empty($page['instagram_business_account']))
                                <div style="margin-top: 8px; padding-left: 50px; font-size: 13px; color: var(--green);">
                                    ✓ Instagram connected: @{{ $page['instagram_business_account']['username'] }} ({{ $page['instagram_business_account']['account_type'] }})
                                </div>
                            @else
                                <div style="margin-top: 8px; padding-left: 50px; font-size: 13px; color: var(--muted);">
                                    No Instagram account linked to this page
                                </div>
                            @endif
                        </div>
                    </label>
                @endforeach

                <button type="submit" class="publish-btn" style="width: 100%; padding: 16px; margin-top: 8px;">
                    <span>Connect Selected ({{ $pages->count() }})</span>
                </button>
            </form>

            <p style="margin-top: 20px; text-align: center; color: var(--muted); font-size: 14px;">
                <a href="{{ route('dashboard') }}" style="color: var(--blue); text-decoration: none;">Cancel</a>
            </p>
        </div>
        <footer style="text-align: center; padding: 20px; color: var(--muted); font-size: 13px;">Made with 💙 by ReelSetu</footer>
    </main>
</body>
</html>