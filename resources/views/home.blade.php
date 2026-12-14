<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Timore Soccer School - Pusat Pembinaan Sepakbola Unggul</title>

    <!-- Google Fonts: Barlow Condensed & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @include('partials.site-theme')
</head>
<body class="bg-dark-bg text-white font-sans antialiased overflow-x-hidden selection:bg-gold selection:text-black">

    <!-- =========================================================
         NAVBAR
    ========================================================== -->
    <header class="sticky top-0 z-50 bg-dark-bg/95 backdrop-blur-md border-b border-dark-border/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-2 sm:gap-3">

            <!-- Brand Logo -->
            <a href="#beranda" class="flex items-center gap-2 sm:gap-2.5 min-w-0">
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
                    <span class="block font-display font-extrabold text-[13px] sm:text-base xl:text-lg leading-tight tracking-wide text-white uppercase sm:truncate">
                        TIMORE SOCCER SCHOOL
                    </span>
                    <span class="hidden sm:block text-[8px] sm:text-[9px] font-semibold tracking-[0.1em] text-gold uppercase truncate">
                        PUSAT PEMBINAAN SEPAKBOLA UNGGUL
                    </span>
                </div>
            </a>

            <!-- Desktop Navigation Links -->
            <nav id="mainNav" class="hidden lg:flex items-center gap-4 xl:gap-6 text-[11px] xl:text-[13px] font-medium whitespace-nowrap">
                <a href="#beranda" data-nav="beranda" class="nav-link relative py-1 text-gold font-semibold transition whitespace-nowrap">
                    Beranda
                    <span class="nav-indicator absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#jadwal-latihan" data-nav="jadwal-latihan" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Jadwal Latihan
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#turnamen" data-nav="turnamen" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Turnamen
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#profil-pelatih" data-nav="profil-pelatih" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Profil Pelatih
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#prestasi-ssb" data-nav="prestasi-ssb" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Prestasi SSB
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('public.registrations.create') }}" class="site-button site-button--primary whitespace-nowrap">
                    DAFTAR SISWA
                </a>
                <a href="{{ route('login') }}" title="Masuk ke Akun" aria-label="Masuk ke Akun" class="site-button site-button--icon shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
                @include('partials.site-theme-toggle')
                <!-- Mobile Menu Button -->
                <button type="button" id="mobileMenuBtn" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobileMenu" class="site-button site-button--icon lg:hidden">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown Navigation -->
        <div id="mobileMenu" class="hidden lg:hidden bg-dark-surface border-t border-dark-border px-4 py-4 space-y-2.5 text-sm">
            <a href="#beranda" class="block py-1.5 text-gold font-semibold">Beranda</a>
            <a href="#jadwal-latihan" class="block py-1.5 text-gray-300 hover:text-gold">Jadwal Latihan</a>
            <a href="#turnamen" class="block py-1.5 text-gray-300 hover:text-gold">Turnamen</a>
            <a href="#profil-pelatih" class="block py-1.5 text-gray-300 hover:text-gold">Profil Pelatih</a>
            <a href="#prestasi-ssb" class="block py-1.5 text-gray-300 hover:text-gold">Prestasi SSB</a>
            <a href="{{ route('login') }}" class="block py-1.5 text-gray-300 hover:text-gold">Portal Siswa</a>
        </div>
    </header>

    <!-- =========================================================
         1. BERANDA (HERO SECTION)
    ========================================================== -->
    <section id="beranda" class="bg-dark-bg relative overflow-hidden border-b border-dark-border/60">
        <!-- Background Image + Gradient Overlay -->
        <div class="absolute inset-0 z-0" data-live="hero-photo">
            <img
                src="{{ $hero['photo_url'] }}"
                alt=""
                class="w-full h-full object-cover object-center opacity-45"
            >
            <div class="absolute inset-0 bg-gradient-to-r from-dark-bg via-dark-bg/90 to-dark-bg/35"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-dark-bg via-transparent to-dark-bg/50"></div>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-12 sm:pt-20 sm:pb-16">
            <!-- Top Badge -->
            <div class="inline-flex items-center gap-2 bg-dark-card/90 border border-dark-border rounded-full px-3.5 py-1.5 mb-6">
                <span class="w-2 h-2 rounded-full bg-gold"></span>
                <span class="text-[10px] sm:text-[11px] font-bold tracking-[0.12em] text-gold uppercase">
                    SSB TIMORE SELEKSI &amp; PENDAFTARAN {{ now('Asia/Jayapura')->year }}
                </span>
            </div>

            <div data-live="hero-text">
                <h1 class="font-display font-extrabold text-4xl sm:text-6xl lg:text-[64px] leading-[1.05] tracking-tight text-white break-words max-w-2xl">{{ $hero['title'] }}</h1>
                @if($hero['description'] !== '')
                    <p class="mt-5 text-sm sm:text-base text-gray-300 leading-relaxed whitespace-pre-line break-words max-w-xl">{{ $hero['description'] }}</p>
                @endif
            </div>

            <!-- 3 Highlight Feature Cards -->
            <div data-live="hero-stats" class="mt-12 sm:mt-16 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-dark-card/90 backdrop-blur-sm border border-dark-border rounded-xl p-4 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-dark-input border border-dark-border text-gold flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                            <path d="M4 22h16"></path>
                            <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"></path>
                            <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"></path>
                            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="font-display font-extrabold text-base tracking-wide text-white uppercase">{{ $stats['achievements'] }} PRESTASI</p>
                        <p class="text-xs text-gray-400">Tercatat oleh manajemen SSB</p>
                    </div>
                </div>

                <div class="bg-dark-card/90 backdrop-blur-sm border border-dark-border rounded-xl p-4 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-dark-input border border-dark-border text-gold flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="font-display font-extrabold text-base tracking-wide text-white uppercase">{{ $stats['coaches'] }} PELATIH</p>
                        <p class="text-xs text-gray-400">Pelatih &amp; pengurus aktif</p>
                    </div>
                </div>

                <div class="bg-dark-card/90 backdrop-blur-sm border border-dark-border rounded-xl p-4 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-dark-input border border-dark-border text-gold flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div>
                        <p class="font-display font-extrabold text-base tracking-wide text-white uppercase">{{ $stats['training_days']->count() }} HARI LATIHAN</p>
                        <p class="text-xs text-gray-400">{{ $stats['training_days']->isNotEmpty() ? $stats['training_days']->join(', ', ' & ') : 'Jadwal segera diumumkan' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         2. JADWAL LATIHAN
    ========================================================== -->
    <section id="jadwal-latihan" class="py-14 sm:py-16 scroll-mt-20">
        <div data-live="jadwal-latihan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 sm:p-10">

                <!-- Section Header -->
                <div class="mb-7">
                    <div class="inline-flex items-center gap-1.5 text-gold text-[11px] font-bold tracking-wider uppercase mb-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <span>SESI LATIHAN RUTIN</span>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                        <div>
                            <h2 class="font-display font-extrabold text-2xl sm:text-3xl tracking-wide text-white uppercase">
                                JADWAL LATIHAN AKHIR PEKAN
                            </h2>
                            <p class="text-xs sm:text-sm text-gray-400 mt-1">
                                {{ $stats['training_days']->isNotEmpty() ? 'Sesi latihan teratur setiap '.$stats['training_days']->join(', ', ' dan ').'.' : 'Jadwal latihan rutin Timore Soccer School.' }}
                            </p>
                        </div>
                        <a href="{{ route('public.schedules') }}" class="site-button shrink-0">LIHAT SEMUA &rarr;</a>
                    </div>
                </div>

                <!-- Schedule Rows -->
                <div class="space-y-4">
                    @forelse ($schedules as $index => $schedule)
                        @php
                            $scheduleCover = data_get($schedule->payload, 'cover');
                            $scheduleImages = [
                                'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=300&q=80',
                                'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=300&q=80',
                                'https://images.unsplash.com/photo-1431324155629-1a6deb1dec8d?auto=format&fit=crop&w=300&q=80',
                            ];
                            $ageGroup = $schedule->scheduleGroup() ?? '';
                            $ageCaption = $ageGroup !== '' ? 'Kelas '.($studentClasses[$ageGroup] ?? $ageGroup) : 'Program pembinaan Timore Soccer School';
                            $slot = $schedule->scheduleSlot();
                            $day = $slot['day'] ? ucfirst($slot['day']) : 'Akhir Pekan';
                            $time = $slot['time'] ?? ($schedule->subtitle ?: 'Sesuai jadwal WIT');
                            $venue = $slot['location'] ?? 'Lapangan Utama';
                            $nextHoliday = $schedule->scheduleHolidays->first();
                            $matchedCoach = !$schedule->coach_id && $ageGroup !== '' ? $coaches->first(function ($coach) use ($ageGroup) {
                                $groups = (string) data_get($coach->payload, 'content.groups', '');
                                return preg_match('/(?<![A-Z0-9-])'.preg_quote($ageGroup, '/').'(?![A-Z0-9-])/i', $groups.' '.$coach->subtitle) === 1;
                            }) : null;
                            $assignedCoach = $schedule->scheduleCoach;
                            $coachName = $assignedCoach?->status === 'active' ? $assignedCoach->title : ($matchedCoach?->title ?? 'Tim Pelatih TSS');
                        @endphp
                        <div class="bg-dark-card border border-dark-border/90 hover:border-gold/40 rounded-xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 transition">
                            <div class="flex items-start sm:items-center gap-4">
                                <img
                                    src="{{ $scheduleCover ? $schedule->publicCoverUrl() : $scheduleImages[$index % count($scheduleImages)] }}"
                                    alt="{{ $schedule->title }}"
                                    class="w-20 h-20 sm:w-24 sm:h-20 rounded-lg object-cover shrink-0"
                                >
                                <div>
                                    <h3 class="font-bold text-base sm:text-lg text-white">{{ $schedule->title }}</h3>
                                    <p class="text-xs text-gray-400 mb-2.5">{{ $ageCaption }}</p>
                                    @if ($nextHoliday)
                                        <p class="inline-flex items-start gap-1.5 mb-2.5 rounded-md bg-red-500/10 border border-red-500/30 px-2.5 py-1 text-[11px] text-red-300">
                                            <span class="font-semibold shrink-0">Libur {{ $nextHoliday->session_date->locale('id')->translatedFormat('l, d M Y') }}</span>
                                            <span class="text-red-300/80">&mdash; {{ $nextHoliday->reason }}</span>
                                        </p>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-gray-300">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                            <span>{{ $day }}</span>
                                        </span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                            <span>{{ $time }}</span>
                                        </span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                            <span>{{ $venue }}</span>
                                        </span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                            <span>{{ $coachName }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="bg-dark-card border border-dark-border rounded-xl p-6 text-center text-sm text-gray-400">
                            Jadwal latihan rutin belum tersedia saat ini.
                        </div>
                    @endforelse
                </div>

                <!-- Footnote -->
                <p class="text-xs text-gray-400 mt-5">
                    * Seluruh peserta wajib hadir 15 menit sebelum waktu kick-off sesi latihan dimulai.
                </p>
            </div>
        </div>
    </section>

    <!-- =========================================================
         3. TURNAMEN
    ========================================================== -->
    <section id="turnamen" class="py-12 sm:py-16 scroll-mt-20">
        <div data-live="turnamen" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Header -->
            <div class="mb-8">
                <div class="inline-flex items-center gap-1.5 text-gold text-[11px] font-bold tracking-wider uppercase mb-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                        <line x1="4" y1="22" x2="4" y2="15"></line>
                    </svg>
                    <span>AGENDA KOMPETISI &amp; TURNAMEN</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <h2 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase">
                            TURNAMEN
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-400 mt-1.5 max-w-lg">
                            Informasi turnamen dan jadwal kompetisi resmi yang diselenggarakan Timore Soccer School.
                        </p>
                    </div>
                    <a href="{{ route('public.tournaments') }}" class="site-button shrink-0">LIHAT SEMUA &rarr;</a>
                </div>
            </div>

            <!-- Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @forelse ($tournaments as $idx => $tournament)
                    @php
                        $content = data_get($tournament->payload, 'content', []);
                        $cover = data_get($tournament->payload, 'cover');
                        $fallbackImages = [
                            'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=700&q=80',
                            'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=700&q=80',
                            'https://images.unsplash.com/photo-1579952363873-27f3bade9f55?auto=format&fit=crop&w=700&q=80',
                        ];
                        // Badge = Status kegiatan dari admin (Akan Datang / Berlangsung / Selesai / Dibatalkan).
                        $statusBadge = $tournament->eventStatusLabel();
                        $registrationOpen = $tournament->canOpenTeamRegistration();
                        $tournamentUrl = route('public.tournaments.show', $tournament);
                    @endphp
                    <article class="bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                        <div class="relative h-48 overflow-hidden">
                            <img
                                src="{{ $cover ? $tournament->publicCoverUrl() : $fallbackImages[$idx % count($fallbackImages)] }}"
                                alt="{{ $content['image_alt'] ?? $tournament->title }}"
                                class="w-full h-full object-cover"
                            >
                            <div class="absolute top-3 left-3 flex items-center gap-2">
                                <span class="bg-gold text-black text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">
                                    TURNAMEN
                                </span>
                                <span class="bg-black/75 backdrop-blur-sm text-white site-on-photo text-[10px] font-medium px-2.5 py-1 rounded border border-white/15">
                                    {{ $statusBadge }}
                                </span>
                            </div>
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="font-semibold text-gold">{{ !empty($content['categories']) ? 'Kategori '.$content['categories'] : ($content['organizer'] ?? 'Timore Soccer School') }}</span>
                                </div>
                                <h3 class="font-bold text-lg text-white">
                                    @if($registrationOpen)
                                        <a href="{{ $tournamentUrl }}" class="hover:underline">{{ $tournament->title }}</a>
                                    @else
                                        {{ $tournament->title }}
                                    @endif
                                </h3>
                                <p class="text-xs text-gray-400 leading-relaxed mt-2">
                                    {{ $content['summary'] ?? data_get($tournament->payload, 'notes') ?: 'Turnamen resmi Timore Soccer School.' }}
                                </p>
                                <div class="mt-4 space-y-1.5 text-xs text-gray-300">
                                    @if ($tournament->date)
                                        <div class="flex items-center gap-2">
                                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                            <span>{{ $tournament->date->locale('id')->translatedFormat('d M Y') }}</span>
                                        </div>
                                    @endif
                                    @if ($tournament->subtitle)
                                        <div class="flex items-center gap-2">
                                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                            <span>{{ $tournament->subtitle }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ $registrationOpen ? $tournamentUrl.'#daftar-tim' : $tournamentUrl }}" @class(['site-button mt-5 w-full', 'site-button--primary' => $registrationOpen])>
                                {{ $registrationOpen ? 'Daftar Tim' : 'Info Turnamen' }} &rarr;
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-3 bg-dark-card border border-dark-border rounded-xl p-8 text-center text-sm text-gray-400">
                        Belum ada turnamen yang dipublikasikan.
                    </div>
                @endforelse
            </div>

            <!-- Bottom Section Bar -->
            <div class="mt-7 pt-5 border-t border-dark-border/60">
                <p class="text-xs text-gray-400">
                    Semua jadwal turnamen resmi diumumkan secara berkala oleh Sekretariat SSB Timore.
                </p>
            </div>
        </div>
    </section>

    <!-- =========================================================
         4. PROFIL PELATIH
    ========================================================== -->
    <section id="profil-pelatih" class="py-12 sm:py-16 scroll-mt-20">
        <div data-live="profil-pelatih" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Header -->
            <div class="pb-6 border-b border-dark-border mb-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <h2 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase">
                            PROFIL COACH / PELATIH
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-400 mt-2 max-w-2xl leading-relaxed">
                            Dipandu langsung oleh jajaran pelatih berlisensi resmi federasi (AFC &amp; PSSI) dengan rekam jejak profesional dalam membentuk disiplin, karakter, dan teknik dasar calon atlet sepak bola masa depan.
                        </p>
                    </div>
                    <a href="{{ route('public.coaches') }}" class="site-button shrink-0">LIHAT SEMUA &rarr;</a>
                </div>
            </div>

            <!-- Coach Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse ($coaches as $cIdx => $coach)
                    @php
                        $cInfo = data_get($coach->payload, 'content', []);
                        $cCover = data_get($coach->payload, 'cover');
                        $coachFallbacks = [
                            'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=300&q=80',
                            'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=300&q=80',
                        ];
                        $cBirthDate = !empty($cInfo['birth_date'])
                            ? \Illuminate\Support\Carbon::parse($cInfo['birth_date'])->locale('id')->translatedFormat('d F Y')
                            : null;
                        $cBirthLine = trim(($cInfo['birth_place'] ?? '').(!empty($cInfo['birth_place']) && $cBirthDate ? ', ' : '').($cBirthDate ?? ''));
                        $cCareers = array_filter(\App\Models\AdminContentFields::coachExperienceGroups($cInfo));
                        $coachFields = \App\Models\AdminContentFields::for('coaches');
                    @endphp
                    <div class="bg-dark-card border border-dark-border hover:border-gold/40 rounded-xl p-4 sm:p-5 flex gap-4 sm:gap-5 items-start transition">
                        <img
                            src="{{ $cCover ? $coach->publicCoverUrl() : $coachFallbacks[$cIdx % count($coachFallbacks)] }}"
                            alt="{{ $cInfo['image_alt'] ?? $coach->title }}"
                            class="w-24 h-36 sm:w-32 sm:h-44 rounded-xl object-cover object-top shrink-0 bg-dark-input border border-dark-border"
                        >
                        <div class="min-w-0 flex-1">
                            @if ($coach->subtitle)
                                <span class="inline-block bg-gold/15 border border-gold/40 text-gold text-[10px] font-bold tracking-wider uppercase px-2.5 py-0.5 rounded">
                                    {{ $coach->subtitle }}
                                </span>
                            @endif
                            <h3 class="font-display font-extrabold text-xl sm:text-2xl tracking-wide text-white uppercase mt-1.5">{{ $coach->title }}</h3>
                            @if ($cBirthLine !== '')
                                <p class="inline-flex items-center gap-1.5 text-xs text-gray-400 mt-1">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span>{{ $cBirthLine }}</span>
                                </p>
                            @endif
                            @if (!empty($cInfo['groups']))
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    <span class="bg-dark-input border border-dark-border text-gray-200 text-[10px] font-semibold px-2 py-0.5 rounded">{{ $cInfo['groups'] }}</span>
                                </div>
                            @endif

                            @forelse ($cCareers as $category => $cCareer)
                                <div class="mt-3 pt-3 border-t border-dark-border/70">
                                    <p class="text-[10px] font-bold tracking-wider text-gold uppercase mb-1.5">{{ $coachFields[$category][0] }}</p>
                                    <ul class="space-y-1 text-xs text-gray-300">
                                        @foreach (array_slice($cCareer, 0, 3) as $exp)
                                            <li class="flex items-start gap-2">
                                                <span class="w-1.5 h-1.5 rounded-full bg-gold/80 shrink-0 mt-1.5"></span>
                                                <span>
                                                    {{ $exp['role'] ?? '' }}
                                                    @if (!empty($exp['organization']))
                                                        <span class="text-gray-400">&bull; {{ $exp['organization'] }}</span>
                                                    @endif
                                                    @if (!empty($exp['period']))
                                                        <span class="text-gray-500">({{ $exp['period'] }})</span>
                                                    @endif
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @empty
                                @if (!empty($cInfo['summary']))
                                    <p class="text-xs text-gray-400 leading-relaxed mt-3 pt-3 border-t border-dark-border/70">
                                        {{ $cInfo['summary'] }}
                                    </p>
                                @endif
                            @endforelse
                        </div>
                    </div>
                @empty
                    <div class="md:col-span-2 bg-dark-card border border-dark-border rounded-xl p-8 text-center text-sm text-gray-400">
                        Profil pelatih yang dipublikasikan belum tersedia.
                    </div>
                @endforelse
            </div>

            <!-- Bottom Section Bar -->
            <div class="mt-7">
                <p class="text-xs text-gray-400">
                    * Seluruh pelatih telah tersertifikasi resmi dan menerapkan kurikulum pembinaan terstandar nasional.
                </p>
            </div>
        </div>
    </section>

    <!-- =========================================================
         5. PRESTASI SSB
    ========================================================== -->
    <section id="prestasi-ssb" class="py-12 sm:py-16 scroll-mt-20">
        <div data-live="prestasi-ssb" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-5 pb-6 border-b border-dark-border mb-8">
                <div>
                    <div class="inline-flex items-center gap-1.5 text-gold text-[11px] font-bold tracking-wider uppercase mb-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                        </svg>
                        <span>PENCAPAIAN &amp; KEBANGGAAN</span>
                    </div>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase">
                        PRESTASI SSB
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-400 mt-1">
                        Perjalanan, perjuangan, dan pencapaian Timore Soccer School dalam membina pemain muda.
                    </p>
                </div>
                <a href="{{ route('public.achievements') }}" class="site-button shrink-0">LIHAT SEMUA &rarr;</a>
            </div>

            <!-- Achievement Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @forelse ($achievements as $aIdx => $achievement)
                    @php
                        $aGroup = $achievement->achievementGroup();
                        $aSummary = $achievement->achievementDescription();
                        $aCover = data_get($achievement->payload, 'cover');
                        $achFallbacks = [
                            'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=700&q=80',
                            'https://images.unsplash.com/photo-1579952363873-27f3bade9f55?auto=format&fit=crop&w=700&q=80',
                            'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=700&q=80',
                        ];
                    @endphp
                    <article class="bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                        <div class="relative h-48 overflow-hidden">
                            <img
                                src="{{ $aCover ? $achievement->publicCoverUrl() : $achFallbacks[$aIdx % count($achFallbacks)] }}"
                                alt="{{ $achievement->title }}"
                                class="w-full h-full object-cover"
                            >
                            <span class="absolute top-3 left-3 bg-gold text-black text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">
                                PRESTASI
                            </span>
                        </div>
                        <div class="p-5 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($aGroup)
                                    <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">{{ $studentClasses[$aGroup] ?? $aGroup }}</span>
                                @endif
                                @if ($achievement->date)
                                    <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">{{ $achievement->date->year }}</span>
                                @endif
                            </div>
                            <h3 class="font-bold text-base sm:text-lg text-white mt-3">{{ $achievement->title }}</h3>
                            @if ($achievement->subtitle)
                                <p class="inline-flex items-center gap-1.5 text-xs text-gray-400 mt-1">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                                    <span>{{ $achievement->subtitle }}</span>
                                </p>
                            @endif
                            <p class="text-xs text-gray-400 leading-relaxed mt-3">
                                {{ $aSummary ?: 'Pencapaian resmi Timore Soccer School.' }}
                            </p>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-3 bg-dark-card border border-dark-border rounded-xl p-8 text-center text-sm text-gray-400">
                        Belum ada data prestasi yang dipublikasikan.
                    </div>
                @endforelse
            </div>

            <p class="text-xs text-gray-500 mt-6">
                Data prestasi bersumber langsung dari catatan resmi manajemen Timore Soccer School.
            </p>
        </div>
    </section>

    @include('partials.footer')
    @include('partials.live-refresh')

    <!-- =========================================================
         JAVASCRIPT INTERAKTIVITAS
    ========================================================== -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', () => {
                    const isHidden = mobileMenu.classList.toggle('hidden');
                    mobileMenuBtn.setAttribute('aria-expanded', String(!isHidden));
                });
                mobileMenu.querySelectorAll('a').forEach(link => {
                    link.addEventListener('click', () => {
                        mobileMenu.classList.add('hidden');
                        mobileMenuBtn.setAttribute('aria-expanded', 'false');
                    });
                });
            }

            const sections = document.querySelectorAll('section[id]');
            const navLinks = document.querySelectorAll('.nav-link');

            window.addEventListener('scroll', () => {
                let current = 'beranda';
                sections.forEach(section => {
                    const sectionTop = section.offsetTop - 130;
                    if (window.scrollY >= sectionTop) {
                        current = section.getAttribute('id');
                    }
                });

                navLinks.forEach(link => {
                    const target = link.getAttribute('data-nav');
                    const indicator = link.querySelector('.nav-indicator');
                    if (target === current) {
                        link.classList.remove('text-gray-300');
                        link.classList.add('text-gold', 'font-semibold');
                        if (indicator) indicator.classList.remove('hidden');
                    } else {
                        link.classList.remove('text-gold', 'font-semibold');
                        link.classList.add('text-gray-300');
                        if (indicator) indicator.classList.add('hidden');
                    }
                });
            });
        });
    </script>
</body>
</html>
