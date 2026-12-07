<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in &middot; {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pup-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/auth.css') }}" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth">

    <aside class="auth-aside">
        <div class="auth-brand">
            <span class="auth-brand-mark"><img src="{{ asset('images/pup-logo.png') }}" alt="PUP logo"></span>
            <span class="auth-brand-text">
                <small>Polytechnic University of the Philippines</small>
                Student Council
            </span>
        </div>

        <div class="auth-aside-body">
            <h1 class="auth-headline">Student Violation Reports</h1>
            <p class="auth-lede">Record violations once, then find and follow up on them whenever you need to.</p>
        </div>

        <div class="auth-aside-foot">
            For Student Council members and instructors.
            <span class="auth-trademark">The PUP Logo is a trademark of the Polytechnic University of the Philippines.</span>
        </div>

    </aside>

    <main class="auth-main">
        <div class="auth-panel">
            <h2 class="auth-title">Log in</h2>
            <p class="auth-sub">Use your Student Council or Instructor account.</p>

            @if (session('status'))
                <div class="auth-alert" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" novalidate>
                @csrf

                <div class="auth-field">
                    <label for="email" class="auth-label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           class="auth-input @error('email') is-invalid @enderror"
                           required autofocus autocomplete="username"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <div class="auth-error" id="email-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="password" class="auth-label">Password</label>
                    <div class="auth-pw">
                        <input type="password" id="password" name="password"
                               class="auth-input @error('password') is-invalid @enderror"
                               required autocomplete="current-password"
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="auth-pw-toggle" data-toggle-password="password"
                                aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="auth-error" id="password-error">{{ $message }}</div>
                    @enderror
                </div>

                <label class="auth-check" for="remember">
                    <input type="checkbox" name="remember" id="remember" value="1">
                    Keep me signed in
                </label>

                <button type="submit" class="auth-btn">Log in</button>
            </form>

            @if (config('registration.council_code'))
                <p class="auth-switch">
                    No account yet? <a href="{{ route('register') }}">Create one</a>
                </p>
            @endif
        </div>
        <p class="auth-help">Need help? Please contact your Student Council adviser.</p>
    </main>

</div>

<script>
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.togglePassword);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });
</script>
</body>
</html>