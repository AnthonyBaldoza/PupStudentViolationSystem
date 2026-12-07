<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register &middot; {{ config('app.name') }}</title>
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
            <p class="auth-lede">Set up your account to start filing and reviewing reports.</p>
        </div>

        <div class="auth-aside-foot">
            A registration code is required to create an account.
            <span class="auth-trademark">The PUP Logo is a trademark of the Polytechnic University of the Philippines.</span>
        </div>

    </aside>

    <main class="auth-main">
        <div class="auth-panel">
            <h2 class="auth-title">Create an account</h2>
            <p class="auth-sub">Choose your account type, then enter your details.</p>

            <form method="POST" action="{{ route('register.store') }}" novalidate>
                @csrf

                {{-- Account type --}}
                <fieldset class="auth-fieldset">
                    <legend>Account type</legend>

                    <div class="auth-roles">
                        <div class="auth-role">
                            <input type="radio" name="role" id="role_council" value="council"
                                   {{ old('role', 'council') === 'council' ? 'checked' : '' }}>
                            <label for="role_council">
                                <span class="auth-role-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
                                <span>
                                    <span class="auth-role-name">Student Council</span>
                                    <span class="auth-role-note">File and review reports, manage the system</span>
                                </span>
                            </label>
                        </div>

                        @if ($instructorEnabled)
                            <div class="auth-role">
                                <input type="radio" name="role" id="role_instructor" value="instructor"
                                       {{ old('role') === 'instructor' ? 'checked' : '' }}>
                                <label for="role_instructor">
                                    <span class="auth-role-icon"><i class="bi bi-mortarboard" aria-hidden="true"></i></span>
                                    <span>
                                        <span class="auth-role-name">Instructor</span>
                                        <span class="auth-role-note">File reports (approved automatically)</span>
                                    </span>
                                </label>
                            </div>
                        @endif
                    </div>

                    @error('role')
                        <div class="auth-error">{{ $message }}</div>
                    @enderror
                </fieldset>

                <div class="auth-field">
                    <label for="name" class="auth-label">Full name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                           class="auth-input @error('name') is-invalid @enderror"
                           required autofocus autocomplete="name"
                           @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')
                        <div class="auth-error" id="name-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="email" class="auth-label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           class="auth-input @error('email') is-invalid @enderror"
                           required autocomplete="username"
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
                               required autocomplete="new-password"
                               aria-describedby="{{ $errors->has('password') ? 'password-error' : 'password-hint' }}"
                               @error('password') aria-invalid="true" @enderror>
                        <button type="button" class="auth-pw-toggle" data-toggle-password="password"
                                aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="auth-error" id="password-error">{{ $message }}</div>
                    @else
                        <div class="auth-hint" id="password-hint">At least 8 characters, with letters and numbers.</div>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="password_confirmation" class="auth-label">Confirm password</label>
                    <div class="auth-pw">
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               class="auth-input" required autocomplete="new-password">
                        <button type="button" class="auth-pw-toggle" data-toggle-password="password_confirmation"
                                aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="auth-field" style="margin-bottom:1.5rem">
                    <label for="registration_code" class="auth-label">Registration code</label>
                    <input type="password" id="registration_code" name="registration_code"
                           class="auth-input @error('registration_code') is-invalid @enderror"
                           required autocomplete="off"
                           aria-describedby="{{ $errors->has('registration_code') ? 'code-error' : 'code-hint' }}"
                           @error('registration_code') aria-invalid="true" @enderror>
                    @error('registration_code')
                        <div class="auth-error" id="code-error">{{ $message }}</div>
                    @else
                        <div class="auth-hint" id="code-hint">Use the code that matches the account type you chose.</div>
                    @enderror
                </div>

                <button type="submit" class="auth-btn">Create account</button>
            </form>

            <p class="auth-switch">
                Already have an account? <a href="{{ route('login') }}">Log in</a>
            </p>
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