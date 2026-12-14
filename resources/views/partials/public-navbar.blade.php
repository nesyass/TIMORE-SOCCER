{{-- Navbar bersama untuk halaman-halaman publik (list & detail). $activeNav = jadwal|turnamen|pelatih|prestasi|'' --}}
@php($navItems = [
    ['beranda', 'Beranda', url('/#beranda')],
    ['jadwal', 'Jadwal Latihan', route('public.schedules')],
    ['turnamen', 'Turnamen', route('public.tournaments')],
    ['pelatih', 'Profil Pelatih', route('public.coaches')],
    ['prestasi', 'Prestasi SSB', route('public.achievements')],
])
<header class="sticky top-0 z-50 bg-dark-bg/95 backdrop-blur-md border-b border-dark-border/70">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-2 sm:gap-3">

        <!-- Brand Logo -->
        <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-2.5 min-w-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white p-1 flex items-center justify-center shadow-md overflow-hidden shrink-0">
                <img
                    src="{{ asset('assets/admin/images/timore-crest.png') }}"
                    alt="Logo Timore Soccer School"
                    class="w-full h-full object-contain"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >
                <div class="hidden w-full h-full rounded-lg bg-neutral-900 border border-gold items-center justify-center text-gold font-display font-extrabold text-xs">
                    TSS
                </div>
            </div>
            <div class="site-header-brand-name leading-tight min-w-0">
                <span class="block font-display font-extrabold text-[13px] sm:text-base xl:text-lg tracking-wide text-white uppercase truncate">
                    TIMORE SOCCER SCHOOL
                </span>
                <span class="hidden sm:block text-[8px] sm:text-[9px] font-semibold tracking-[0.1em] text-gold uppercase truncate">
                    PUSAT PEMBINAAN SEPAKBOLA UNGGUL
                </span>
            </div>
        </a>

        <!-- Desktop Navigation Links -->
        <nav class="hidden lg:flex items-center gap-4 xl:gap-6 text-[11px] xl:text-[13px] font-medium whitespace-nowrap">
            @foreach ($navItems as [$key, $label, $url])
                <a href="{{ $url }}" @class(['relative py-1 transition whitespace-nowrap', 'text-gold font-semibold' => $activeNav === $key, 'text-gray-300 hover:text-white' => $activeNav !== $key])>
                    {{ $label }}
                    @if ($activeNav === $key)<span class="absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>@endif
                </a>
            @endforeach
        </nav>

        <!-- Right Actions -->
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('login') }}" title="Masuk ke Akun" aria-label="Masuk ke Akun" class="site-button site-button--icon shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </a>
            @include('partials.site-theme-toggle')
            <button type="button" id="mobileMenuBtn" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobileMenu" class="site-button site-button--icon lg:hidden">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile Dropdown Navigation -->
    <div id="mobileMenu" class="hidden lg:hidden bg-dark-surface border-t border-dark-border px-4 py-4 space-y-2.5 text-sm">
        @foreach ($navItems as [$key, $label, $url])
            <a href="{{ $url }}" @class(['block py-1.5', 'text-gold font-semibold' => $activeNav === $key, 'text-gray-300 hover:text-gold' => $activeNav !== $key])>{{ $label }}</a>
        @endforeach
        <a href="{{ route('login') }}" class="block py-1.5 text-gray-300 hover:text-gold">Portal Siswa</a>
    </div>
</header>
