<a href="{{ route('admin.dashboard') }}" class="brand">
    <img class="brand-mark" src="{{ asset('assets/admin/images/timore-crest.png') }}" alt="" width="48" height="48">
    <span><strong>Timore Soccer School</strong><small>Administrator</small></span>
</a>
@php
    $sectionKey = request()->route('section');
    $activeMenu = match(true) {
        request()->routeIs('admin.dashboard*') => 'home',
        request()->routeIs('admin.settings', 'admin.home-hero.*', 'admin.registrations.payment-settings', 'admin.dues.settings') || in_array($sectionKey, ['coaches','achievements']) => 'settings',
        request()->routeIs('admin.dues*') || $sectionKey === 'cashbook' => 'dues',
        request()->routeIs('admin.attendances.*') || $sectionKey === 'schedules' => 'schedules',
        request()->routeIs('admin.tournaments.*') || in_array($sectionKey, ['tournaments','team-registrations']) => 'tournaments',
        default => 'students',
    };
@endphp
<nav class="admin-nav" aria-label="Navigasi admin">
    @foreach([
        ['home','Beranda','dashboard',route('admin.dashboard')],
        ['students','Siswa','users',route('admin.index','students')],
        ['schedules','Latihan','calendar',route('admin.index','schedules')],
        ['dues','Pembayaran','wallet',route('admin.dues')],
        ['tournaments','Turnamen','trophy',route('admin.index','tournaments')],
        ['settings','Pengaturan','settings',route('admin.settings')],
    ] as [$key,$label,$icon,$url])
        <a href="{{ $url }}" class="nav-item {{ $key === $activeMenu ? 'active' : '' }}" @if($activeMenu === $key) aria-current="page" @endif><x-admin.icon :name="$icon" /> {{ $label }}</a>
    @endforeach
</nav>
<div class="sidebar-foot">
    <details class="account" data-admin-menu>
        <summary class="menu-trigger account-trigger" aria-label="Menu akun Administrator">
            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth('web')->user()->name, 0, 1)) }}</span>
            <span class="account-identity"><strong>{{ auth('web')->user()->name }}</strong><small>Administrator</small></span>
            <x-admin.icon name="chevron" class="menu-caret" />
        </summary>
        <div class="account-menu">
            <strong>{{ auth('web')->user()->name }}</strong>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn" type="submit">Keluar</button></form>
        </div>
    </details>
    <x-admin.theme-control />
</div>
