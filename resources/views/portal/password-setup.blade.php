<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat kata sandi baru | Timore Soccer School</title>
    @include('partials.timore-fonts')
    <link rel="stylesheet" href="{{ asset('assets/site/css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/site/css/password-setup.css') }}">
    <script src="{{ asset('assets/site/js/theme.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/site/css/feedback.css').'?v='.filemtime(public_path('assets/site/css/feedback.css')) }}">
</head>
<body class="password-setup">
    <header class="password-setup-header">
        <div class="password-setup-brand">
            <img src="{{ asset('assets/admin/images/timore-crest.png') }}" width="40" height="40" alt="">
            <span>Timore Soccer School</span>
        </div>
        @include('partials.site-theme-toggle')
    </header>

    <main class="password-setup-main">
        <section class="password-setup-card" aria-labelledby="setup-title">
            <h1 id="setup-title">Buat kata sandi baru</h1>
            <p>Ganti kata sandi sementara dari admin untuk melanjutkan ke Portal Siswa.</p>

            <form method="POST" action="{{ route('portal.password') }}" class="password-setup-form">
                @csrf
                <div>
                    <label for="password">Kata sandi baru</label>
                    <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password"
                        aria-describedby="password-hint @error('password') password-error @enderror"
                        @error('password') aria-invalid="true" @enderror>
                    <small id="password-hint">Minimal 8 karakter.</small>
                    @error('password')
                        <small id="password-error" class="password-setup-error" role="alert">{{ $message }}</small>
                    @enderror
                </div>
                <div>
                    <label for="password_confirmation">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                </div>
                <button type="submit" class="site-button site-button--primary">Simpan dan masuk</button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="password-setup-logout">
                @csrf
                <button type="submit" class="site-button site-button--quiet">Keluar</button>
            </form>
        </section>
    </main>
</body>
</html>
