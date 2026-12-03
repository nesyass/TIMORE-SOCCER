<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $coach['name'] }} - Profil Pelatih Timore Soccer School</title>

    <!-- Google Fonts: Barlow Condensed & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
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
</head>
<body class="bg-dark-bg text-white font-sans antialiased selection:bg-gold selection:text-black">

    <!-- =========================================================
         NAVBAR
    ========================================================== -->
    <header class="sticky top-0 z-50 bg-dark-bg/95 backdrop-blur-md border-b border-dark-border/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            
            <!-- Brand Logo -->
            <a href="{{ url('/') }}" class="flex items-center gap-3 shrink-0">
                <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white p-1 flex items-center justify-center shadow-md overflow-hidden">
                    <img 
                        src="{{ asset('images/logo-timore.png') }}" 
                        alt="Logo Timore Soccer School" 
                        class="w-full h-full object-contain"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                    >
                    <div class="hidden w-full h-full rounded-lg bg-neutral-900 border border-gold items-center justify-center text-gold font-display font-extrabold text-sm">
                        TSS
                    </div>
                </div>
                <div class="leading-tight">
                    <span class="block font-display font-extrabold text-lg sm:text-xl tracking-wide text-white uppercase">
                        TIMORE SOCCER SCHOOL
                    </span>
                    <span class="block text-[9px] sm:text-[10px] font-semibold tracking-[0.12em] text-gold uppercase">
                        PUSAT PEMBINAAN SEPAKBOLA UNGGUL
                    </span>
                </div>
            </a>

            <!-- Desktop Navigation Links -->
            <nav class="hidden lg:flex items-center gap-7 text-[13px] font-medium">
                <a href="{{ url('/#beranda') }}" class="relative py-1 text-gray-300 hover:text-white transition">
                    Beranda
                </a>
                <a href="{{ url('/#jadwal-latihan') }}" class="relative py-1 text-gray-300 hover:text-white transition">
                    Jadwal Latihan
                </a>
                <a href="{{ url('/#turnamen-event') }}" class="relative py-1 text-gray-300 hover:text-white transition">
                    Turnamen &amp; Event
                </a>
                <a href="{{ url('/#profil-pelatih') }}" class="relative py-1 text-gold font-semibold transition">
                    Profil Pelatih
                    <span class="absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="{{ url('/#prestasi-ssb') }}" class="relative py-1 text-gray-300 hover:text-white transition">
                    Prestasi SSB
                </a>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2.5">
                <a href="{{ url('/#daftar-online') }}" class="bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-xs sm:text-sm tracking-wider uppercase px-4 sm:px-5 py-2.5 rounded-lg transition shadow-[0_4px_16px_rgba(246,185,38,0.25)]">
                    DAFTAR ONLINE
                </a>
                <a href="{{ url('/login') }}" title="Masuk ke Akun" class="w-10 h-10 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-gray-300 hover:text-gold flex items-center justify-center transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
                <button type="button" id="mobileMenuBtn" class="lg:hidden w-10 h-10 rounded-lg bg-dark-card border border-dark-border text-gray-300 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown -->
        <div id="mobileMenu" class="hidden lg:hidden bg-dark-surface border-t border-dark-border px-4 py-4 space-y-2.5 text-sm">
            <a href="{{ url('/#beranda') }}" class="block py-1.5 text-gray-300 hover:text-gold">Beranda</a>
            <a href="{{ url('/#jadwal-latihan') }}" class="block py-1.5 text-gray-300 hover:text-gold">Jadwal Latihan</a>
            <a href="{{ url('/#turnamen-event') }}" class="block py-1.5 text-gray-300 hover:text-gold">Turnamen &amp; Event</a>
            <a href="{{ url('/#profil-pelatih') }}" class="block py-1.5 text-gold font-semibold">Profil Pelatih</a>
            <a href="{{ url('/#prestasi-ssb') }}" class="block py-1.5 text-gray-300 hover:text-gold">Prestasi SSB</a>
        </div>
    </header>

    <!-- =========================================================
         BREADCRUMB & BACK BUTTON
    ========================================================== -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[11px] font-bold tracking-wider uppercase">
                <a href="{{ url('/') }}" class="text-gray-400 hover:text-white transition">BERANDA</a>
                <span class="text-gray-600">&rsaquo;</span>
                <a href="{{ url('/#profil-pelatih') }}" class="text-gray-400 hover:text-white transition">PROFIL PELATIH</a>
                <span class="text-gray-600">&rsaquo;</span>
                <span class="text-gold">DETAIL COACH</span>
            </nav>

            <!-- Back Button -->
            <a href="{{ url('/#profil-pelatih') }}" class="inline-flex items-center gap-2 bg-dark-card hover:bg-dark-input border border-dark-border hover:border-gold/50 text-gray-200 hover:text-white text-[11px] font-bold tracking-wider uppercase px-3.5 py-2 rounded-lg transition self-start sm:self-auto">
                <span>&larr;</span>
                <span>KEMBALI KE PROFIL PELATIH</span>
            </a>
        </div>
    </div>

    <!-- =========================================================
         MAIN COACH PROFILE CONTENT
    ========================================================== -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        
        <!-- HERO COACH HEADER -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center pt-2">
            
            <!-- Left Portrait Photo -->
            <div class="lg:col-span-4">
                <div class="rounded-2xl overflow-hidden border border-dark-border bg-dark-card shadow-[0_20px_50px_rgba(0,0,0,0.55)] aspect-[4/4.3] max-w-md mx-auto lg:max-w-none">
                    <img 
                        src="{{ $coach['photo'] }}" 
                        onerror="this.src='https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=800&q=85'"
                        alt="{{ $coach['name'] }}" 
                        class="w-full h-full object-cover object-top"
                    >
                </div>
            </div>

            <!-- Right Identity & CTAs -->
            <div class="lg:col-span-8">
                <!-- Badges -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="bg-gold text-black text-[10px] font-extrabold tracking-wider uppercase px-3 py-1 rounded">
                        {{ $coach['role_badge'] }}
                    </span>
                    <span class="bg-dark-card border border-dark-border text-gray-200 text-[10px] font-bold tracking-wider uppercase px-3 py-1 rounded">
                        {{ $coach['age_group_badge'] }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-dark-card border border-dark-border text-gold text-[10px] font-bold tracking-wider uppercase px-3 py-1 rounded">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                        <span>{{ $coach['license_badge'] }}</span>
                    </span>
                </div>

                <!-- Coach Name -->
                <h1 class="mt-4 font-display font-extrabold text-4xl sm:text-5xl lg:text-[56px] leading-[1.05] tracking-wide text-white uppercase">
                    {{ $coach['name'] }}
                </h1>

                <!-- Subtitle -->
                <p class="mt-1.5 text-xs sm:text-[13px] font-semibold tracking-[0.08em] text-gray-400 uppercase">
                    {{ $coach['subtitle'] }}
                </p>

                <!-- Summary Bio -->
                <p class="mt-5 text-sm sm:text-[15px] text-gray-300 leading-relaxed max-w-2xl">
                    {{ $coach['short_bio'] }}
                </p>

                <!-- Action Buttons -->
                <div class="mt-7 flex flex-wrap items-center gap-3.5">
                    <a href="{{ url('/#daftar-online') }}" class="bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-xs sm:text-sm tracking-wider uppercase px-6 py-3.5 rounded-lg shadow-[0_6px_24px_rgba(246,185,38,0.28)] hover:shadow-[0_6px_28px_rgba(246,185,38,0.42)] inline-flex items-center gap-2 transition">
                        <span>KONSULTASI PROGRAM PELATIHAN</span>
                        <span>&rarr;</span>
                    </a>

                    <a href="{{ url('/#jadwal-latihan') }}" class="bg-dark-card hover:bg-dark-input border border-dark-border hover:border-gold/50 text-gray-200 hover:text-white font-display font-bold text-xs sm:text-sm tracking-wider uppercase px-5 py-3.5 rounded-lg inline-flex items-center gap-2 transition">
                        <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>LIHAT JADWAL SESI LATIHAN</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- =====================================================
             SECTION: TENTANG COACH
        ====================================================== -->
        <section class="mt-12">
            <div class="flex items-center gap-3 mb-4">
                <span class="w-1 h-6 bg-gold rounded-full shrink-0"></span>
                <h2 class="font-display font-extrabold text-2xl sm:text-[26px] tracking-wide text-white uppercase">
                    {{ $coach['about_title'] }}
                </h2>
            </div>

            <div class="bg-dark-card border border-dark-border rounded-xl p-6 sm:p-7">
                <p class="text-sm sm:text-[15px] text-gray-300 leading-relaxed">
                    {{ $coach['about_text'] }}
                </p>
            </div>
        </section>

        <hr class="border-dark-border/80 my-10">

        <!-- =====================================================
             SECTION: RIWAYAT / CV PELATIH
        ====================================================== -->
        <section>
            <!-- Top Row Title + Verified Badge -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl tracking-wide text-white uppercase">
                        RIWAYAT / CV PELATIH
                    </h2>
                </div>

                <div class="inline-flex items-center gap-2 bg-dark-card border border-dark-border rounded-lg px-3.5 py-2 text-[10px] font-bold tracking-wider text-gray-200 uppercase self-start sm:self-auto">
                    <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <path d="m9 12 2 2 4-4"></path>
                    </svg>
                    <span>TERVERIFIKASI TIMORE SOCCER SCHOOL</span>
                </div>
            </div>

            <!-- 1. PENGALAMAN KEPELATIHAN (FULL WIDTH CARD) -->
            <div class="bg-dark-card border border-dark-border rounded-2xl p-6 sm:p-7">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-dark-border/80 mb-5">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="8" r="7"></circle>
                            <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                        </svg>
                        <h3 class="font-display font-extrabold text-lg sm:text-xl tracking-wide text-white uppercase">
                            PENGALAMAN KEPELATIHAN
                        </h3>
                    </div>
                    <span class="text-[10px] font-bold tracking-widest text-gray-500 uppercase">
                        KARIER PEMBINAAN &amp; KLUB
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($coach['experiences'] as $exp)
                        <div class="bg-dark-surface border {{ !empty($exp['is_current']) ? 'border-gold/50' : 'border-dark-border' }} rounded-xl p-5 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold tracking-wider uppercase {{ !empty($exp['is_current']) ? 'text-gold' : 'text-gray-400' }}">
                                        @if (!empty($exp['is_current']))
                                            <span class="w-1.5 h-1.5 rounded-full bg-gold"></span>
                                        @endif
                                        <span>{{ $exp['period'] }}</span>
                                    </span>
                                    <span class="bg-dark-input border border-dark-border text-gray-300 text-[9px] font-bold tracking-wider uppercase px-2 py-0.5 rounded">
                                        {{ $exp['badge'] }}
                                    </span>
                                </div>

                                <h4 class="font-bold text-sm sm:text-[15px] text-white leading-snug">
                                    {{ $exp['title'] }}
                                </h4>
                            </div>

                            <div class="mt-5 pt-3 border-t border-dark-border/70 flex items-center justify-between gap-2 text-xs">
                                <span class="font-semibold {{ !empty($exp['is_current']) ? 'text-gold' : 'text-gray-300' }}">
                                    {{ $exp['organization'] }}
                                </span>
                                <span class="text-[10px] font-bold tracking-wider text-gray-500 uppercase">
                                    {{ $exp['type'] }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 2. 2x2 GRID: LISENSI, KEGIATAN, SERTIFIKAT, PENDIDIKAN -->
            <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <!-- Card A: LISENSI KEPELATIHAN -->
                <div class="bg-dark-card border border-dark-border rounded-2xl p-6">
                    <div class="flex items-center gap-2 pb-4 border-b border-dark-border/80 mb-4">
                        <svg class="w-4 h-4 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                        <h3 class="font-display font-extrabold text-lg sm:text-xl tracking-wide text-white uppercase">
                            LISENSI KEPELATIHAN
                        </h3>
                    </div>

                    <div class="space-y-3">
                        @foreach ($coach['licenses'] as $license)
                            <div class="bg-dark-surface border border-dark-border rounded-xl px-4 py-3.5 flex items-center justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <svg class="w-4 h-4 text-gold shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                        <path d="m9 12 2 2 4-4"></path>
                                    </svg>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-xs sm:text-sm text-white truncate">{{ $license['title'] }}</p>
                                        <p class="text-[11px] text-gray-400 mt-0.5">{{ $license['issuer'] }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-[10px] font-bold tracking-wider px-2.5 py-1 rounded {{ !empty($license['highlight']) ? 'bg-gold/15 border border-gold/40 text-gold' : 'bg-dark-input border border-dark-border text-gray-400' }}">
                                    {{ $license['year'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Card B: KEGIATAN / PENGALAMAN YANG PERNAH DIIKUTI -->
                <div class="bg-dark-card border border-dark-border rounded-2xl p-6">
                    <div class="flex items-center gap-2 pb-4 border-b border-dark-border/80 mb-4">
                        <svg class="w-4 h-4 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <h3 class="font-display font-extrabold text-lg sm:text-xl tracking-wide text-white uppercase">
                            KEGIATAN / PENGALAMAN YANG PERNAH DIIKUTI
                        </h3>
                    </div>

                    <div class="space-y-3">
                        @foreach ($coach['activities'] as $activity)
                            <div class="bg-dark-surface border border-dark-border rounded-xl px-4 py-3 flex items-center justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    <svg class="w-4 h-4 text-gold shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                        <line x1="16" y1="2" x2="16" y2="6"></line>
                                        <line x1="8" y1="2" x2="8" y2="6"></line>
                                        <line x1="3" y1="10" x2="21" y2="10"></line>
                                    </svg>
                                    <p class="font-medium text-xs sm:text-[13px] text-gray-200 leading-snug">
                                        {{ $activity['title'] }}
                                    </p>
                                </div>
                                <span class="shrink-0 bg-dark-input border border-dark-border text-gray-400 text-[10px] font-bold tracking-wider px-2.5 py-1 rounded">
                                    {{ $activity['year'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Card C: SERTIFIKAT / PENGHARGAAN -->
                <div class="bg-dark-card border border-dark-border rounded-2xl p-6">
                    <div class="flex items-center gap-2 pb-4 border-b border-dark-border/80 mb-4">
                        <svg class="w-4 h-4 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                        </svg>
                        <h3 class="font-display font-extrabold text-lg sm:text-xl tracking-wide text-white uppercase">
                            SERTIFIKAT / PENGHARGAAN
                        </h3>
                    </div>

                    <div class="space-y-3">
                        @foreach ($coach['awards'] as $award)
                            <div class="bg-dark-surface border border-dark-border rounded-xl px-4 py-3.5 flex items-center justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <svg class="w-4 h-4 text-gold shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="8" r="7"></circle>
                                        <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                                    </svg>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-xs sm:text-sm text-white truncate">{{ $award['title'] }}</p>
                                        <p class="text-[11px] text-gray-400 mt-0.5">{{ $award['event'] }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-[10px] font-bold tracking-wider px-2.5 py-1 rounded {{ !empty($award['highlight']) ? 'bg-gold/15 border border-gold/40 text-gold' : 'bg-dark-input border border-dark-border text-gray-400' }}">
                                    {{ $award['year'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Card D: PENDIDIKAN & KOMPETENSI RELEVAN -->
                <div class="bg-dark-card border border-dark-border rounded-2xl p-6">
                    <div class="flex items-center gap-2 pb-4 border-b border-dark-border/80 mb-4">
                        <svg class="w-4 h-4 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                        </svg>
                        <h3 class="font-display font-extrabold text-lg sm:text-xl tracking-wide text-white uppercase">
                            PENDIDIKAN &amp; KOMPETENSI RELEVAN
                        </h3>
                    </div>

                    <div class="space-y-3">
                        @foreach ($coach['educations'] as $edu)
                            <div class="bg-dark-surface border border-dark-border rounded-xl px-4 py-3.5 flex items-center justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <svg class="w-4 h-4 text-gold shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                                    </svg>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-xs sm:text-sm text-white truncate">{{ $edu['title'] }}</p>
                                        <p class="text-[11px] text-gray-400 mt-0.5">{{ $edu['institution'] }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-[10px] font-bold tracking-wider uppercase px-2.5 py-1 rounded {{ !empty($edu['highlight']) ? 'bg-gold/15 border border-gold/40 text-gold' : 'bg-dark-input border border-dark-border text-gray-400' }}">
                                    {{ $edu['year'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

            </div>
        </section>

    </main>

    <!-- =========================================================
         FOOTER
    ========================================================== -->
    <footer class="border-t border-dark-border/80 bg-dark-bg pt-12 pb-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                
                <!-- Column 1: Brand -->
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-gold"></span>
                        <h3 class="font-display font-extrabold text-lg tracking-wide text-white uppercase">
                            TIMORE SOCCER SCHOOL
                        </h3>
                    </div>
                    <p class="text-xs text-gray-400 leading-relaxed mt-3">
                        Akademi sepakbola usia dini &amp; remaja berstandar federasi dengan kurikulum technical mastery, sports telemetry, dan pengembangan karakter juara.
                    </p>
                    <div class="flex flex-wrap gap-2 mt-4">
                        <span class="bg-dark-card border border-dark-border text-gray-300 text-[10px] font-bold tracking-wider uppercase px-2.5 py-1 rounded">
                            AFILIASI PSSI
                        </span>
                        <span class="bg-dark-card border border-dark-border text-gray-300 text-[10px] font-bold tracking-wider uppercase px-2.5 py-1 rounded">
                            LICENCED AFC COACHES
                        </span>
                    </div>
                </div>

                <!-- Column 2: Program Pelatihan -->
                <div>
                    <h4 class="font-display font-extrabold text-base tracking-wide text-white uppercase">
                        PROGRAM PELATIHAN
                    </h4>
                    <ul class="mt-3 space-y-2 text-xs text-gray-400">
                        <li><a href="{{ url('/#daftar-online') }}" class="hover:text-gold transition">Grassroots Development (U-8 &amp; U-10)</a></li>
                        <li><a href="{{ url('/#daftar-online') }}" class="hover:text-gold transition">Junior Elite Pathway (U-12)</a></li>
                        <li><a href="{{ url('/#daftar-online') }}" class="hover:text-gold transition">Youth Championship Prep (U-14 &amp; U-16)</a></li>
                        <li><a href="{{ url('/#daftar-online') }}" class="hover:text-gold transition">Goalkeeper Academy Intensive</a></li>
                    </ul>
                </div>

                <!-- Column 3: Sekretariat & Lapangan -->
                <div>
                    <h4 class="font-display font-extrabold text-base tracking-wide text-white uppercase">
                        SEKRETARIAT &amp; LAPANGAN
                    </h4>
                    <ul class="mt-3 space-y-2.5 text-xs text-gray-400">
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-gold shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Kompleks Olahraga Gelora Timore, Jl. Garuda Mas No. 12, Sektor Rumput Sintetis Standar FIFA</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            <span>+62 (021) 7890-2025</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            <span>sekretariat@timoresoccer.id</span>
                        </li>
                    </ul>
                </div>

                <!-- Column 4: Kanal Resmi -->
                <div>
                    <h4 class="font-display font-extrabold text-base tracking-wide text-white uppercase">
                        KANAL RESMI
                    </h4>
                    <p class="text-xs text-gray-400 leading-relaxed mt-3">
                        Ikuti liputan laga, jadwal turnamen regional, dan sorotan pemain muda kami.
                    </p>
                    <div class="flex items-center gap-2.5 mt-4">
                        <a href="#" aria-label="Website" class="w-9 h-9 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-gray-300 hover:text-gold flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        </a>
                        <a href="#" aria-label="YouTube" class="w-9 h-9 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-gray-300 hover:text-gold flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                        </a>
                        <a href="#" aria-label="Instagram" class="w-9 h-9 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-gray-300 hover:text-gold flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                        </a>
                        <a href="#" aria-label="Share" class="w-9 h-9 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-gray-300 hover:text-gold flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', () => {
                    mobileMenu.classList.toggle('hidden');
                });
            }
        });
    </script>
</body>
</html>