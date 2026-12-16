@php
    $sectionKey = request()->route('section');
    $activeMenu = match(true) {
        request()->routeIs('admin.dashboard*') => 'home',
        request()->routeIs('admin.profile.*', 'admin.settings', 'admin.home-hero.*', 'admin.registrations.payment-settings', 'admin.dues.settings') || in_array($sectionKey, ['coaches','achievements']) => 'settings',
        request()->routeIs('admin.dues*') || $sectionKey === 'cashbook' => 'dues',
        request()->routeIs('admin.attendances.*') || $sectionKey === 'schedules' => 'schedules',
        request()->routeIs('admin.tournaments.*') || in_array($sectionKey, ['tournaments','team-registrations']) => 'tournaments',
        default => 'students',
    };
    $adminLinks = [
        ['home','Beranda','dashboard',route('admin.dashboard')],
        ['students','Siswa','users',route('admin.index','students')],
        ['schedules','Latihan','calendar',route('admin.index','schedules')],
        ['dues','Pembayaran','wallet',route('admin.dues')],
        ['tournaments','Turnamen','trophy',route('admin.index','tournaments')],
        ['settings','Pengaturan','settings',route('admin.settings')],
    ];
@endphp
<aside class="sidebar">
    <a href="{{ route('admin.dashboard') }}" class="brand">
        <img class="brand-mark" src="{{ asset('assets/admin/images/timore-crest.png') }}" alt="" width="48" height="48">
        <span><strong>Timore Soccer School</strong><small>Administrator</small></span>
    </a>
    <div class="admin-rail">
        <nav class="admin-nav" aria-label="Navigasi admin">
            @foreach($adminLinks as [$key,$label,$icon,$url])
                <a href="{{ $url }}" class="nav-item {{ $key === $activeMenu ? 'active' : '' }}" @if($activeMenu === $key) aria-current="page" @endif>
                    <x-admin.icon :name="$icon" /> {{ $label }}
                </a>
            @endforeach
        </nav>
        @include('partials.field-mark')
        @include('admin.layouts.account')
    </div>
</aside>

<nav class="admin-dock" aria-label="Navigasi admin">
    @foreach($adminLinks as [$key,$label,$icon,$url])
        @continue(in_array($key, ['tournaments','settings'], true))
        <a href="{{ $url }}" aria-label="{{ $label }}" @if($activeMenu === $key) aria-current="page" @endif>
            <x-admin.icon :name="$icon" /> {{ $key === 'dues' ? 'Bayar' : $label }}
        </a>
    @endforeach
    <button type="button" id="navigation-launcher" aria-haspopup="dialog" aria-expanded="false" aria-controls="navigation-drawer"
        @if(in_array($activeMenu, ['tournaments','settings'], true)) class="active" @endif>
        <x-admin.icon name="menu" /> Lainnya
    </button>
</nav>
<dialog class="navigation-drawer" id="navigation-drawer" aria-label="Menu lainnya">
    <div class="drawer-inner">
        <form method="dialog" class="drawer-close">
            <strong>Menu lainnya</strong>
            <button class="btn" autofocus aria-label="Tutup menu">&times;</button>
        </form>
        <nav class="admin-nav" aria-label="Menu lainnya">
            @foreach($adminLinks as [$key,$label,$icon,$url])
                @continue(!in_array($key, ['tournaments','settings'], true))
                <a href="{{ $url }}" class="nav-item {{ $key === $activeMenu ? 'active' : '' }}" @if($activeMenu === $key) aria-current="page" @endif>
                    <x-admin.icon :name="$icon" /> {{ $label }}
                </a>
            @endforeach
        </nav>
        @include('admin.layouts.account')
    </div>
</dialog>
