<!doctype html>
<html lang="id">
<head>
    @include('admin.layouts.head')
    @stack('page-styles')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Timore Soccer School</title>
    @if(is_file(public_path('assets/admin/js/enhancements/interactions.js')))
        <script type="module" src="{{ asset('assets/admin/js/enhancements/interactions.js') }}"></script>
    @endif
    @stack('page-scripts')
    <script src="{{ asset('assets/admin/js/admin-back.js') }}" defer></script>
    <script src="{{ asset('assets/admin/js/device-time.js') }}" data-zone="{{ request()->cookie('admin_timezone') && is_string(request()->cookie('admin_timezone')) ? request()->cookie('admin_timezone') : '' }}" data-calendar="{{ request()->isMethod('GET') && (request()->routeIs('admin.dashboard') || request()->route('section') === 'schedules') ? '1' : '0' }}"></script>
</head>
<body>
<a class="skip-link" href="#main-content">Lewati ke konten</a>
<div class="shell">
    <aside class="sidebar">@include('admin.layouts.navigation')</aside>
    <dialog class="navigation-drawer" id="navigation-drawer" aria-label="Menu admin">
        <div class="drawer-inner">
            <form method="dialog" class="drawer-close"><button class="btn" autofocus>Tutup menu</button></form>
            @include('admin.layouts.navigation')
        </div>
    </dialog>
    <main class="main" id="main-content" tabindex="-1">
        <div class="content" data-admin-content>
            <header class="page-heading">
                <div class="page-heading-title">
                    @hasSection('header-return')
                        <div class="page-heading-return">@yield('header-return')</div>
                    @else
                        @php
                            $backUrl = match(request()->route('section')) {
                                'coaches','achievements' => route('admin.settings'),
                                'registrations' => route('admin.index','students'),
                                'team-registrations' => route('admin.index','tournaments'),
                                default => match(true) {
                                    request()->routeIs('admin.home-hero.*') => route('admin.settings'),
                                    request()->routeIs('admin.dues.settings') => route('admin.dues'),
                                    default => route('admin.dashboard'),
                                },
                            };
                        @endphp
                        <div class="page-heading-return" @if(request()->routeIs('admin.dashboard')) hidden data-home-back @endif><a class="btn page-return-button" href="{{ $backUrl }}" aria-label="Kembali" title="Kembali"><x-admin.icon name="arrow-left"/></a></div>
                    @endif
                    <h1 id="page-title">@yield('title', 'Dashboard')</h1>
                    @hasSection('description')
                        <p>@yield('description')</p>
                    @endif
                </div>
                <button class="btn nav-launcher" type="button" id="navigation-launcher" aria-label="Buka menu" aria-expanded="false" aria-controls="navigation-drawer">
                    <x-admin.icon name="menu" />
                </button>
                @hasSection('header-action')
                    <div class="page-heading-actions">@yield('header-action')</div>
                @endif
            </header>
            <div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="false">
                @if(session('success'))
                    <div class="toast toast--success" data-toast role="status">
                        <span class="toast__icon"><x-admin.icon name="check"/></span>
                        <p class="toast__message">{{ session('success') }}</p>
                        <button class="toast__close" type="button" data-toast-close aria-label="Tutup notifikasi">&times;</button>
                    </div>
                @endif
            </div>
            @include('admin.student-access')
            @if($errors->any())
                <div class="alert error" role="alert"><strong>Periksa kembali isian formulir.</strong>
                    <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
