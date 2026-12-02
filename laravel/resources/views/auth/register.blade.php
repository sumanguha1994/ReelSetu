<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f9ff">
    <title>Register - ReelSetu</title>
    <link rel="manifest" href="{{ asset('reelsetu/manifest.json') }}">
    <link rel="icon" href="{{ asset('reelsetu/assets/icon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('reelsetu/assets/style.css') }}">
</head>
<body>
    <main class="app-shell">
        <div class="auth-container card" style="max-width: 420px; margin: 40px auto; padding: 32px;">
            <div class="brand" style="justify-content: center; margin-bottom: 24px;">
                <div class="brand-mark" aria-hidden="true">▶</div>
                <div><h1>ReelSetu</h1><p>Create your account ✨</p></div>
            </div>

            <form method="POST" action="{{ route('register.store') }}">
                @csrf

                <div class="field-group" style="margin-bottom: 18px;">
                    <label for="name" style="display: block; margin-bottom: 8px; font-weight: 500; color: var(--ink);">Full Name</label>
                    <input type="text" id="name" name="name" required autocomplete="name"
                           value="{{ old('name') }}"
                           style="width: 100%; padding: 14px 16px; border: 1px solid var(--line); border-radius: 14px; font-size: 15px; font-family: inherit; background: var(--surface); transition: border-color .18s ease, box-shadow .18s ease;"
                           @error('name') style="border-color: #e74c3c; box-shadow: 0 0 0 3px #e74c3c2b;" @enderror>
                    @error('name')
                        <span style="color: #e74c3c; font-size: 13px; margin-top: 6px; display: block;">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field-group" style="margin-bottom: 18px;">
                    <label for="email" style="display: block; margin-bottom: 8px; font-weight: 500; color: var(--ink);">Email Address</label>
                    <input type="email" id="email" name="email" required autocomplete="email"
                           value="{{ old('email') }}"
                           style="width: 100%; padding: 14px 16px; border: 1px solid var(--line); border-radius: 14px; font-size: 15px; font-family: inherit; background: var(--surface); transition: border-color .18s ease, box-shadow .18s ease;"
                           @error('email') style="border-color: #e74c3c; box-shadow: 0 0 0 3px #e74c3c2b;" @enderror>
                    @error('email')
                        <span style="color: #e74c3c; font-size: 13px; margin-top: 6px; display: block;">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field-group" style="margin-bottom: 18px;">
                    <label for="password" style="display: block; margin-bottom: 8px; font-weight: 500; color: var(--ink);">Password</label>
                    <input type="password" id="password" name="password" required autocomplete="new-password"
                           style="width: 100%; padding: 14px 16px; border: 1px solid var(--line); border-radius: 14px; font-size: 15px; font-family: inherit; background: var(--surface); transition: border-color .18s ease, box-shadow .18s ease;"
                           @error('password') style="border-color: #e74c3c; box-shadow: 0 0 0 3px #e74c3c2b;" @enderror>
                    @error('password')
                        <span style="color: #e74c3c; font-size: 13px; margin-top: 6px; display: block;">{{ $message }}</span>
                    @enderror
                    <small style="color: var(--muted); font-size: 12px; display: block; margin-top: 6px;">At least 8 characters</small>
                </div>

                <div class="field-group" style="margin-bottom: 20px;">
                    <label for="password_confirmation" style="display: block; margin-bottom: 8px; font-weight: 500; color: var(--ink);">Confirm Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                           style="width: 100%; padding: 14px 16px; border: 1px solid var(--line); border-radius: 14px; font-size: 15px; font-family: inherit; background: var(--surface); transition: border-color .18s ease, box-shadow .18s ease;"
                           @error('password_confirmation') style="border-color: #e74c3c; box-shadow: 0 0 0 3px #e74c3c2b;" @enderror>
                    @error('password_confirmation')
                        <span style="color: #e74c3c; font-size: 13px; margin-top: 6px; display: block;">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="publish-btn" style="width: 100%; padding: 16px;">
                    <span>Create Account</span>
                </button>
            </form>

            <p style="margin-top: 24px; text-align: center; color: var(--muted); font-size: 14px;">
                Already have an account? <a href="{{ route('login') }}" style="color: var(--blue); font-weight: 500; text-decoration: none;">Sign in</a>
            </p>
        </div>
        <footer style="text-align: center; padding: 20px; color: var(--muted); font-size: 13px;">Made with 💙 by ReelSetu</footer>
    </main>
</body>
</html>