<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk - Timore Soccer School</title>

    <!-- Google Fonts: Barlow Condensed (Judul) & Inter (Body/Form) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @include('partials.site-theme')
    <link rel="stylesheet" href="{{ asset('assets/site/css/academy.css').'?v='.filemtime(public_path('assets/site/css/academy.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/css/feedback.css').'?v='.filemtime(public_path('assets/site/css/feedback.css')) }}">
</head>
<body class="academy academy-login bg-dark-bg text-white font-sans antialiased min-h-screen flex flex-col justify-between relative overflow-x-hidden selection:bg-gold selection:text-black">

    <!-- Header Logo (Top Left) -->
    @include('partials.public-navbar')

    <!-- Main Login Card -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-10">
        <div class="access-sheet">
            <div class="access-art" aria-hidden="true">
                <img src="{{ asset('assets/site/pitch.svg') }}" width="480" height="320" alt="">
                <strong>Timore<br>Soccer School</strong>
            </div>
            <div class="access-panel">
            <div class="access-title">
                <h1>Selamat datang</h1>
                <p>Masuk dengan akun Timore Soccer School.</p>
            </div>
            @if ($errors->any())
                <div role="alert" class="notice notice-error mb-5 rounded-lg bg-red-500/10 border border-red-500/30 px-4 py-3 text-xs text-red-400">
                    {{ $errors->first() }}
                </div>
            @endif

            <form id="login-form" action="{{ route('login.submit', [], false) }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="login" class="block text-[11px] font-semibold tracking-wider text-gray-300 uppercase mb-2">
                        Username atau email
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3.5 text-gray-400 pointer-events-none">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="4"></circle>
                                <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path>
                            </svg>
                        </span>
                        <input
                            type="text"
                            id="login"
                            name="login"
                            value="{{ old('login') }}"
                            placeholder="Username atau email"
                            required
                            autofocus
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            class="w-full bg-dark-input border border-dark-border rounded-lg pl-11 pr-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition duration-200"
                        >
                    </div>
                    <p class="mt-2 text-[11px] text-gray-400">Huruf besar dan kecil harus sama seperti username yang diberikan admin.</p>
                </div>

                <div>
                    <label for="password" class="block text-[11px] font-semibold tracking-wider text-gray-300 uppercase mb-2">
                        Kata sandi
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3.5 text-gray-400 pointer-events-none">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            required
                            autocomplete="current-password"
                            class="w-full bg-dark-input border border-dark-border rounded-lg pl-11 pr-14 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition duration-200"
                        >
                        <button
                            type="button"
                            id="togglePassword"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="site-button site-button--icon site-button--quiet absolute right-2"
                        >
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg id="eyeOffIcon" xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px] hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>

                    <p class="mt-2.5 text-[11px] text-gray-400">
                        Lupa kata sandi? Hubungi admin Timore untuk reset akses siswa Anda.
                    </p>
                </div>

                <div class="pt-1">
                    <button
                        type="submit"
                        class="site-button site-button--primary w-full"
                    >
                        Masuk
                    </button>
                </div>
            </form>
            </div>

        </div>
    </main>

    <div class="h-6"></div>

    <script>
        // A restored login tab can still contain the token from before a password change.
        const loginForm = document.getElementById('login-form');
        const loginButton = loginForm.querySelector('button[type="submit"]');
        window.addEventListener('pageshow', () => {
            loginButton.disabled = false;
            if (loginForm.hasAttribute('aria-busy')) {
                loginForm.removeAttribute('aria-busy');
                loginForm.elements.password.value = '';
            }
        });
        loginForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (loginButton.disabled) return;
            loginButton.disabled = true;
            loginForm.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(loginForm.action, {
                    headers: { Accept: 'application/json' },
                    mode: 'same-origin',
                    cache: 'no-store',
                    redirect: 'manual',
                    signal: window.AbortSignal?.timeout?.(10000),
                });
                if (response.type === 'opaqueredirect') {
                    window.location.replace(loginForm.action);
                    return;
                }
                if (!response.ok) throw new Error();
                const { token } = await response.json();
                if (!token) throw new Error();
                loginForm.elements._token.value = token;
                loginForm.submit();
            } catch {
                loginButton.disabled = false;
                loginForm.removeAttribute('aria-busy');
                let alert = loginForm.parentElement.querySelector('[role="alert"]');
                if (!alert) {
                    alert = document.createElement('div');
                    alert.className = 'notice notice-error mb-5';
                    alert.setAttribute('role', 'alert');
                    loginForm.before(alert);
                }
                alert.textContent = 'Sesi belum bisa diperbarui. Periksa koneksi lalu coba masuk lagi.';
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            const eyeOffIcon = document.getElementById('eyeOffIcon');

            toggleBtn.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                eyeIcon.classList.toggle('hidden', isPassword);
                eyeOffIcon.classList.toggle('hidden', !isPassword);
            });
        });
    </script>
</body>
</html>
