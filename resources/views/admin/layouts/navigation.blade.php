<a href="{{ route('admin.dashboard') }}" class="brand">
    <img class="brand-mark" src="{{ asset('assets/admin/images/timore-crest.png') }}" alt="" width="48" height="48">
    <span><strong>Timore Soccer School</strong><small>Administrator</small></span>
</a>
<nav class="admin-nav" aria-label="Navigasi admin">
    <a class="nav-item {{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard*')) aria-current="page" @endif><x-admin.icon name="dashboard" /> Dashboard</a>
    @php
        $groups = [
            ['Pendaftaran', 'file-plus', ['registrations' => 'Pendaftaran siswa']],
            ['Data Siswa', 'student-card', ['students' => 'Data Siswa']],
            ['Pelatih & Pengurus', 'users', ['coaches' => 'Pelatih & Pengurus']],
            ['Jadwal Rutin', 'calendar', ['schedules' => 'Jadwal rutin']],
            ['Presensi Latihan', 'clipboard-check', ['attendances' => 'Presensi Latihan']],
            ['Turnamen TSS', 'trophy', ['tournaments' => 'Turnamen TSS']],
            ['Prestasi', 'award', ['achievements' => 'Prestasi']],
            ['Sertifikat', 'certificate', ['certificates' => 'Daftar sertifikat']],
            ['Keuangan', 'wallet', ['cashbook' => 'Buku kas', 'dues' => 'Iuran siswa']],
        ];
        $current = match (true) {
            request()->routeIs('admin.registrations.payment-settings', 'admin.registrations.payment-instructions') => 'registrations',
            request()->routeIs('admin.dues') => 'dues',
            request()->routeIs('admin.attendances.index') => 'attendances',
            request()->routeIs('admin.students.classes') => 'students',
            request()->routeIs('admin.certificates.overview', 'admin.tournaments.certificates.*') => 'certificates',
            request()->routeIs('admin.tournaments.show') => 'tournaments',
            default => request()->route('section'),
        };
    @endphp
    @foreach ($groups as [$group, $icon, $links])
        @if (count($links) === 1)
            @php($slug = array_key_first($links))
            @php($url = match ($slug) { 'attendances' => route('admin.attendances.index'), 'certificates' => route('admin.certificates.overview'), default => route('admin.index', $slug) })
            <a href="{{ $url }}" class="nav-item {{ $current === $slug ? 'active' : '' }}" @if($current === $slug) aria-current="page" @endif><x-admin.icon :name="$icon" /> {{ $group }}</a>
        @else
            <details @if(isset($links[$current])) open @endif>
                <summary class="nav-item"><x-admin.icon :name="$icon" /> {{ $group }} <x-admin.icon name="chevron" class="nav-caret" /></summary>
                <div class="nav-submenu">
                    @foreach ($links as $slug => $label)
                        <a href="{{ route('admin.index', $slug) }}" class="nav-item {{ $current === $slug ? 'active' : '' }}" @if($current === $slug) aria-current="page" @endif><x-admin.icon :name="$slug === 'cashbook' ? 'ledger' : 'receipt'" /> {{ $label }}</a>
                    @endforeach
                </div>
            </details>
        @endif
    @endforeach
    <a class="nav-item {{ request()->routeIs('admin.home-hero.*') ? 'active' : '' }}" href="{{ route('admin.home-hero.edit') }}" @if(request()->routeIs('admin.home-hero.*')) aria-current="page" @endif><x-admin.icon name="image" /> Hero Beranda</a>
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
