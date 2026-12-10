@php
    $rupiah = fn ($amount) => 'Rp '.\Illuminate\Support\Number::format((float) $amount, maxPrecision: 2, locale: 'id');
    $hasPhoto = is_string(data_get($student->payload, 'photo')) && str_starts_with(data_get($student->payload, 'photo'), 'student-photos/');
    $initials = collect(preg_split('/\s+/u', trim($student->title)) ?: ['TS'])->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $birthDateValue = data_get($student->payload, 'birth_date');
    $birthDateLabel = $birthDateValue ? \Illuminate\Support\Carbon::parse($birthDateValue)->locale('id')->translatedFormat('d F Y') : null;
    $addressValue = data_get($student->payload, 'address');
    $attendanceRate = $attendanceSummary['total'] > 0
        ? (int) round(($attendanceSummary['present'] / $attendanceSummary['total']) * 100)
        : null;
    $unpaidActionCount = $unpaidDues->count();
    $portalTabs = [
        ['id' => 'dashboard', 'label' => 'Dashboard'],
        ['id' => 'profil', 'label' => 'Profil Siswa'],
        ['id' => 'jadwal', 'label' => 'Jadwal Latihan'],
        ['id' => 'pembayaran', 'label' => 'Pembayaran Bulanan', 'badge' => $unpaidActionCount > 0 ? $unpaidActionCount : null],
        ['id' => 'absensi', 'label' => 'Absensi Latihan'],
        ['id' => 'turnamen', 'label' => 'Turnamen'],
        ['id' => 'sertifikat', 'label' => 'Sertifikat'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal Siswa - Timore Soccer School</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Barlow Condensed', 'sans-serif'],
                    },
                    colors: {
                        dark: {
                            bg: '#0B0E14',
                            surface: '#13161F',
                            card: '#161922',
                            input: '#1E222B',
                            border: '#262B3A',
                        },
                        gold: {
                            DEFAULT: '#F6B926',
                            hover: '#E0A415',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="bg-dark-bg text-white font-sans antialiased min-h-screen flex flex-col overflow-x-hidden selection:bg-gold selection:text-black">

    <!-- Top Header -->
    <header class="sticky top-0 z-40 bg-dark-bg/95 backdrop-blur-md border-b border-dark-border/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white p-1 flex items-center justify-center shadow-md shrink-0 overflow-hidden">
                    <img src="{{ asset('assets/admin/images/timore-crest.png') }}" alt="Logo Timore Soccer School" class="w-full h-full object-contain">
                </div>
                <div class="leading-tight min-w-0">
                    <span class="block font-display font-extrabold text-base sm:text-lg tracking-wide text-white uppercase truncate">TIMORE SOCCER SCHOOL</span>
                    <span class="hidden sm:block text-[10px] font-semibold tracking-[0.12em] text-gold uppercase truncate">PORTAL SISWA &amp; WALI</span>
                </div>
            </a>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <div class="hidden lg:flex items-center gap-2.5 bg-dark-card border border-dark-border rounded-lg px-3 py-1.5">
                    @if ($hasPhoto)
                        <img src="{{ route('portal.photo') }}" alt="{{ $student->title }}" class="w-6 h-6 rounded-full object-cover object-top">
                    @else
                        <span class="w-6 h-6 rounded-full bg-gold/20 text-gold text-[10px] font-bold flex items-center justify-center">{{ $initials }}</span>
                    @endif
                    <div class="leading-tight">
                        <span class="block text-xs font-semibold text-white">{{ $student->title }}</span>
                        <span class="block text-[10px] text-gold font-medium">{{ $ageGroup ?? 'Umum' }} &bull; {{ $account->username }}</span>
                    </div>
                </div>
                <button type="button" id="portalMobileMenuBtn" aria-label="Buka menu portal" aria-expanded="false" aria-controls="portalMobileMenu" class="lg:hidden w-10 h-10 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-gray-300 hover:text-gold flex items-center justify-center transition cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Desktop Portal Feature Tab Navigation -->
        <div class="hidden lg:block border-t border-dark-border/60 bg-dark-surface/80">
            <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-2 py-2.5" aria-label="Menu Portal Siswa">
                @foreach ($portalTabs as $tabItem)
                    @php $isCurrent = $activeTab === $tabItem['id']; @endphp
                    <a
                        href="{{ route('portal.index', ['tab' => $tabItem['id']]) }}"
                        data-tab-link="{{ $tabItem['id'] }}"
                        class="whitespace-nowrap inline-flex items-center gap-2 px-3.5 py-2 min-h-[40px] rounded-lg text-xs font-semibold transition border {{ $isCurrent ? 'bg-gold text-neutral-950 border-gold font-bold shadow-[0_2px_12px_rgba(246,185,38,0.22)]' : 'bg-dark-card/70 text-gray-300 border-dark-border hover:border-gold/50 hover:text-gold' }}"
                    >
                        <span>{{ $tabItem['label'] }}</span>
                        @if (!empty($tabItem['badge']))
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold {{ $isCurrent ? 'bg-neutral-950/20 text-neutral-950' : 'bg-amber-500/20 text-gold' }}">
                                {{ $tabItem['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
                <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                    @csrf
                    <button type="submit" class="whitespace-nowrap px-3.5 py-2 min-h-[40px] rounded-lg bg-dark-card border border-dark-border hover:border-gold text-xs font-semibold text-gray-200 hover:text-gold transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </nav>
        </div>

    </header>

    <!-- Mobile Slide-Over Side Drawer Backdrop -->
    <div id="portalMobileBackdrop" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-300 lg:hidden" aria-hidden="true"></div>

    <!-- Mobile Slide-Over Side Drawer -->
    <aside id="portalMobileMenu" aria-label="Menu Navigasi Portal" class="fixed inset-y-0 right-0 z-50 w-72 max-w-[85vw] bg-dark-surface border-l border-dark-border shadow-2xl transform translate-x-full transition-transform duration-300 ease-out flex flex-col lg:hidden">
        <div class="h-16 px-4 border-b border-dark-border flex items-center justify-between gap-3 shrink-0">
            <span class="font-display font-extrabold text-base tracking-wider text-white uppercase">MENU PORTAL SISWA</span>
            <button type="button" id="portalMobileCloseBtn" aria-label="Tutup menu portal" class="w-9 h-9 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-gray-300 hover:text-gold flex items-center justify-center transition cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="p-4 border-b border-dark-border/60 shrink-0">
            <div class="flex items-center gap-3">
                @if ($hasPhoto)
                    <img src="{{ route('portal.photo') }}" alt="{{ $student->title }}" class="w-10 h-10 rounded-full object-cover object-top border border-gold/40 shrink-0">
                @else
                    <span class="w-10 h-10 rounded-full bg-gold/20 text-gold text-xs font-bold flex items-center justify-center shrink-0">{{ $initials }}</span>
                @endif
                <div class="min-w-0">
                    <p class="text-xs font-bold text-white truncate">{{ $student->title }}</p>
                    <p class="text-[11px] text-gold font-medium truncate">{{ $ageGroup ?? 'Umum' }} &bull; {{ $account->username }}</p>
                </div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto p-4 space-y-2">
            @foreach ($portalTabs as $tabItem)
                @php $isCurrent = $activeTab === $tabItem['id']; @endphp
                <a
                    href="{{ route('portal.index', ['tab' => $tabItem['id']]) }}"
                    data-tab-link="{{ $tabItem['id'] }}"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 min-h-[42px] rounded-xl text-xs font-semibold transition border {{ $isCurrent ? 'bg-gold text-neutral-950 border-gold font-bold shadow-[0_2px_12px_rgba(246,185,38,0.22)]' : 'bg-dark-card/70 text-gray-300 border-dark-border hover:border-gold/50 hover:text-gold' }}"
                >
                    <span>{{ $tabItem['label'] }}</span>
                    @if (!empty($tabItem['badge']))
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $isCurrent ? 'bg-neutral-950/20 text-neutral-950' : 'bg-amber-500/20 text-gold' }}">
                            {{ $tabItem['badge'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="p-4 border-t border-dark-border/70 shrink-0">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full py-2.5 rounded-xl bg-dark-card border border-dark-border hover:border-gold text-xs font-semibold text-gray-200 hover:text-gold transition cursor-pointer">
                    Keluar dari Akun
                </button>
            </form>
        </div>
    </aside>

    <main class="w-full flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-8 space-y-5 sm:space-y-6">

        @if (session('success'))
            <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-xs sm:text-sm text-emerald-400">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-red-500/10 border border-red-500/30 px-4 py-3 text-xs sm:text-sm text-red-400">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Password Update Banner -->
        @if ($account->must_change_password)
            <section class="bg-amber-500/10 border border-gold/40 rounded-2xl p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="font-display font-extrabold text-xl tracking-wide text-gold uppercase">
                            GANTI KATA SANDI SEMENTARA
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-300 mt-1">
                            Anda masih menggunakan kata sandi sementara dari admin. Demi keamanan akun, segera buat kata sandi baru minimal 8 karakter.
                        </p>
                    </div>
                    <button type="button" data-switch-tab="profil" class="whitespace-nowrap px-4 py-2 rounded-lg bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-xs tracking-wider uppercase transition cursor-pointer shrink-0">
                        Buka Pengaturan Sandi
                    </button>
                </div>
                <form method="POST" action="{{ route('portal.password') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    @csrf
                    <div>
                        <label for="banner_current_password" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Kata Sandi Saat Ini</label>
                        <input id="banner_current_password" type="password" name="current_password" required class="w-full bg-dark-input border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-gold">
                    </div>
                    <div>
                        <label for="banner_password" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Kata Sandi Baru</label>
                        <input id="banner_password" type="password" name="password" required minlength="8" class="w-full bg-dark-input border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-gold">
                    </div>
                    <div>
                        <label for="banner_password_confirmation" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Konfirmasi Sandi Baru</label>
                        <input id="banner_password_confirmation" type="password" name="password_confirmation" required minlength="8" class="w-full bg-dark-input border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-gold">
                    </div>
                    <div class="sm:col-span-3 flex justify-end">
                        <button type="submit" class="bg-gold hover:bg-gold-hover text-black font-display font-extrabold text-xs sm:text-sm tracking-wider uppercase px-5 py-2.5 rounded-lg transition cursor-pointer">
                            Simpan Kata Sandi Baru
                        </button>
                    </div>
                </form>
            </section>
        @endif

<!-- =========================================================
             TAB 1: DASHBOARD RINGKASAN SISWA
        ========================================================== -->
        <div data-tab-panel="dashboard" data-live="portal-dashboard" class="{{ $activeTab === 'dashboard' ? '' : 'hidden' }} space-y-6">
            <!-- Greeting & Identity Card -->
            <section class="relative overflow-hidden bg-dark-surface border border-dark-border rounded-2xl p-6 sm:p-8 shadow-xl">
                <div class="pointer-events-none absolute -top-24 -right-24 w-64 h-64 rounded-full bg-gold/5 blur-3xl"></div>

                <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="flex items-center gap-4 sm:gap-5">
                        <button type="button" data-switch-tab="profil" title="Unggah atau ubah foto profil" class="relative group shrink-0 cursor-pointer">
                            @if ($hasPhoto)
                                <img src="{{ route('portal.photo') }}" alt="{{ $student->title }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover object-top border-2 border-gold/40 group-hover:border-gold bg-dark-card transition">
                            @else
                                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-dark-card border-2 border-gold/40 group-hover:border-gold text-gold font-display font-extrabold text-2xl sm:text-3xl flex items-center justify-center transition">
                                    {{ $initials }}
                                </div>
                            @endif
                            <span class="absolute -bottom-1.5 -right-1.5 w-7 h-7 rounded-full bg-gold text-neutral-950 flex items-center justify-center shadow-md ring-2 ring-dark-surface group-hover:scale-105 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                            </span>
                        </button>

                        <div class="min-w-0">
                            <div class="inline-flex items-center gap-2 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-[11px] font-bold tracking-wider px-3 py-1 rounded-full mb-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                <span>KEANGGOTAAN AKTIF</span>
                            </div>
                            <h1 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase leading-none">
                                {{ $student->title }}
                            </h1>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs sm:text-sm text-gray-400 mt-2">
                                <span class="px-2 py-0.5 rounded bg-dark-card border border-dark-border text-gold font-mono text-xs font-semibold">
                                    {{ $account->username }}
                                </span>
                                @if ($ageGroup)
                                    <span>&bull;</span>
                                    <span class="text-white font-semibold">{{ $ageGroup }}</span>
                                @endif
                                @if ($student->date)
                                    <span>&bull;</span>
                                    <span>Bergabung {{ $student->date->locale('id')->translatedFormat('d M Y') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 shrink-0">
                        <div class="bg-dark-card border border-dark-border hover:border-gold/40 rounded-xl px-4 py-3.5 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] text-gray-400">Kelompok</span>
                                <span class="w-6 h-6 rounded-lg bg-gold/10 text-gold flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </span>
                            </div>
                            <strong class="block font-display text-2xl text-gold mt-1.5 leading-none">{{ $ageGroup ?: ($student->subtitle ?: 'Umum') }}</strong>
                        </div>

                        <div class="bg-dark-card border {{ $unpaidActionCount > 0 ? 'border-amber-500/40' : 'border-dark-border' }} hover:border-gold/40 rounded-xl px-4 py-3.5 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] text-gray-400">Tagihan Aktif</span>
                                <span class="w-6 h-6 rounded-lg {{ $unpaidActionCount > 0 ? 'bg-amber-500/15 text-gold' : 'bg-dark-input text-gray-400' }} flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                </span>
                            </div>
                            <strong class="block font-display text-2xl {{ $unpaidActionCount > 0 ? 'text-gold' : 'text-white' }} mt-1.5 leading-none">{{ $unpaidActionCount }}</strong>
                        </div>

                        <div class="bg-dark-card border border-dark-border hover:border-emerald-500/40 rounded-xl px-4 py-3.5 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] text-gray-400">Hadir Latihan</span>
                                <span class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </span>
                            </div>
                            <strong class="block font-display text-2xl text-emerald-400 mt-1.5 leading-none">{{ $attendanceSummary['present'] }}</strong>
                        </div>

                        <div class="bg-dark-card border border-dark-border hover:border-gold/40 rounded-xl px-4 py-3.5 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] text-gray-400">Sertifikat</span>
                                <span class="w-6 h-6 rounded-lg bg-gold/10 text-gold flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                                </span>
                            </div>
                            <strong class="block font-display text-2xl text-white mt-1.5 leading-none">{{ $certificates->count() }}</strong>
                        </div>
                    </div>
                </div>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left Column: Schedules & Quick Links -->
                <div class="lg:col-span-7 space-y-6">
                    <!-- Jadwal Latihan Sesuai Umur -->
                    <section class="bg-dark-surface border border-dark-border rounded-2xl p-6">
                        <div class="flex flex-wrap items-start sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-dark-border/70">
                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl bg-gold/10 border border-gold/30 text-gold flex items-center justify-center shrink-0 mt-0.5">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </span>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase leading-none">
                                            JADWAL LATIHAN SAYA (WIT)
                                        </h2>
                                        @if ($ageGroup)
                                            <span class="bg-gold/15 border border-gold/40 text-gold text-[10px] font-bold tracking-wider uppercase px-2.5 py-0.5 rounded">
                                                {{ $ageGroup }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-400 mt-1.5">
                                        {{ $ageGroup ? "Menampilkan jadwal latihan rutin khusus kelompok usia {$ageGroup}." : 'Jadwal latihan rutin Timore Soccer School.' }}
                                    </p>
                                </div>
                            </div>
                            <button type="button" data-switch-tab="jadwal" class="px-3 py-1.5 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-xs font-semibold text-gold hover:text-gold-hover transition cursor-pointer shrink-0">
                                Semua Jadwal &rarr;
                            </button>
                        </div>

                        @if ($matchingScheduleChanges->isNotEmpty())
                            <div class="mb-4 rounded-xl bg-amber-500/10 border border-amber-500/30 p-4 space-y-2">
                                <p class="text-[11px] font-bold tracking-wider text-gold uppercase">Penyesuaian Jadwal Kelompok {{ $ageGroup ?? 'Anda' }}</p>
                                @foreach ($matchingScheduleChanges as $change)
                                    <div class="text-xs text-gray-200 flex items-center justify-between gap-3">
                                        <span><strong class="text-white">{{ $change->title }}</strong> &mdash; {{ $change->subtitle }}</span>
                                        <span class="text-gold shrink-0">{{ $change->date?->locale('id')->translatedFormat('d M Y') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="space-y-3">
                            @forelse ($matchingSchedules as $schedule)
                                <div class="group relative bg-dark-card border border-dark-border hover:border-gold/40 rounded-xl p-4 pl-5 flex items-center justify-between gap-4 transition">
                                    <span class="absolute left-0 top-3 bottom-3 w-1 rounded-r bg-gold/60 group-hover:bg-gold transition"></span>
                                    <div class="min-w-0">
                                        <h3 class="font-bold text-sm text-white group-hover:text-gold transition truncate">{{ $schedule->title }}</h3>
                                        @php $slot = $schedule->scheduleSlot(); @endphp
                                        <p class="text-xs text-gold mt-1 flex items-center gap-1.5">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>{{ collect([$slot['day'] ? ucfirst($slot['day']) : null, $slot['time'], $slot['location']])->filter()->join(' • ') ?: $schedule->subtitle }}</span>
                                        </p>
                                    </div>
                                    <span class="bg-gold/10 border border-gold/30 text-gold text-[10px] font-bold uppercase px-2.5 py-1 rounded shrink-0">
                                        {{ $ageGroup ?: 'Rutin' }}
                                    </span>
                                </div>
                            @empty
                                <div class="bg-dark-card/60 border border-dashed border-dark-border rounded-xl p-5 text-center">
                                    <p class="text-xs text-gray-400">Belum ada jadwal khusus kelompok {{ $ageGroup }} yang tercatat.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>

                    <!-- Akses Cepat Fitur Portal -->
                    <section class="bg-dark-surface border border-dark-border rounded-2xl p-6">
                        <div class="mb-4">
                            <h2 class="font-display font-extrabold text-xl tracking-wide text-white uppercase leading-none">
                                AKSES CEPAT PORTAL
                            </h2>
                            <p class="text-xs text-gray-400 mt-1">Pintasan langsung ke halaman profil, turnamen, dan sertifikat.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <button type="button" data-switch-tab="profil" class="group text-left bg-dark-card border border-dark-border hover:border-gold/50 rounded-xl p-3.5 transition cursor-pointer">
                                <span class="w-8 h-8 rounded-lg bg-gold/10 border border-gold/30 text-gold flex items-center justify-center mb-2.5">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </span>
                                <span class="block text-xs font-bold text-white group-hover:text-gold transition">Profil &amp; Foto</span>
                                <span class="block text-[11px] text-gray-400 mt-0.5">Kelola biodata siswa</span>
                            </button>

                            <button type="button" data-switch-tab="turnamen" class="group text-left bg-dark-card border border-dark-border hover:border-emerald-500/40 rounded-xl p-3.5 transition cursor-pointer">
                                <span class="w-8 h-8 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 flex items-center justify-center mb-2.5">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                                </span>
                                <span class="block text-xs font-bold text-white group-hover:text-emerald-400 transition">Turnamen</span>
                                <span class="block text-[11px] text-gray-400 mt-0.5">Agenda kejuaraan TSS</span>
                            </button>

                            <button type="button" data-switch-tab="sertifikat" class="group text-left bg-dark-card border border-dark-border hover:border-sky-500/40 rounded-xl p-3.5 transition cursor-pointer">
                                <span class="w-8 h-8 rounded-lg bg-sky-500/10 border border-sky-500/30 text-sky-300 flex items-center justify-center mb-2.5">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </span>
                                <span class="block text-xs font-bold text-white group-hover:text-sky-300 transition">Sertifikat</span>
                                <span class="block text-[11px] text-gray-400 mt-0.5">{{ $certificates->count() }} dokumen terbit</span>
                            </button>
                        </div>
                    </section>
                </div>

                <!-- Right Column: Payment Status, Attendance Snapshot -->
                <div class="lg:col-span-5 space-y-6">
                    <!-- Status Pembayaran Bulanan -->
                    <section class="bg-dark-surface border border-dark-border rounded-2xl p-6">
                        <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-dark-border/70">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-gold/10 border border-gold/30 text-gold flex items-center justify-center shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                </span>
                                <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase leading-none">
                                    STATUS PEMBAYARAN
                                </h2>
                            </div>
                            <button type="button" data-switch-tab="pembayaran" class="px-3 py-1.5 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-xs font-semibold text-gold hover:text-gold-hover transition cursor-pointer shrink-0">
                                Kelola Tagihan &rarr;
                            </button>
                        </div>

                        <div class="space-y-2.5">
                            @forelse ($dues->take(5) as $due)
                                @php $hasProof = (bool) data_get($due->payload, 'payment_receipt'); @endphp
                                <div class="bg-dark-card border border-dark-border rounded-xl p-3.5 flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold text-white">
                                            {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? $due->date?->locale('id')->translatedFormat('F Y') ?? 'Periode Iuran' }}
                                        </p>
                                        <p class="text-[11px] text-gray-400 mt-0.5">{{ $rupiah($due->amount) }}</p>
                                    </div>
                                    @if ($due->status === 'paid')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/15 border border-emerald-500/30 text-emerald-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                            <span>Lunas</span>
                                        </span>
                                    @elseif ($hasProof)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sky-500/15 border border-sky-500/30 text-sky-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-sky-300"></span>
                                            <span>Menunggu Verifikasi</span>
                                        </span>
                                    @else
                                        <button type="button" data-switch-tab="pembayaran" class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-500/15 border border-gold/30 text-gold hover:bg-amber-500/25 transition cursor-pointer">
                                            Unggah Bukti &rarr;
                                        </button>
                                    @endif
                                </div>
                            @empty
                                <div class="bg-dark-card/60 border border-dashed border-dark-border rounded-xl p-4 text-center">
                                    <p class="text-xs text-gray-400">Belum ada tagihan iuran tercatat.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>

                    <!-- Rekap Absensi Latihan -->
                    <section class="bg-dark-surface border border-dark-border rounded-2xl p-6 space-y-4">
                        <div class="flex items-center justify-between gap-3 pb-4 border-b border-dark-border/70">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 flex items-center justify-center shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                </span>
                                <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase leading-none">
                                    ABSENSI LATIHAN
                                </h2>
                            </div>
                            <button type="button" data-switch-tab="absensi" class="px-3 py-1.5 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-xs font-semibold text-gold hover:text-gold-hover transition cursor-pointer shrink-0">
                                Detail Absensi &rarr;
                            </button>
                        </div>

                        <div class="bg-dark-card border border-dark-border rounded-xl px-4 py-3">
                            <div class="flex items-center justify-between text-[11px] mb-1.5">
                                <span class="text-gray-400">Tingkat Kehadiran ({{ $attendanceSummary['total'] }} Sesi)</span>
                                <span class="font-bold {{ $attendanceRate !== null ? 'text-emerald-400' : 'text-gray-400' }}">
                                    {{ $attendanceRate !== null ? $attendanceRate.'%' : '0%' }}
                                </span>
                            </div>
                            <div class="w-full h-1.5 bg-dark-input rounded-full overflow-hidden">
                                <div class="h-full bg-emerald-400 rounded-full transition-all duration-300" style="width: {{ $attendanceRate ?? 0 }}%"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 text-center">
                            <div class="bg-dark-card border border-emerald-500/30 rounded-xl p-3">
                                <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase text-emerald-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                    <span>Hadir</span>
                                </span>
                                <strong class="block font-display text-2xl text-emerald-400 mt-0.5">{{ $attendanceSummary['present'] }}</strong>
                            </div>
                            <div class="bg-dark-card border border-gold/30 rounded-xl p-3">
                                <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase text-gold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gold"></span>
                                    <span>Izin</span>
                                </span>
                                <strong class="block font-display text-2xl text-gold mt-0.5">{{ $attendanceSummary['excused'] }}</strong>
                            </div>
                            <div class="bg-dark-card border border-sky-500/30 rounded-xl p-3">
                                <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase text-sky-300">
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-300"></span>
                                    <span>Sakit</span>
                                </span>
                                <strong class="block font-display text-2xl text-sky-300 mt-0.5">{{ $attendanceSummary['sick'] }}</strong>
                            </div>
                            <div class="bg-dark-card border border-red-500/30 rounded-xl p-3">
                                <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase text-red-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span>
                                    <span>Alpa</span>
                                </span>
                                <strong class="block font-display text-2xl text-red-400 mt-0.5">{{ $attendanceSummary['absent'] }}</strong>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        <!-- =========================================================
             TAB 2: PROFIL SISWA
        ========================================================== -->
        <div data-tab-panel="profil" class="{{ $activeTab === 'profil' ? '' : 'hidden' }} grid grid-cols-1 lg:grid-cols-12 gap-6">
            <section class="lg:col-span-5 bg-dark-surface border border-dark-border rounded-2xl p-6 space-y-5">
                <div class="flex items-center gap-4">
                    <form method="POST" action="{{ route('portal.profile.update') }}" enctype="multipart/form-data" class="relative shrink-0">
                        @csrf
                        <label for="quick_profile_photo" title="Klik untuk unggah foto profil" class="block relative cursor-pointer group">
                            @if ($hasPhoto)
                                <img src="{{ route('portal.photo') }}" alt="{{ $student->title }}" class="w-20 h-20 rounded-2xl object-cover object-top border border-gold/40 bg-dark-card">
                            @else
                                <div class="w-20 h-20 rounded-2xl bg-dark-card border border-gold/40 text-gold font-display font-extrabold text-3xl flex items-center justify-center">
                                    {{ $initials }}
                                </div>
                            @endif
                            <span class="absolute -bottom-1.5 -right-1.5 w-7 h-7 rounded-full bg-gold hover:bg-gold-hover text-neutral-950 flex items-center justify-center shadow-md transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                            </span>
                        </label>
                        <input id="quick_profile_photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only" onchange="if (this.files && this.files[0]) this.form.submit();">
                    </form>
                    <div class="min-w-0">
                        <span class="inline-block bg-gold/15 border border-gold/40 text-gold text-[10px] font-bold uppercase px-2.5 py-0.5 rounded">{{ $ageGroup ?? 'Siswa Aktif' }}</span>
                        <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase mt-1 truncate">{{ $student->title }}</h2>
                        <div class="flex flex-wrap items-center gap-2 mt-0.5">
                            <p class="text-xs text-gray-400 font-mono">{{ $account->username }}</p>
                            <label for="quick_profile_photo" class="text-[11px] font-semibold text-gold hover:underline cursor-pointer">
                                &bull; {{ $hasPhoto ? 'Ganti Foto' : 'Unggah Foto' }}
                            </label>
                        </div>
                    </div>
                </div>

                <dl class="space-y-3 text-xs pt-2 border-t border-dark-border/70">
                    <div class="flex flex-col sm:flex-row sm:justify-between gap-1 sm:gap-4 border-b border-dark-border/60 pb-2.5">
                        <dt class="text-gray-400">Nama Lengkap</dt>
                        <dd class="text-white font-semibold sm:text-right">{{ $student->title }}</dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:justify-between gap-1 sm:gap-4 border-b border-dark-border/60 pb-2.5">
                        <dt class="text-gray-400">Kelompok Usia</dt>
                        <dd class="text-gold font-semibold sm:text-right">{{ $ageGroup ?: ($student->subtitle ?: '—') }}</dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:justify-between gap-1 sm:gap-4 border-b border-dark-border/60 pb-2.5">
                        <dt class="text-gray-400">Tanggal Lahir</dt>
                        <dd class="text-white sm:text-right">{{ $birthDateLabel ?: 'Belum dilengkapi' }}</dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:justify-between gap-1 sm:gap-4 border-b border-dark-border/60 pb-2.5">
                        <dt class="text-gray-400">Alamat</dt>
                        <dd class="text-white sm:text-right sm:max-w-[60%] break-words">{{ $addressValue ?: 'Belum dilengkapi' }}</dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:justify-between gap-1 sm:gap-4 border-b border-dark-border/60 pb-2.5">
                        <dt class="text-gray-400">WhatsApp Wali/Siswa</dt>
                        <dd class="text-white sm:text-right">{{ data_get($student->payload, 'whatsapp') ?: '—' }}</dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:justify-between gap-1 sm:gap-4">
                        <dt class="text-gray-400">Tanggal Bergabung</dt>
                        <dd class="text-white sm:text-right">{{ $student->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</dd>
                    </div>
                </dl>
            </section>

            <div class="lg:col-span-7 space-y-6">
                <!-- Update Profil & Foto -->
                <section class="bg-dark-surface border border-dark-border rounded-2xl p-5 sm:p-6">
                    <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase mb-1">
                        PERBARUI DATA &amp; FOTO SISWA
                    </h2>
                    <p class="text-xs text-gray-400 mb-5">Lengkapi foto profil, tanggal lahir, alamat rumah, dan nomor WhatsApp aktif.</p>

                    <form method="POST" action="{{ route('portal.profile.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @csrf
                        <div>
                            <label for="profile_birth_date" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">TANGGAL LAHIR</label>
                            <input id="profile_birth_date" type="date" name="birth_date" value="{{ old('birth_date', $birthDateValue) }}" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-base sm:text-sm text-gray-200 focus:outline-none focus:border-gold [color-scheme:dark]">
                        </div>
                        <div>
                            <label for="profile_whatsapp" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">NOMOR WHATSAPP AKTIF</label>
                            <input id="profile_whatsapp" type="tel" name="whatsapp" value="{{ old('whatsapp', data_get($student->payload, 'whatsapp')) }}" maxlength="22" placeholder="0812-xxxx-xxxx" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-base sm:text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="profile_address" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">ALAMAT LENGKAP</label>
                            <textarea id="profile_address" name="address" rows="2" maxlength="500" placeholder="Alamat domisili siswa saat ini" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-base sm:text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">{{ old('address', $addressValue) }}</textarea>
                        </div>
                        <div class="sm:col-span-2 min-w-0">
                            <label for="profile_photo" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">FOTO PROFIL SISWA (JPG/PNG/WEBP, MAKS 2 MB)</label>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-3.5 bg-dark-input/60 border border-dark-border rounded-xl p-3.5">
                                <div class="w-16 h-16 rounded-xl overflow-hidden bg-dark-card border border-dark-border flex items-center justify-center shrink-0">
                                    <img
                                        id="profilePhotoPreviewImg"
                                        src="{{ $hasPhoto ? route('portal.photo') : '' }}"
                                        alt="Pratinjau foto siswa"
                                        class="w-full h-full object-cover object-top {{ $hasPhoto ? '' : 'hidden' }}"
                                    >
                                    <span id="profilePhotoPreviewInitials" class="font-display font-extrabold text-xl text-gold {{ $hasPhoto ? 'hidden' : '' }}">
                                        {{ $initials }}
                                    </span>
                                </div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <input id="profile_photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="w-full max-w-full bg-dark-input border border-dark-border rounded-lg px-3 py-2 text-xs text-gray-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:bg-gold/15 file:text-gold file:font-semibold hover:file:bg-gold/25 cursor-pointer">
                                    <p class="text-[11px] text-gray-400">Pilih foto wajah/setengah badan siswa yang jelas. Pratinjau tampil otomatis sebelum disimpan.</p>
                                </div>
                            </div>
                            @if ($hasPhoto)
                                <label class="inline-flex items-center gap-2 text-xs text-gray-400 mt-2">
                                    <input type="checkbox" name="remove_photo" value="1" class="rounded bg-dark-input border-dark-border">
                                    <span>Hapus foto profil saat menyimpan</span>
                                </label>
                            @endif
                        </div>
                        <div class="sm:col-span-2 flex justify-end">
                            <button type="submit" class="w-full sm:w-auto min-h-[44px] bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-xs sm:text-sm tracking-wider uppercase px-6 py-3 rounded-lg transition cursor-pointer">
                                SIMPAN PROFIL SISWA
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Ganti Kata Sandi -->
                <section class="bg-dark-surface border border-dark-border rounded-2xl p-5 sm:p-6">
                    <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase mb-1">
                        KEAMANAN KATA SANDI
                    </h2>
                    <p class="text-xs text-gray-400 mb-4">Ganti kata sandi login Portal Siswa secara berkala.</p>
                    <form method="POST" action="{{ route('portal.password') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        @csrf
                        <div>
                            <label for="current_password" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Sandi Saat Ini</label>
                            <input id="current_password" type="password" name="current_password" required class="w-full bg-dark-input border border-dark-border rounded-lg px-3 py-2.5 text-base sm:text-sm text-white focus:outline-none focus:border-gold">
                        </div>
                        <div>
                            <label for="password" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Sandi Baru (min 8)</label>
                            <input id="password" type="password" name="password" required minlength="8" class="w-full bg-dark-input border border-dark-border rounded-lg px-3 py-2.5 text-base sm:text-sm text-white focus:outline-none focus:border-gold">
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Konfirmasi Sandi</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="w-full bg-dark-input border border-dark-border rounded-lg px-3 py-2.5 text-base sm:text-sm text-white focus:outline-none focus:border-gold">
                        </div>
                        <div class="sm:col-span-3 flex justify-end">
                            <button type="submit" class="w-full sm:w-auto min-h-[42px] bg-dark-card border border-gold/50 hover:bg-gold hover:text-neutral-950 text-gold font-display font-extrabold text-xs tracking-wider uppercase px-5 py-2.5 rounded-lg transition cursor-pointer">
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>

        <!-- =========================================================
             TAB 3: JADWAL LATIHAN SESUAI KELOMPOK USIA
        ========================================================== -->
        <div data-tab-panel="jadwal" data-live="portal-jadwal" class="{{ $activeTab === 'jadwal' ? '' : 'hidden' }} space-y-6">
            <section class="bg-dark-surface border border-dark-border rounded-2xl p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h2 class="font-display font-extrabold text-2xl sm:text-3xl tracking-wide text-white uppercase">
                                JADWAL LATIHAN {{ $ageGroup ? 'KELOMPOK '.$ageGroup : 'TIMORE' }} (WIT)
                            </h2>
                            @if ($ageGroup)
                                <span class="bg-gold/15 border border-gold/40 text-gold text-[10px] font-bold tracking-wider uppercase px-2.5 py-0.5 rounded">
                                    Sesuai Kelompok Usia Anda
                                </span>
                            @endif
                        </div>
                        <p class="text-xs sm:text-sm text-gray-400 mt-1">
                            Jadwal latihan rutin mingguan dan penyesuaian sesi lapangan untuk kelompok usia {{ $ageGroup ?? 'Anda' }}.
                        </p>
                    </div>
                    <button type="button" data-switch-tab="absensi" class="px-4 py-2 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-xs font-semibold text-gold transition cursor-pointer">
                        Absensi Latihan &rarr;
                    </button>
                </div>

                @if ($matchingScheduleChanges->isNotEmpty())
                    <div class="rounded-xl bg-amber-500/10 border border-amber-500/30 p-4 space-y-2.5">
                        <p class="text-[11px] font-bold tracking-wider text-gold uppercase">Penyesuaian Jadwal Mendatang</p>
                        @foreach ($matchingScheduleChanges as $change)
                            <div class="text-xs text-gray-200 flex flex-wrap items-center justify-between gap-3 border-b border-amber-500/15 last:border-b-0 pb-2 last:pb-0">
                                <span>
                                    <strong class="text-white">{{ $change->title }}</strong>
                                    @if ($change->subtitle) &mdash; {{ $change->subtitle }} @endif
                                </span>
                                <span class="text-gold font-semibold shrink-0">{{ $change->date?->locale('id')->translatedFormat('l, d M Y') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse ($matchingSchedules as $schedule)
                        <div class="bg-dark-card border border-gold/35 rounded-xl p-5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="bg-gold/15 border border-gold/40 text-gold text-[10px] font-bold uppercase px-2.5 py-0.5 rounded">
                                    {{ $ageGroup ?: 'Rutin TSS' }}
                                </span>
                                <span class="text-[11px] text-gray-400">Waktu Indonesia Timur (WIT)</span>
                            </div>
                            <h3 class="font-display font-extrabold text-xl text-white uppercase">{{ $schedule->title }}</h3>
                            @php $slot = $schedule->scheduleSlot(); @endphp
                            <p class="text-xs text-gold font-medium">{{ collect([$slot['day'] ? ucfirst($slot['day']) : null, $slot['time'], $slot['location']])->filter()->join(' • ') ?: $schedule->subtitle }}</p>
                            @if (data_get($schedule->payload, 'notes'))
                                <p class="text-xs text-gray-400">{{ data_get($schedule->payload, 'notes') }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="md:col-span-2 bg-dark-card border border-dark-border rounded-xl p-6 text-center text-xs text-gray-400">
                            Belum ada jadwal latihan rutin khusus kelompok {{ $ageGroup }} yang tercatat.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <!-- =========================================================
             TAB 4: PEMBAYARAN BULANAN & RIWAYAT PEMBAYARAN
        ========================================================== -->
        <div data-tab-panel="pembayaran" data-live="portal-pembayaran" class="{{ $activeTab === 'pembayaran' ? '' : 'hidden' }} space-y-6">
            <!-- Metode Pembayaran -->
            <section class="bg-dark-surface border border-gold/25 rounded-2xl p-6">
                <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                    METODE PEMBAYARAN IURAN BULANAN
                </h2>
                <p class="text-xs sm:text-sm text-gray-400 mt-1 mb-5">
                    Lakukan pembayaran iuran bulanan melalui salah satu kanal resmi di bawah, lalu unggah bukti transfer pada tagihan terkait untuk verifikasi admin.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-dark-card border border-dark-border rounded-xl p-4">
                        <span class="text-[10px] font-bold tracking-wider text-gold uppercase">TRANSFER BANK BRI</span>
                        <p class="font-mono font-bold text-base text-white mt-1">0094-01-002845-53-1</p>
                        <p class="text-xs text-gray-400 mt-1">a.n. Timore Soccer School</p>
                    </div>
                    <div class="bg-dark-card border border-dark-border rounded-xl p-4">
                        <span class="text-[10px] font-bold tracking-wider text-gold uppercase">TRANSFER BANK BCA / MANDIRI</span>
                        <p class="font-mono font-bold text-base text-white mt-1">7880-1122-904</p>
                        <p class="text-xs text-gray-400 mt-1">a.n. Bendahara SSB Timore</p>
                    </div>
                    <div class="bg-dark-card border border-dark-border rounded-xl p-4">
                        <span class="text-[10px] font-bold tracking-wider text-gold uppercase">PEMBAYARAN QRIS / SEKRETARIAT</span>
                        <p class="font-bold text-sm text-white mt-1">Meja Administrasi Lapangan</p>
                        <p class="text-xs text-gray-400 mt-1">Jumat &ndash; Minggu saat sesi latihan</p>
                    </div>
                </div>
            </section>

            <!-- Tagihan Aktif -->
            <section class="bg-dark-surface border border-dark-border rounded-2xl p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                            TAGIHAN IURAN BULANAN AKTIF
                        </h2>
                        <p class="text-xs text-gray-400 mt-0.5">Unggah bukti transfer untuk mempercepat verifikasi pembayaran bulanan Anda.</p>
                    </div>
                    <a href="#riwayat-pembayaran" class="text-xs font-semibold text-gold hover:text-gold-hover transition">
                        Lihat Riwayat di Bawah &darr;
                    </a>
                </div>

                @forelse ($unpaidDues as $due)
                    @php
                        $dueProof = data_get($due->payload, 'payment_receipt');
                        $dueMethod = data_get($due->payload, 'payment_method');
                        $dueNote = data_get($due->payload, 'transfer_note');
                        $uploadedAt = data_get($due->payload, 'receipt_uploaded_at');
                    @endphp
                    <div class="bg-dark-card border {{ $dueProof ? 'border-sky-500/40' : 'border-gold/30' }} rounded-xl p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-display font-extrabold text-xl text-white uppercase">
                                        Iuran {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? 'Bulanan' }}
                                    </h3>
                                    @if ($dueProof)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-sky-500/15 text-sky-300 border border-sky-500/30">
                                            Bukti Diunggah &bull; Menunggu Verifikasi Admin
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-500/15 text-gold border border-gold/30">
                                            Belum Lunas
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm font-bold text-gold mt-1">Nominal: {{ $rupiah($due->amount) }}</p>
                                @if ($dueProof)
                                    <p class="text-xs text-gray-400 mt-1">
                                        Metode: <span class="text-gray-200">{{ $dueMethod ?: 'Transfer' }}</span>
                                        @if ($dueNote) &bull; Pengirim: {{ $dueNote }} @endif
                                        @if ($uploadedAt) &bull; Diunggah {{ \Illuminate\Support\Carbon::parse($uploadedAt)->timezone('Asia/Jayapura')->locale('id')->translatedFormat('d M Y H:i') }} WIT @endif
                                    </p>
                                @endif
                            </div>

                            @if ($dueProof)
                                <a href="{{ route('portal.dues.receipt.show', $due) }}" target="_blank" rel="noopener noreferrer" class="whitespace-nowrap px-3.5 py-2 rounded-lg bg-dark-input border border-dark-border hover:border-gold text-xs font-semibold text-gold transition shrink-0">
                                    Lihat Bukti Transfer
                                </a>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('portal.dues.receipt', $due) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-3 border-t border-dark-border/70 items-end">
                            @csrf
                            <div class="sm:col-span-3">
                                <label for="method-{{ $due->id }}" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">METODE PEMBAYARAN</label>
                                <select id="method-{{ $due->id }}" name="payment_method" required class="w-full bg-dark-input border border-dark-border rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-gold">
                                    @foreach ($paymentMethods as $method)
                                        <option value="{{ $method }}" @selected($dueMethod === $method)>{{ $method }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label for="note-{{ $due->id }}" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">NAMA PENGIRIM / CATATAN</label>
                                <input id="note-{{ $due->id }}" type="text" name="transfer_note" value="{{ $dueNote }}" maxlength="120" placeholder="Nama rekening pengirim" class="w-full bg-dark-input border border-dark-border rounded-lg px-3 py-2 text-xs text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                            </div>
                            <div class="sm:col-span-4">
                                <label for="receipt-{{ $due->id }}" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">FILE BUKTI TRANSFER (JPG/PNG/PDF)</label>
                                <input id="receipt-{{ $due->id }}" type="file" name="receipt" required accept="image/jpeg,image/png,image/webp,application/pdf" class="w-full bg-dark-input border border-dark-border rounded-lg px-2.5 py-1.5 text-xs text-gray-300 file:mr-2.5 file:py-1 file:px-2.5 file:rounded file:border-0 file:bg-gold/15 file:text-gold file:font-semibold">
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="w-full bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-xs tracking-wider uppercase px-4 py-2.5 rounded-lg transition cursor-pointer">
                                    {{ $dueProof ? 'Kirim Ulang' : 'Unggah Bukti' }}
                                </button>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="bg-dark-card border border-emerald-500/30 rounded-xl p-6 text-center">
                        <p class="text-sm font-semibold text-emerald-400">Semua tagihan iuran bulanan Anda saat ini sudah lunas.</p>
                        <p class="text-xs text-gray-400 mt-1">Riwayat pembayaran lengkap dapat dilihat di bawah.</p>
                    </div>
                @endforelse
            </section>

            <!-- Riwayat Pembayaran (dalam Tab Pembayaran Bulanan) -->
            <section id="riwayat-pembayaran" class="bg-dark-surface border border-dark-border rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                        RIWAYAT PEMBAYARAN
                    </h2>
                    <p class="text-xs text-gray-400 mt-0.5">Daftar seluruh pembayaran iuran bulanan dan pendaftaran yang tercatat untuk {{ $student->title }}.</p>
                </div>

                @if ($dues->isEmpty() && !$registrationRecord)
                    <p class="text-xs text-gray-400">Belum ada riwayat pembayaran yang tercatat.</p>
                @else
                    <!-- Mobile Cards Riwayat Pembayaran -->
                    <div class="md:hidden space-y-3">
                        @foreach ($dues as $due)
                            @php
                                $paidOn = data_get($due->payload, 'paid_on');
                                $uploadedAt = data_get($due->payload, 'receipt_uploaded_at');
                                $hasProof = (bool) data_get($due->payload, 'payment_receipt');
                            @endphp
                            <div class="bg-dark-card border border-dark-border rounded-xl p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-white">
                                            Iuran Bulanan &bull; {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? 'Periode' }}
                                        </p>
                                        <p class="text-sm font-bold text-gold mt-0.5">{{ $rupiah($due->amount) }}</p>
                                    </div>
                                    @if ($due->status === 'paid')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-400 shrink-0">Lunas</span>
                                    @elseif ($hasProof)
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/15 text-sky-300 shrink-0">Menunggu Verifikasi</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-gold shrink-0">Belum Lunas</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-dark-border/60 text-[11px] text-gray-400">
                                    <span>
                                        {{ data_get($due->payload, 'payment_method') ?: 'Administrasi Timore' }} &bull;
                                        @if ($paidOn)
                                            {{ \Illuminate\Support\Carbon::parse($paidOn)->locale('id')->translatedFormat('d M Y') }}
                                        @elseif ($uploadedAt)
                                            {{ \Illuminate\Support\Carbon::parse($uploadedAt)->locale('id')->translatedFormat('d M Y') }}
                                        @else
                                            {{ $due->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}
                                        @endif
                                    </span>
                                    @if ($hasProof)
                                        <a href="{{ route('portal.dues.receipt.show', $due) }}" target="_blank" rel="noopener noreferrer" class="text-gold hover:underline font-semibold">Lihat Bukti &rarr;</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                        @if ($registrationRecord && (float) $registrationRecord->amount > 0)
                            <div class="bg-dark-card border border-dark-border rounded-xl p-4 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-white">Pendaftaran Awal Siswa</p>
                                        <p class="text-sm font-bold text-gold mt-0.5">{{ $rupiah($registrationRecord->amount) }}</p>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-400 shrink-0">Lunas</span>
                                </div>
                                <p class="text-[11px] text-gray-400 pt-2 border-t border-dark-border/60">
                                    Verifikasi Admin &bull; {{ $registrationRecord->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <!-- Desktop Table Riwayat Pembayaran -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-dark-border text-[10px] font-bold tracking-wider uppercase text-gray-400">
                                    <th class="py-3 pr-4">Keterangan Pembayaran</th>
                                    <th class="py-3 pr-4">Metode</th>
                                    <th class="py-3 pr-4">Tanggal</th>
                                    <th class="py-3 pr-4">Nominal</th>
                                    <th class="py-3 pr-4">Status</th>
                                    <th class="py-3 text-right">Bukti</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-dark-border/60">
                                @foreach ($dues as $due)
                                    @php
                                        $paidOn = data_get($due->payload, 'paid_on');
                                        $uploadedAt = data_get($due->payload, 'receipt_uploaded_at');
                                        $hasProof = (bool) data_get($due->payload, 'payment_receipt');
                                    @endphp
                                    <tr>
                                        <td class="py-3.5 pr-4 font-semibold text-white">
                                            Iuran Bulanan &bull; {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? 'Periode' }}
                                        </td>
                                        <td class="py-3.5 pr-4 text-gray-300">
                                            {{ data_get($due->payload, 'payment_method') ?: 'Administrasi Timore' }}
                                        </td>
                                        <td class="py-3.5 pr-4 text-gray-300">
                                            @if ($paidOn)
                                                {{ \Illuminate\Support\Carbon::parse($paidOn)->locale('id')->translatedFormat('d M Y') }}
                                            @elseif ($uploadedAt)
                                                {{ \Illuminate\Support\Carbon::parse($uploadedAt)->locale('id')->translatedFormat('d M Y') }}
                                            @else
                                                {{ $due->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}
                                            @endif
                                        </td>
                                        <td class="py-3.5 pr-4 font-semibold text-white">{{ $rupiah($due->amount) }}</td>
                                        <td class="py-3.5 pr-4">
                                            @if ($due->status === 'paid')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-400">Lunas</span>
                                            @elseif ($hasProof)
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/15 text-sky-300">Menunggu Verifikasi</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-gold">Belum Lunas</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 text-right">
                                            @if ($hasProof)
                                                <a href="{{ route('portal.dues.receipt.show', $due) }}" target="_blank" rel="noopener noreferrer" class="text-gold hover:underline font-semibold">Lihat</a>
                                            @else
                                                <span class="text-gray-500">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                @if ($registrationRecord && (float) $registrationRecord->amount > 0)
                                    <tr>
                                        <td class="py-3.5 pr-4 font-semibold text-white">Pendaftaran Awal Siswa</td>
                                        <td class="py-3.5 pr-4 text-gray-300">Verifikasi Admin</td>
                                        <td class="py-3.5 pr-4 text-gray-300">{{ $registrationRecord->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</td>
                                        <td class="py-3.5 pr-4 font-semibold text-white">{{ $rupiah($registrationRecord->amount) }}</td>
                                        <td class="py-3.5 pr-4">
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-400">Lunas</span>
                                        </td>
                                        <td class="py-3.5 text-right text-gray-500">—</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <!-- =========================================================
             TAB 5: ABSENSI LATIHAN
        ========================================================== -->
        <div data-tab-panel="absensi" data-live="portal-absensi" class="{{ $activeTab === 'absensi' ? '' : 'hidden' }} space-y-6">
            <section class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div class="bg-dark-surface border border-dark-border rounded-2xl p-5">
                    <span class="text-[11px] font-bold uppercase text-gray-400">Total Sesi Tercatat</span>
                    <strong class="block font-display text-3xl text-white mt-1">{{ $attendanceSummary['total'] }}</strong>
                </div>
                <div class="bg-dark-surface border border-dark-border rounded-2xl p-5">
                    <span class="text-[11px] font-bold uppercase text-emerald-400">Hadir</span>
                    <strong class="block font-display text-3xl text-emerald-400 mt-1">{{ $attendanceSummary['present'] }}</strong>
                    @if ($attendanceRate !== null)
                        <span class="text-[11px] text-gray-400">{{ $attendanceRate }}% kehadiran</span>
                    @endif
                </div>
                <div class="bg-dark-surface border border-dark-border rounded-2xl p-5">
                    <span class="text-[11px] font-bold uppercase text-gold">Izin</span>
                    <strong class="block font-display text-3xl text-gold mt-1">{{ $attendanceSummary['excused'] }}</strong>
                </div>
                <div class="bg-dark-surface border border-dark-border rounded-2xl p-5">
                    <span class="text-[11px] font-bold uppercase text-sky-300">Sakit</span>
                    <strong class="block font-display text-3xl text-sky-300 mt-1">{{ $attendanceSummary['sick'] }}</strong>
                </div>
                <div class="bg-dark-surface border border-dark-border rounded-2xl p-5">
                    <span class="text-[11px] font-bold uppercase text-red-400">Alpa</span>
                    <strong class="block font-display text-3xl text-red-400 mt-1">{{ $attendanceSummary['absent'] }}</strong>
                </div>
            </section>

            <section class="bg-dark-surface border border-dark-border rounded-2xl p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                            REKAP ABSENSI LATIHAN
                        </h2>
                        <p class="text-xs text-gray-400 mt-0.5">Catatan kehadiran sesi latihan oleh pelatih &amp; admin Timore Soccer School.</p>
                    </div>
                </div>

                @forelse ($attendances as $attendance)
                    @php
                        $attStatusMap = [
                            'present' => ['Hadir', 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'],
                            'excused' => ['Izin', 'bg-amber-500/15 text-gold border-gold/30'],
                            'sick' => ['Sakit', 'bg-sky-500/15 text-sky-300 border-sky-500/30'],
                            'absent' => ['Alpa', 'bg-red-500/15 text-red-400 border-red-500/30'],
                        ];
                        [$attLabel, $attClass] = $attStatusMap[$attendance->status] ?? [ucfirst($attendance->status), 'bg-dark-input text-gray-300 border-dark-border'];
                    @endphp
                    <div class="bg-dark-card border border-dark-border rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold text-gold">
                                {{ $attendance->date?->locale('id')->translatedFormat('l, d M Y') ?? 'Tanggal Sesi' }}
                            </p>
                            <h3 class="font-bold text-sm text-white mt-0.5">{{ $attendance->title }}</h3>
                            @if ($attendance->subtitle || data_get($attendance->payload, 'notes'))
                                <p class="text-xs text-gray-400 mt-0.5">
                                    {{ $attendance->subtitle ?: data_get($attendance->payload, 'notes') }}
                                </p>
                            @endif
                        </div>
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold border self-start sm:self-center {{ $attClass }}">
                            {{ $attLabel }}
                        </span>
                    </div>
                @empty
                    <div class="bg-dark-card border border-dark-border rounded-xl p-6 text-center text-xs text-gray-400">
                        Belum ada catatan absensi latihan yang dipublikasikan untuk akun Anda.
                    </div>
                @endforelse
                @if($attendances->hasPages())
                    <nav aria-label="Halaman riwayat presensi" class="flex gap-4 text-sm font-semibold text-gold">
                        @if($attendances->previousPageUrl()) <a href="{{ $attendances->previousPageUrl() }}">Sebelumnya</a> @endif
                        @if($attendances->nextPageUrl()) <a href="{{ $attendances->nextPageUrl() }}">Berikutnya</a> @endif
                    </nav>
                @endif
            </section>
        </div>

        <!-- =========================================================
             TAB 6: TURNAMEN & EVENT
        ========================================================== -->
        <div data-tab-panel="turnamen" data-live="portal-turnamen" class="{{ $activeTab === 'turnamen' ? '' : 'hidden' }} space-y-6">
            <section class="bg-dark-surface border border-dark-border rounded-2xl p-6 space-y-5">
                <div>
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl tracking-wide text-white uppercase">
                        TURNAMEN RESMI TIMORE SOCCER SCHOOL
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-400 mt-1">
                        Daftar turnamen aktif dan mendatang beserta kategori usia peserta.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @forelse ($tournaments as $tournament)
                        @php
                            $tContent = data_get($tournament->payload, 'content', []);
                            $tCover = data_get($tournament->payload, 'cover');
                            $tCats = $tournament->tournamentCategories();
                            $tReg = $tournament->teamRegistrationState();
                        @endphp
                        <article class="bg-dark-card border {{ $ageGroup && $tournament->matchesAgeGroup($ageGroup) ? 'border-gold/50' : 'border-dark-border' }} rounded-xl overflow-hidden flex flex-col">
                            <div class="h-40 bg-dark-input relative overflow-hidden">
                                <img
                                    src="{{ $tCover ? $tournament->publicCoverUrl() : 'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=800&q=80' }}"
                                    alt="{{ $tournament->title }}"
                                    class="w-full h-full object-cover"
                                >
                                <span class="absolute top-3 left-3 bg-gold text-neutral-950 text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded">
                                    Turnamen TSS
                                </span>
                                @if ($tReg === 'open')
                                    <span class="absolute top-3 right-3 bg-emerald-500 text-neutral-950 text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded">
                                        Pendaftaran Dibuka
                                    </span>
                                @endif
                            </div>
                            <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-semibold text-gold">
                                        {{ $tournament->date?->locale('id')->translatedFormat('d M Y') ?? 'Segera Diumumkan' }}
                                    </p>
                                    <h3 class="font-display font-extrabold text-xl text-white uppercase mt-1">{{ $tournament->title }}</h3>
                                    @if ($tournament->subtitle)
                                        <p class="text-xs text-gray-400 mt-0.5">{{ $tournament->subtitle }}</p>
                                    @endif
                                    @if ($tCats)
                                        <div class="flex flex-wrap gap-1.5 mt-2.5">
                                            @foreach ($tCats as $cat)
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded {{ $ageGroup === strtoupper($cat) ? 'bg-gold/20 border border-gold/50 text-gold' : 'bg-dark-input text-gray-300' }}">
                                                    {{ $cat }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if (!empty($tContent['summary']))
                                        <p class="text-xs text-gray-400 leading-relaxed mt-2.5 line-clamp-2">{{ $tContent['summary'] }}</p>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="md:col-span-2 lg:col-span-3 bg-dark-card border border-dark-border rounded-xl p-6 text-center text-xs text-gray-400">
                            Belum ada turnamen yang dipublikasikan saat ini.
                        </div>
                    @endforelse
                </div>
            </section>

        </div>

        <!-- =========================================================
             TAB 7: SERTIFIKAT SAYA
        ========================================================== -->
        <div data-tab-panel="sertifikat" data-live="portal-sertifikat" class="{{ $activeTab === 'sertifikat' ? '' : 'hidden' }} space-y-6">
            <section class="bg-dark-surface border border-dark-border rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                        SERTIFIKAT SAYA
                    </h2>
                    <p class="text-xs text-gray-400 mt-0.5">Dokumentasi sertifikat resmi yang diterbitkan untuk {{ $student->title }}.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse ($certificates as $certificate)
                        <div class="bg-dark-card border border-gold/30 rounded-xl p-4 space-y-1">
                            <span class="text-[10px] font-bold tracking-wider text-gold uppercase">Sertifikat Resmi TSS</span>
                            <h3 class="font-bold text-sm text-white">{{ $certificate->subtitle ?: 'Sertifikat Program Timore Soccer School' }}</h3>
                            @if ($certificate->tournament_id)
                                <p class="text-xs text-gray-300">{{ data_get($certificate->payload, 'tournament_title') }}</p>
                                <a class="inline-block mt-2 text-sm font-semibold text-gold hover:underline" href="{{ route('portal.certificates.download', $certificate) }}">Unduh PDF</a>
                            @endif
                            @if ($certificate->date)
                                <p class="text-[11px] text-gray-400">Terbit {{ $certificate->date->locale('id')->translatedFormat('d M Y') }}</p>
                            @endif
                            @if (data_get($certificate->payload, 'notes'))
                                <p class="text-xs text-gray-400 pt-1">{{ data_get($certificate->payload, 'notes') }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="md:col-span-2 bg-dark-card border border-dark-border rounded-xl p-6 text-center text-xs text-gray-400">
                            Belum ada sertifikat yang diterbitkan untuk akun Anda.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

    </main>

    <footer class="border-t border-dark-border/60 py-4 px-4 text-center text-[11px] text-gray-500">
        &copy; {{ date('Y') }} Timore Soccer School &bull; Portal Siswa
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabLinks = document.querySelectorAll('[data-tab-link]');
            const tabPanels = document.querySelectorAll('[data-tab-panel]');
            const mobileMenuBtn = document.getElementById('portalMobileMenuBtn');
            const mobileMenu = document.getElementById('portalMobileMenu');
            const mobileBackdrop = document.getElementById('portalMobileBackdrop');
            const mobileCloseBtn = document.getElementById('portalMobileCloseBtn');

            function openMobileMenu() {
                if (!mobileMenu || !mobileMenuBtn) return;
                mobileMenu.classList.remove('translate-x-full');
                mobileMenu.classList.add('translate-x-0');
                if (mobileBackdrop) {
                    mobileBackdrop.classList.remove('opacity-0', 'pointer-events-none');
                    mobileBackdrop.classList.add('opacity-100');
                }
                document.body.classList.add('overflow-hidden');
                mobileMenuBtn.setAttribute('aria-expanded', 'true');
            }

            function closeMobileMenu() {
                if (!mobileMenu || !mobileMenuBtn) return;
                mobileMenu.classList.add('translate-x-full');
                mobileMenu.classList.remove('translate-x-0');
                if (mobileBackdrop) {
                    mobileBackdrop.classList.add('opacity-0', 'pointer-events-none');
                    mobileBackdrop.classList.remove('opacity-100');
                }
                document.body.classList.remove('overflow-hidden');
                mobileMenuBtn.setAttribute('aria-expanded', 'false');
            }

            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', function () {
                    const isClosed = mobileMenu.classList.contains('translate-x-full');
                    if (isClosed) {
                        openMobileMenu();
                    } else {
                        closeMobileMenu();
                    }
                });
            }

            if (mobileCloseBtn) {
                mobileCloseBtn.addEventListener('click', closeMobileMenu);
            }
            if (mobileBackdrop) {
                mobileBackdrop.addEventListener('click', closeMobileMenu);
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeMobileMenu();
                }
            });

            function activateTab(tabId) {
                tabPanels.forEach(panel => {
                    panel.classList.toggle('hidden', panel.getAttribute('data-tab-panel') !== tabId);
                });

                tabLinks.forEach(link => {
                    const active = link.getAttribute('data-tab-link') === tabId;
                    link.classList.toggle('bg-gold', active);
                    link.classList.toggle('text-neutral-950', active);
                    link.classList.toggle('border-gold', active);
                    link.classList.toggle('font-bold', active);
                    link.classList.toggle('bg-dark-card/70', !active);
                    link.classList.toggle('text-gray-300', !active);
                    link.classList.toggle('border-dark-border', !active);
                });

                closeMobileMenu();

                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabId);
                window.history.replaceState({}, '', url);
            }

            tabLinks.forEach(link => {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    activateTab(link.getAttribute('data-tab-link'));
                });
            });

            // Delegated so buttons inside sections replaced by auto-update keep working.
            document.addEventListener('click', function (e) {
                const btn = e.target.closest('[data-switch-tab]');
                if (!btn) return;
                activateTab(btn.getAttribute('data-switch-tab'));
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            const photoInput = document.getElementById('profile_photo');
            const previewImg = document.getElementById('profilePhotoPreviewImg');
            const previewInitials = document.getElementById('profilePhotoPreviewInitials');
            if (photoInput && previewImg) {
                photoInput.addEventListener('change', function () {
                    const file = this.files && this.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = function (ev) {
                        previewImg.src = ev.target.result;
                        previewImg.classList.remove('hidden');
                        if (previewInitials) previewInitials.classList.add('hidden');
                    };
                    reader.readAsDataURL(file);
                });
            }
        });
    </script>
    @include('partials.live-refresh')
</body>
</html>
