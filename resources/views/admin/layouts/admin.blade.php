@php($filterOnly = request()->isMethod('GET') && request()->header('X-Admin-Filter') === '1')
@unless($filterOnly)
<!doctype html>
<html lang="id">
<head>
    @include('admin.layouts.head')
    @stack('page-styles')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Timore Soccer School</title>
    @stack('page-scripts')
    <script src="{{ asset('assets/admin/js/admin-back.js').'?v='.filemtime(public_path('assets/admin/js/admin-back.js')) }}" defer></script>
    <script src="{{ asset('assets/admin/js/device-time.js') }}" data-zone="{{ request()->cookie('admin_timezone') && is_string(request()->cookie('admin_timezone')) ? request()->cookie('admin_timezone') : '' }}" data-calendar="{{ request()->isMethod('GET') && (request()->routeIs('admin.dashboard') || request()->route('section') === 'schedules') ? '1' : '0' }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/site/css/feedback.css').'?v='.filemtime(public_path('assets/site/css/feedback.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/academy-shell.css').'?v='.filemtime(public_path('assets/admin/css/academy-shell.css')) }}">
</head>
<body class="academy-admin">
<a class="skip-link" href="#main-content">Lewati ke konten</a>
<div class="shell">
    @include('admin.layouts.navigation')
    <main class="main" id="main-content" tabindex="-1">
@endunless
        <div class="content" data-admin-content>
            <header class="page-heading">
                <div class="page-heading-title">
                    @hasSection('header-return')
                        @yield('header-return')
                    @elseif(request()->routeIs('admin.home-hero.edit', 'admin.dues.settings', 'admin.profile.*') || in_array(request()->route('section'), ['coaches', 'achievements'], true))
                        <a class="btn page-return-button" href="{{ route('admin.settings') }}" aria-label="Kembali ke pengaturan"><x-admin.icon name="chevron"/></a>
                    @endif
                    <h1 id="page-title" class="sr-only">@yield('title', 'Dashboard')</h1>
                    @hasSection('description')
                        <p>@yield('description')</p>
                    @endif
                </div>
                @hasSection('header-action')
                    <div class="page-heading-actions">@yield('header-action')</div>
                @endif
            </header>
            @if(session('success'))
                <div class="notice notice-success admin-feedback" data-toast role="status">
                    <div><strong>Berhasil</strong><p>{{ session('success') }}</p></div>
                    <button type="button" data-toast-close aria-label="Tutup notifikasi">&times;</button>
                </div>
            @endif
            @include('admin.student-access')
            @if($errors->any())
                <div class="alert error" role="alert"><strong>Periksa kembali isian formulir.</strong>
                    <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </div>
@unless($filterOnly)
    </main>
</div>
</body>
</html>
@endunless
