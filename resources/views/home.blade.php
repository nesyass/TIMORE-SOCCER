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
            <a href="#beranda" class="flex items-center gap-3 shrink-0">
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
            <nav id="mainNav" class="hidden lg:flex items-center gap-7 text-[13px] font-medium">
                <a href="#beranda" data-nav="beranda" class="nav-link relative py-1 text-gold font-semibold transition">
                    Beranda
                    <span class="nav-indicator absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#jadwal-latihan" data-nav="jadwal-latihan" class="nav-link relative py-1 text-gray-300 hover:text-white transition">
                    Jadwal Latihan
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#turnamen-event" data-nav="turnamen-event" class="nav-link relative py-1 text-gray-300 hover:text-white transition">
                    Turnamen &amp; Event
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#profil-pelatih" data-nav="profil-pelatih" class="nav-link relative py-1 text-gray-300 hover:text-white transition">
                    Profil Pelatih
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#prestasi-ssb" data-nav="prestasi-ssb" class="nav-link relative py-1 text-gray-300 hover:text-white transition">
                    Prestasi SSB
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2.5">
                <a href="#daftar-online" class="bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-xs sm:text-sm tracking-wider uppercase px-4 sm:px-5 py-2.5 rounded-lg transition shadow-[0_4px_16px_rgba(246,185,38,0.25)]">
                    DAFTAR ONLINE
                </a>
                <a href="{{ url('/login') }}" title="Masuk ke Akun" class="w-10 h-10 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-gray-300 hover:text-gold flex items-center justify-center transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
                <!-- Mobile Menu Button -->
                <button type="button" id="mobileMenuBtn" class="lg:hidden w-10 h-10 rounded-lg bg-dark-card border border-dark-border text-gray-300 flex items-center justify-center">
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
            <a href="#turnamen-event" class="block py-1.5 text-gray-300 hover:text-gold">Turnamen &amp; Event</a>
            <a href="#profil-pelatih" class="block py-1.5 text-gray-300 hover:text-gold">Profil Pelatih</a>
            <a href="#prestasi-ssb" class="block py-1.5 text-gray-300 hover:text-gold">Prestasi SSB</a>
        </div>
    </header>

    <!-- =========================================================
         1. BERANDA (HERO SECTION)
    ========================================================== -->
    <section id="beranda" class="relative overflow-hidden border-b border-dark-border/60">
        <!-- Background Image + Gradient Overlay -->
        <div class="absolute inset-0 z-0">
            <img 
                src="{{ asset('images/hero-soccer.jpg') }}" 
                onerror="this.src='https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=1920&q=80'"
                alt="Latihan Timore Soccer School" 
                class="w-full h-full object-cover object-center opacity-45"
            >
            <div class="absolute inset-0 bg-gradient-to-r from-[#0B0E14] via-[#0B0E14]/90 to-[#0B0E14]/35"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#0B0E14] via-transparent to-[#0B0E14]/50"></div>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-12 sm:pt-20 sm:pb-16">
            <!-- Top Badge -->
            <div class="inline-flex items-center gap-2 bg-dark-card/90 border border-dark-border rounded-full px-3.5 py-1.5 mb-6">
                <span class="w-2 h-2 rounded-full bg-gold"></span>
                <span class="text-[10px] sm:text-[11px] font-bold tracking-[0.12em] text-gold uppercase">
                    SSB TIMORE SELEKSI &amp; PENDAFTARAN 2025
                </span>
            </div>

            <!-- Hero Heading -->
            <h1 class="font-display font-extrabold text-4xl sm:text-6xl lg:text-[64px] leading-[1.05] tracking-tight text-white uppercase max-w-2xl">
                MEMBINA TALENTA MUDA SEPAKBOLA, MENCETAK GENERASI JUARA
            </h1>

            <!-- Hero Description -->
            <p class="mt-5 text-sm sm:text-base text-gray-300 leading-relaxed max-w-xl">
                Akademi pembinaan sepak bola usia dini dan remaja (U-8 s/d U-16) berstandar federasi dengan kurikulum berjenjang, pelatih berlisensi resmi AFC/PSSI, serta fasilitas lapangan sintetis standar FIFA.
            </p>

            <!-- 4 Highlight Feature Cards -->
            <div class="mt-12 sm:mt-16 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Card 1 -->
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
                        <p class="font-display font-extrabold text-base tracking-wide text-white uppercase">18+ GELAR JUARA</p>
                        <p class="text-xs text-gray-400">Turnamen Kota &amp; Nasional</p>
                    </div>
                </div>

                <!-- Card 2 -->
                <div class="bg-dark-card/90 backdrop-blur-sm border border-dark-border rounded-xl p-4 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-dark-input border border-dark-border text-gold flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="font-display font-extrabold text-base tracking-wide text-white uppercase">100% AFC &amp; PSSI</p>
                        <p class="text-xs text-gray-400">Pelatih Resmi Berlisensi</p>
                    </div>
                </div>

                <!-- Card 3 -->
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
                        <p class="font-display font-extrabold text-base tracking-wide text-white uppercase">3 HARI WEEKEND</p>
                        <p class="text-xs text-gray-400">Jumat, Sabtu &amp; Minggu</p>
                    </div>
                </div>

                <!-- Card 4 -->
                <div class="bg-dark-card/90 backdrop-blur-sm border border-dark-border rounded-xl p-4 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-dark-input border border-dark-border text-gold flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polygon points="12 6 15.5 9.5 14 14 10 14 8.5 9.5 12 6"></polygon>
                        </svg>
                    </div>
                    <div>
                        <p class="font-display font-extrabold text-base tracking-wide text-white uppercase">FREE TRIAL SESI</p>
                        <p class="text-xs text-gray-400">Uji Coba Latihan Gratis</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         2. JADWAL LATIHAN
    ========================================================== -->
    <section id="jadwal-latihan" class="py-14 sm:py-16 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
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
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl tracking-wide text-white uppercase">
                        JADWAL LATIHAN AKHIR PEKAN
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-400 mt-1">
                        Sesi latihan teratur setiap Jumat, Sabtu, dan Minggu di Lapangan Utama
                    </p>
                </div>

                <!-- Schedule Rows -->
                <div class="space-y-4">
                    
                    <!-- Row 1: Regular Training U-10 -->
                    <div class="bg-dark-card border border-dark-border/90 hover:border-gold/40 rounded-xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 transition">
                        <div class="flex items-start sm:items-center gap-4">
                            <img 
                                src="{{ asset('images/training-u10.jpg') }}" 
                                onerror="this.src='https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=300&q=80'"
                                alt="Regular Training U-10" 
                                class="w-20 h-20 sm:w-24 sm:h-20 rounded-lg object-cover shrink-0"
                            >
                            <div>
                                <h3 class="font-bold text-base sm:text-lg text-white">Regular Training U-10</h3>
                                <p class="text-xs text-gray-400 mb-2.5">Kelompok usia 8–10 tahun</p>
                                <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-gray-300">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                        Jumat
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        15.30–17.00 WIB
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                        Lapangan Utama Sintetis
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                        Coach Andi Pratama
                                    </span>
                                </div>
                            </div>
                        </div>
                        <a href="#daftar-online" onclick="selectProgram('U-8 & U-10 (Grassroots Development)')" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-gold hover:text-gold-hover shrink-0 self-end md:self-center transition">
                            <span>Daftar Sesi</span>
                            <span>&rarr;</span>
                        </a>
                    </div>

                    <!-- Row 2: Development Training U-12 -->
                    <div class="bg-dark-card border border-dark-border/90 hover:border-gold/40 rounded-xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 transition">
                        <div class="flex items-start sm:items-center gap-4">
                            <img 
                                src="{{ asset('images/training-u12.jpg') }}" 
                                onerror="this.src='https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=300&q=80'"
                                alt="Development Training U-12" 
                                class="w-20 h-20 sm:w-24 sm:h-20 rounded-lg object-cover shrink-0"
                            >
                            <div>
                                <h3 class="font-bold text-base sm:text-lg text-white">Development Training U-12</h3>
                                <p class="text-xs text-gray-400 mb-2.5">Kelompok usia 11–12 tahun</p>
                                <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-gray-300">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                        Sabtu
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        08.00–10.00 WIB
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                        Lapangan Utama Sintetis
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                        Coach Budi Santoso
                                    </span>
                                </div>
                            </div>
                        </div>
                        <a href="#daftar-online" onclick="selectProgram('Junior Elite Pathway (U-12)')" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-gold hover:text-gold-hover shrink-0 self-end md:self-center transition">
                            <span>Daftar Sesi</span>
                            <span>&rarr;</span>
                        </a>
                    </div>

                    <!-- Row 3: Elite Training U-16 -->
                    <div class="bg-dark-card border border-dark-border/90 hover:border-gold/40 rounded-xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 transition">
                        <div class="flex items-start sm:items-center gap-4">
                            <img 
                                src="{{ asset('images/training-u16.jpg') }}" 
                                onerror="this.src='https://images.unsplash.com/photo-1431324155629-1a6deb1dec8d?auto=format&fit=crop&w=300&q=80'"
                                alt="Elite Training U-16" 
                                class="w-20 h-20 sm:w-24 sm:h-20 rounded-lg object-cover shrink-0"
                            >
                            <div>
                                <h3 class="font-bold text-base sm:text-lg text-white">Elite Training U-16</h3>
                                <p class="text-xs text-gray-400 mb-2.5">Kelompok usia 13–16 tahun</p>
                                <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-gray-300">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                        Minggu
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        07.00–09.00 WIB
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                        Lapangan Utama Sintetis
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                        Coach Andi / Coach Budi
                                    </span>
                                </div>
                            </div>
                        </div>
                        <a href="#daftar-online" onclick="selectProgram('Youth Championship Prep (U-14 & U-16)')" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-gold hover:text-gold-hover shrink-0 self-end md:self-center transition">
                            <span>Daftar Sesi</span>
                            <span>&rarr;</span>
                        </a>
                    </div>

                </div>

                <!-- Footnote -->
                <p class="text-xs text-gray-400 mt-5">
                    * Seluruh peserta wajib hadir 15 menit sebelum waktu kick-off sesi latihan dimulai.
                </p>
            </div>
        </div>
    </section>

    <!-- =========================================================
         3. TURNAMEN & EVENT
    ========================================================== -->
    <section id="turnamen-event" class="py-12 sm:py-16 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Header + Filter Tabs -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-5 mb-8">
                <div>
                    <div class="inline-flex items-center gap-1.5 text-gold text-[11px] font-bold tracking-wider uppercase mb-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                            <line x1="4" y1="22" x2="4" y2="15"></line>
                        </svg>
                        <span>AGENDA KOMPETISI &amp; KEGIATAN AKADEMI</span>
                    </div>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase">
                        TURNAMEN &amp; EVENT
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-400 mt-1.5 max-w-lg">
                        Informasi turnamen, jadwal pertandingan, dan kegiatan pengembangan pemain Timore Soccer School.
                    </p>
                </div>

                <!-- Filter Buttons -->
                <div class="flex items-center gap-2">
                    <button type="button" data-filter="all" class="event-filter-btn bg-gold text-black font-semibold text-xs px-4 py-2 rounded-lg transition cursor-pointer">
                        Semua
                    </button>
                    <button type="button" data-filter="turnamen" class="event-filter-btn bg-dark-card border border-dark-border text-gray-300 hover:border-gold/50 font-medium text-xs px-4 py-2 rounded-lg transition cursor-pointer">
                        Turnamen
                    </button>
                    <button type="button" data-filter="event" class="event-filter-btn bg-dark-card border border-dark-border text-gray-300 hover:border-gold/50 font-medium text-xs px-4 py-2 rounded-lg transition cursor-pointer">
                        Event SSB
                    </button>
                </div>
            </div>

            <!-- 3 Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                <!-- Card 1: Turnamen -->
                <article data-category="turnamen" class="event-card bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                    <div class="relative h-48 overflow-hidden">
                        <img 
                            src="{{ asset('images/event-futsal.jpg') }}" 
                            onerror="this.src='https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=700&q=80'"
                            alt="Junior Futsal Championship" 
                            class="w-full h-full object-cover"
                        >
                        <div class="absolute top-3 left-3 flex items-center gap-2">
                            <span class="bg-gold text-black text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">TURNAMEN</span>
                            <span class="bg-black/75 backdrop-blur-sm text-white text-[10px] font-medium px-2.5 py-1 rounded border border-white/15">Akan Datang</span>
                        </div>
                    </div>
                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-gold">Kategori U-12</span>
                                <span class="text-gray-400">Penyisihan</span>
                            </div>
                            <h3 class="font-bold text-lg text-white">Junior Futsal Championship</h3>
                            <p class="text-xs text-gray-400 leading-relaxed mt-2">
                                Kompetisi antartim usia muda untuk mengembangkan kemampuan mental, pengambilan keputusan kilat, dan kerja sama tim.
                            </p>
                            <div class="mt-4 space-y-1.5 text-xs text-gray-300">
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span>21–22 November 2026</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span>GOR Futsal Timore Arena</span>
                                </div>
                            </div>
                        </div>
                        <a href="#daftar-online" class="mt-5 w-full py-2.5 rounded-lg bg-dark-input hover:bg-[#272C38] border border-dark-border text-gold text-xs font-semibold text-center transition">
                            Lihat Detail Turnamen &rarr;
                        </a>
                    </div>
                </article>

                <!-- Card 2: Event SSB -->
                <article data-category="event" class="event-card bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                    <div class="relative h-48 overflow-hidden">
                        <img 
                            src="{{ asset('images/event-trial.jpg') }}" 
                            onerror="this.src='https://images.unsplash.com/photo-1518605368461-1ee7e1611d72?auto=format&fit=crop&w=700&q=80'"
                            alt="Football Open Trial" 
                            class="w-full h-full object-cover"
                        >
                        <div class="absolute top-3 left-3 flex items-center gap-2">
                            <span class="bg-black/75 backdrop-blur-sm text-gold border border-gold/40 text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">EVENT SSB</span>
                            <span class="bg-gold text-black text-[10px] font-extrabold px-2.5 py-1 rounded">Pendaftaran Dibuka</span>
                        </div>
                    </div>
                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-gold">Semua Usia (U-8 s/d U-16)</span>
                                <span class="text-gray-400">Scouting</span>
                            </div>
                            <h3 class="font-bold text-lg text-white">Football Open Trial</h3>
                            <p class="text-xs text-gray-400 leading-relaxed mt-2">
                                Seleksi bakat dan evaluasi performa fisik bagi calon siswa yang ingin bergabung ke program beasiswa kompetisi.
                            </p>
                            <div class="mt-4 space-y-1.5 text-xs text-gray-300">
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                    <span>7 November 2026 &bull; 07.30 - 11.00 WIB</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span>Lapangan Utama Timore</span>
                                </div>
                            </div>
                        </div>
                        <a href="#daftar-online" class="mt-5 w-full py-2.5 rounded-lg bg-dark-input hover:bg-[#272C38] border border-dark-border text-white hover:text-gold text-xs font-semibold text-center transition">
                            Lihat Detail Event &rarr;
                        </a>
                    </div>
                </article>

                <!-- Card 3: Event SSB -->
                <article data-category="event" class="event-card bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                    <div class="relative h-48 overflow-hidden">
                        <img 
                            src="{{ asset('images/event-camp.jpg') }}" 
                            onerror="this.src='https://images.unsplash.com/photo-1579952363873-27f3bade9f55?auto=format&fit=crop&w=700&q=80'"
                            alt="Football Training Camp" 
                            class="w-full h-full object-cover"
                        >
                        <div class="absolute top-3 left-3 flex items-center gap-2">
                            <span class="bg-black/75 backdrop-blur-sm text-gold border border-gold/40 text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">EVENT SSB</span>
                            <span class="bg-black/75 backdrop-blur-sm text-white text-[10px] font-medium px-2.5 py-1 rounded border border-white/15">Akan Datang</span>
                        </div>
                    </div>
                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-gold">Intensive Coaching</span>
                                <span class="text-gray-400">Camp Liburan</span>
                            </div>
                            <h3 class="font-bold text-lg text-white">Football Training Camp</h3>
                            <p class="text-xs text-gray-400 leading-relaxed mt-2">
                                Pemusatan latihan intensif teknik spesialisasi, pemulihan kebugaran, dan simulasi pertandingan penuh selama 2 hari.
                            </p>
                            <div class="mt-4 space-y-1.5 text-xs text-gray-300">
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                    <span>14 November 2026 &bull; 08.00 - 15.00 WIB</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span>Lapangan Akademi Timore</span>
                                </div>
                            </div>
                        </div>
                        <a href="#daftar-online" class="mt-5 w-full py-2.5 rounded-lg bg-dark-input hover:bg-[#272C38] border border-dark-border text-white hover:text-gold text-xs font-semibold text-center transition">
                            Lihat Detail Event &rarr;
                        </a>
                    </div>
                </article>

            </div>

            <!-- Bottom Section Bar -->
            <div class="mt-7 pt-5 border-t border-dark-border/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-xs text-gray-400">
                    Semua jadwal turnamen dan event resmi diumumkan secara berkala oleh Sekretariat SSB Timore.
                </p>
                <a href="#turnamen-event" class="inline-flex items-center justify-center gap-2 border border-gold/50 text-gold hover:bg-gold hover:text-black font-display font-bold text-xs tracking-wider uppercase px-4 py-2.5 rounded-lg transition shrink-0">
                    <span>LIHAT SEMUA JADWAL &amp; ARSIP TURNAMEN</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </section>

    <!-- =========================================================
         4. PROFIL PELATIH
    ========================================================== -->
    <section id="profil-pelatih" class="py-12 sm:py-16 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-5 pb-6 border-b border-dark-border mb-8">
                <div>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase">
                        PROFIL COACH / PELATIH
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-400 mt-2 max-w-2xl leading-relaxed">
                        Dipandu langsung oleh jajaran pelatih berlisensi resmi federasi (AFC &amp; PSSI) dengan rekam jejak profesional dalam membentuk disiplin, karakter, dan teknik dasar calon atlet sepak bola masa depan.
                    </p>
                </div>
                <a href="#profil-pelatih" class="inline-flex items-center justify-center gap-2 border border-gold/50 text-gold hover:bg-gold hover:text-black font-display font-bold text-xs tracking-wider uppercase px-4 py-2.5 rounded-lg transition shrink-0">
                    <span>LIHAT SEMUA COACH</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <!-- 3 Coach Cards -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Coach 1 -->
                <div class="bg-dark-card border border-dark-border hover:border-gold/40 rounded-xl p-4 sm:p-5 flex gap-4 items-start transition">
                    <img 
                        src="{{ asset('images/coach-andi.jpg') }}" 
                        onerror="this.src='https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=300&q=80'"
                        alt="Coach Andi Pratama, S.Pd." 
                        class="w-24 h-32 sm:w-28 sm:h-36 rounded-lg object-cover shrink-0 bg-dark-input"
                    >
                    <div class="min-w-0">
                        <h3 class="font-bold text-base text-white truncate">Coach Andi Pratama, S.Pd.</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Head Coach &bull; Kelompok U-12 &amp; U-16</p>
                        <div class="flex flex-wrap gap-1.5 mt-2.5">
                            <span class="bg-gold/15 border border-gold/40 text-gold text-[10px] font-semibold px-2 py-0.5 rounded">Lisensi B AFC</span>
                            <span class="bg-dark-input text-gray-300 text-[10px] font-medium px-2 py-0.5 rounded">8+ Th Pengalaman</span>
                        </div>
                        <p class="text-xs text-gray-400 leading-relaxed mt-2.5">
                            Mantan pemain pro, berfokus pada taktik modern, ball mastery, dan pembentukan karakter mental juara.
                        </p>
                        <a href="#daftar-online" class="inline-block mt-3 text-xs font-semibold text-gold hover:underline">
                            Lihat Profil Lengkap &rarr;
                        </a>
                    </div>
                </div>

                <!-- Coach 2 -->
                <div class="bg-dark-card border border-dark-border hover:border-gold/40 rounded-xl p-4 sm:p-5 flex gap-4 items-start transition">
                    <img 
                        src="{{ asset('images/coach-budi.jpg') }}" 
                        onerror="this.src='https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=300&q=80'"
                        alt="Coach Budi Santoso" 
                        class="w-24 h-32 sm:w-28 sm:h-36 rounded-lg object-cover shrink-0 bg-dark-input"
                    >
                    <div class="min-w-0">
                        <h3 class="font-bold text-base text-white truncate">Coach Budi Santoso</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Youth Coach &bull; Grassroots U-8 &amp; U-10</p>
                        <div class="flex flex-wrap gap-1.5 mt-2.5">
                            <span class="bg-gold/15 border border-gold/40 text-gold text-[10px] font-semibold px-2 py-0.5 rounded">Lisensi C PSSI</span>
                            <span class="bg-dark-input text-gray-300 text-[10px] font-medium px-2 py-0.5 rounded">6+ Th Pengalaman</span>
                        </div>
                        <p class="text-xs text-gray-400 leading-relaxed mt-2.5 line-clamp-3">
                            Berpengalaman memandu usia dini di turnamen nasional dengan penguatan teknik dasar menyenangkan dan koordinasi motorik.
                        </p>
                        <a href="#daftar-online" class="inline-block mt-3 text-xs font-semibold text-gold hover:underline">
                            Lihat Profil Lengkap &rarr;
                        </a>
                    </div>
                </div>

                <!-- Coach 3 -->
                <div class="bg-dark-card border border-dark-border hover:border-gold/40 rounded-xl p-4 sm:p-5 flex gap-4 items-start transition">
                    <img 
                        src="{{ asset('images/coach-hendra.jpg') }}" 
                        onerror="this.src='https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=300&q=80'"
                        alt="Coach Hendra Wijaya" 
                        class="w-24 h-32 sm:w-28 sm:h-36 rounded-lg object-cover shrink-0 bg-dark-input"
                    >
                    <div class="min-w-0">
                        <h3 class="font-bold text-base text-white truncate">Coach Hendra Wijaya</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Goalkeeper Specialist Coach</p>
                        <div class="flex flex-wrap gap-1.5 mt-2.5">
                            <span class="bg-gold/15 border border-gold/40 text-gold text-[10px] font-semibold px-2 py-0.5 rounded">Lisensi GK PSSI</span>
                            <span class="bg-dark-input text-gray-300 text-[10px] font-medium px-2 py-0.5 rounded">Eks Kiper Profesional</span>
                        </div>
                        <p class="text-xs text-gray-400 leading-relaxed mt-2.5 line-clamp-3">
                            Fokus pada pengasahan refleks, penempatan posisi gawang, ketenangan distribusi bola, serta komunikasi vocal lini belakang.
                        </p>
                        <a href="#daftar-online" class="inline-block mt-3 text-xs font-semibold text-gold hover:underline">
                            Lihat Profil Lengkap &rarr;
                        </a>
                    </div>
                </div>

            </div>

            <!-- Bottom Section Bar -->
            <div class="mt-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-xs text-gray-400">
                    * Seluruh pelatih telah tersertifikasi resmi dan menerapkan kurikulum pembinaan terstandar nasional.
                </p>
                <a href="#daftar-online" class="inline-flex items-center justify-center gap-2 bg-dark-card border border-dark-border hover:border-gold text-gray-200 hover:text-gold font-display font-bold text-xs tracking-wider uppercase px-4 py-2.5 rounded-lg transition shrink-0">
                    <span>KONSULTASIKAN PENEMPATAN KELAS PUTRA ANDA</span>
                    <span>&rsaquo;</span>
                </a>
            </div>
        </div>
    </section>

    <!-- =========================================================
         5. PRESTASI SSB
    ========================================================== -->
    <section id="prestasi-ssb" class="py-12 sm:py-16 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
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
                <a href="#prestasi-ssb" class="inline-flex items-center justify-center gap-2 border border-gold/50 text-gold hover:bg-gold hover:text-black font-display font-bold text-xs tracking-wider uppercase px-4 py-2.5 rounded-lg transition shrink-0">
                    <span>LIHAT SEMUA PRESTASI</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <!-- 3 Achievement Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                <!-- Prestasi 1 -->
                <article class="bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                    <div class="relative h-48 overflow-hidden">
                        <img 
                            src="{{ asset('images/prestasi-1.jpg') }}" 
                            onerror="this.src='https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=700&q=80'"
                            alt="Piala Menpora Grassroots Championship" 
                            class="w-full h-full object-cover"
                        >
                        <span class="absolute top-3 left-3 bg-gold text-black text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">
                            JUARA 1
                        </span>
                    </div>
                    <div class="p-5 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">Kategori U-12</span>
                            <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">Tahun 2025</span>
                        </div>
                        <h3 class="font-bold text-base sm:text-lg text-white mt-3">Piala Menpora Grassroots Championship</h3>
                        <p class="inline-flex items-center gap-1.5 text-xs text-gray-400 mt-1">
                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                            <span>Stadion Madya Senayan, Jakarta</span>
                        </p>
                        <p class="text-xs text-gray-400 leading-relaxed mt-3">
                            Prestasi gemilang skuad junior tampil tak terkalahkan sepanjang babak penyisihan hingga final.
                        </p>
                    </div>
                </article>

                <!-- Prestasi 2 -->
                <article class="bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                    <div class="relative h-48 overflow-hidden">
                        <img 
                            src="{{ asset('images/prestasi-2.jpg') }}" 
                            onerror="this.src='https://images.unsplash.com/photo-1579952363873-27f3bade9f55?auto=format&fit=crop&w=700&q=80'"
                            alt="National Youth Football League" 
                            class="w-full h-full object-cover"
                        >
                        <span class="absolute top-3 left-3 bg-gold text-black text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">
                            JUARA 2
                        </span>
                    </div>
                    <div class="p-5 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">Kategori U-16</span>
                            <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">Tahun 2025</span>
                        </div>
                        <h3 class="font-bold text-base sm:text-lg text-white mt-3">National Youth Football League</h3>
                        <p class="inline-flex items-center gap-1.5 text-xs text-gray-400 mt-1">
                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                            <span>Gelora Bumi Sriwijaya</span>
                        </p>
                        <p class="text-xs text-gray-400 leading-relaxed mt-3">
                            Runner-up tingkat nasional divisi youth elite dengan rekor pertahanan solid paling sedikit kebobolan.
                        </p>
                    </div>
                </article>

                <!-- Prestasi 3 -->
                <article class="bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                    <div class="relative h-48 overflow-hidden">
                        <img 
                            src="{{ asset('images/prestasi-3.jpg') }}" 
                            onerror="this.src='https://images.unsplash.com/photo-1518605368461-1ee7e1611d72?auto=format&fit=crop&w=700&q=80'"
                            alt="Festival Sepak Bola Usia Dini Se-Sumatera" 
                            class="w-full h-full object-cover"
                        >
                        <span class="absolute top-3 left-3 bg-gold text-black text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">
                            JUARA 1 &amp; BEST TEAM
                        </span>
                    </div>
                    <div class="p-5 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">Kategori U-10</span>
                            <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">Tahun 2024</span>
                        </div>
                        <h3 class="font-bold text-base sm:text-lg text-white mt-3">Festival Sepak Bola Usia Dini Se-Sumatera</h3>
                        <p class="inline-flex items-center gap-1.5 text-xs text-gray-400 mt-1">
                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                            <span>Stadion Mini Timore Gelora</span>
                        </p>
                        <p class="text-xs text-gray-400 leading-relaxed mt-3">
                            Juara pertama kategori Grassroots dan dinobatkan sebagai tim fair play terbaik sepanjang turnamen.
                        </p>
                    </div>
                </article>

            </div>

            <p class="text-xs text-gray-500 mt-6">
                Contoh ilustrasi prestasi resmi akademi. Data terverifikasi oleh manajemen Timore Soccer School.
            </p>
        </div>
    </section>

    <!-- =========================================================
         FORMULIR PENDAFTARAN CEPAT
    ========================================================== -->
    <section id="daftar-online" class="py-12 sm:py-16 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 sm:p-10 lg:p-12">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                    
                    <!-- Left Copy & Benefits -->
                    <div class="lg:col-span-5">
                        <div class="inline-flex items-center gap-2 bg-dark-card border border-dark-border rounded-md px-3 py-1 text-gold text-[10px] font-bold tracking-wider uppercase">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            <span>FORMULIR PENDAFTARAN CEPAT</span>
                        </div>

                        <h2 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase leading-tight mt-4">
                            DAFTARKAN PUTRA ANDA ATAU COBA FREE TRIAL
                        </h2>

                        <p class="text-xs sm:text-sm text-gray-400 leading-relaxed mt-4">
                            Silakan lengkapi formulir ringkas di bawah. Tim pendaftaran SSB Timore akan segera mengonfirmasi jadwal latihan perdana atau sesi uji coba gratis putra Anda dalam waktu 1x24 jam.
                        </p>

                        <ul class="mt-7 space-y-3.5 text-xs sm:text-[13px] text-gray-300">
                            <li class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-gold/15 border border-gold/40 text-gold flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                </span>
                                <span>Gratis seragam latihan trial untuk 1 kali pertemuan</span>
                            </li>
                            <li class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-gold/15 border border-gold/40 text-gold flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                </span>
                                <span>Konsultasi perkembangan potensi fisik dan bakat anak</span>
                            </li>
                            <li class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-gold/15 border border-gold/40 text-gold flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                </span>
                                <span>Layanan responsif langsung melalui WhatsApp ofisial</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Right Form -->
                    <div class="lg:col-span-7">
                        @if (session('success'))
                            <div class="mb-5 rounded-lg bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-xs text-emerald-400">
                                {{ session('success') }}
                            </div>
                        @endif

                        <form action="{{ url('/pendaftaran') }}" method="POST" class="space-y-4">
                            @csrf

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Nama Lengkap Siswa -->
                                <div>
                                    <label for="nama_siswa" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                        NAMA LENGKAP SISWA
                                    </label>
                                    <input 
                                        type="text" 
                                        id="nama_siswa" 
                                        name="nama_siswa" 
                                        placeholder="Contoh: Muhammad Farhan"
                                        required
                                        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
                                    >
                                </div>

                                <!-- Tanggal Lahir Siswa -->
                                <div>
                                    <label for="tanggal_lahir" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                        TANGGAL LAHIR SISWA
                                    </label>
                                    <input 
                                        type="date" 
                                        id="tanggal_lahir" 
                                        name="tanggal_lahir" 
                                        required
                                        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-gray-300 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition [color-scheme:dark]"
                                    >
                                </div>

                                <!-- Pilihan Program Kelompok Usia -->
                                <div>
                                    <label for="program_usia" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                        PILIHAN PROGRAM KELOMPOK USIA
                                    </label>
                                    <select 
                                        id="program_usia" 
                                        name="program_usia"
                                        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
                                    >
                                        <option value="U-8 & U-10 (Grassroots Development)">U-8 &amp; U-10 (Grassroots Development)</option>
                                        <option value="Junior Elite Pathway (U-12)">Junior Elite Pathway (U-12)</option>
                                        <option value="Youth Championship Prep (U-14 & U-16)">Youth Championship Prep (U-14 &amp; U-16)</option>
                                        <option value="Goalkeeper Academy Intensive">Goalkeeper Academy Intensive</option>
                                    </select>
                                </div>

                                <!-- Jenis Pendaftaran -->
                                <div>
                                    <label for="jenis_pendaftaran" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                        JENIS PENDAFTARAN
                                    </label>
                                    <select 
                                        id="jenis_pendaftaran" 
                                        name="jenis_pendaftaran"
                                        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
                                    >
                                        <option value="Free Trial 1 Sesi Gratis (Minggu Pagi)">Free Trial 1 Sesi Gratis (Minggu Pagi)</option>
                                        <option value="Pendaftaran Siswa Reguler">Pendaftaran Siswa Reguler</option>
                                        <option value="Seleksi Beasiswa / Open Trial">Seleksi Beasiswa / Open Trial</option>
                                    </select>
                                </div>

                                <!-- Nama Orang Tua / Wali -->
                                <div>
                                    <label for="nama_wali" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                        NAMA ORANG TUA / WALI
                                    </label>
                                    <input 
                                        type="text" 
                                        id="nama_wali" 
                                        name="nama_wali" 
                                        placeholder="Contoh: Hendra Wijaya"
                                        required
                                        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
                                    >
                                </div>

                                <!-- Nomor WhatsApp Aktif -->
                                <div>
                                    <label for="no_whatsapp" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                        NOMOR WHATSAPP AKTIF
                                    </label>
                                    <input 
                                        type="tel" 
                                        id="no_whatsapp" 
                                        name="no_whatsapp" 
                                        placeholder="0812-xxxx-xxxx"
                                        required
                                        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
                                    >
                                </div>
                            </div>

                            <!-- Catatan Khusus -->
                            <div>
                                <label for="catatan" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                    CATATAN KHUSUS / PENGALAMAN BOLA SEBELUMNYA (OPSIONAL)
                                </label>
                                <textarea 
                                    id="catatan" 
                                    name="catatan" 
                                    rows="3" 
                                    placeholder="Misal: Posisi bermain gelandang, pernah ikut ekstrakurikuler SD"
                                    class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
                                ></textarea>
                            </div>

                            <!-- Submit Button -->
                            <button 
                                type="submit" 
                                class="w-full bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-base tracking-wider uppercase py-3.5 px-6 rounded-lg shadow-[0_6px_24px_rgba(246,185,38,0.28)] hover:shadow-[0_6px_28px_rgba(246,185,38,0.42)] flex items-center justify-center gap-2 transition cursor-pointer"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <line x1="22" y1="2" x2="11" y2="13"></line>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                </svg>
                                <span>KIRIM PENDAFTARAN</span>
                            </button>

                            <p class="text-center text-[11px] text-gray-500">
                                Data Anda aman dan hanya digunakan untuk administrasi SSB Timore.
                            </p>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </section>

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
                        <li><a href="#daftar-online" onclick="selectProgram('U-8 & U-10 (Grassroots Development)')" class="hover:text-gold transition">Grassroots Development (U-8 &amp; U-10)</a></li>
                        <li><a href="#daftar-online" onclick="selectProgram('Junior Elite Pathway (U-12)')" class="hover:text-gold transition">Junior Elite Pathway (U-12)</a></li>
                        <li><a href="#daftar-online" onclick="selectProgram('Youth Championship Prep (U-14 & U-16)')" class="hover:text-gold transition">Youth Championship Prep (U-14 &amp; U-16)</a></li>
                        <li><a href="#daftar-online" onclick="selectProgram('Goalkeeper Academy Intensive')" class="hover:text-gold transition">Goalkeeper Academy Intensive</a></li>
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

    <!-- =========================================================
         JAVASCRIPT INTERAKTIVITAS
    ========================================================== -->
    <script>
        // 1. Auto-select program kelompok usia saat klik "Daftar Sesi ->"
        function selectProgram(programName) {
            const select = document.getElementById('program_usia');
            if (select) {
                select.value = programName;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            // 2. Toggle Mobile Menu
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', () => {
                    mobileMenu.classList.toggle('hidden');
                });
            }

            // 3. Filter Turnamen & Event (Semua / Turnamen / Event SSB)
            const filterBtns = document.querySelectorAll('.event-filter-btn');
            const eventCards = document.querySelectorAll('.event-card');

            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const filter = btn.getAttribute('data-filter');

                    // Update active button style
                    filterBtns.forEach(b => {
                        b.classList.remove('bg-gold', 'text-black', 'font-semibold');
                        b.classList.add('bg-dark-card', 'border', 'border-dark-border', 'text-gray-300');
                    });
                    btn.classList.remove('bg-dark-card', 'border', 'border-dark-border', 'text-gray-300');
                    btn.classList.add('bg-gold', 'text-black', 'font-semibold');

                    // Show/hide cards
                    eventCards.forEach(card => {
                        const category = card.getAttribute('data-category');
                        if (filter === 'all' || filter === category) {
                            card.classList.remove('hidden');
                        } else {
                            card.classList.add('hidden');
                        }
                    });
                });
            });

            // 4. Scrollspy Active Navbar Indicator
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