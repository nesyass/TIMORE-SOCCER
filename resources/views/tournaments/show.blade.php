@php
    $content = data_get($tournament->payload, 'content', []);
    $cover = data_get($tournament->payload, 'cover');
    $regState = $tournament->teamRegistrationState();
    $categories = $tournament->tournamentCategories();

    $heroImage = $cover
        ? $tournament->publicCoverUrl()
        : 'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=1600&q=80';
    $aboutImage = 'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=900&q=80';

    // Badge = Status kegiatan dari admin, sama dengan kartu di landing page.
    $statusBadge = mb_strtoupper($tournament->eventStatusLabel());

    $words = preg_split('/\s+/u', trim($tournament->title)) ?: [$tournament->title];
    $splitAt = count($words) > 2 ? (int) ceil(count($words) / 2) : (count($words) === 2 ? 1 : 1);
    $titleLead = implode(' ', array_slice($words, 0, $splitAt));
    $titleAccent = implode(' ', array_slice($words, $splitAt));

    $startDate = $tournament->date?->locale('id')->translatedFormat('d M Y');
    $endDate = !empty($content['end_date'])
        ? \Illuminate\Support\Carbon::parse($content['end_date'])->locale('id')->translatedFormat('d M Y')
        : null;
    $dateRange = $startDate
        ? ($endDate && $endDate !== $startDate ? $startDate.' – '.$endDate : $startDate)
        : 'Segera Diumumkan';

    $opensOn = !empty($content['opens_on'])
        ? \Illuminate\Support\Carbon::parse($content['opens_on'])->locale('id')->translatedFormat('d M Y')
        : null;
    $entryFee = isset($content['entry_fee']) && (float) $content['entry_fee'] > 0
        ? 'Rp '.\Illuminate\Support\Number::format((float) $content['entry_fee'], maxPrecision: 0, locale: 'id')
        : null;
    $showTeamForm = $regState === 'open' && ($errors->any() || session('success'));
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $tournament->title }} - Timore Soccer School</title>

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
</head>
<body class="bg-dark-bg text-white font-sans antialiased overflow-x-hidden selection:bg-gold selection:text-black">

    <!-- =========================================================
         NAVBAR
    ========================================================== -->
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
                <div class="leading-tight min-w-0">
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
                <a href="{{ url('/#beranda') }}" class="relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Beranda
                </a>
                <a href="{{ url('/#jadwal-latihan') }}" class="relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Jadwal Latihan
                </a>
                <a href="{{ url('/#turnamen') }}" class="relative py-1 text-gold font-semibold transition whitespace-nowrap">
                    Turnamen
                    <span class="absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="{{ url('/#profil-pelatih') }}" class="relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Profil Pelatih
                </a>
                <a href="{{ url('/#prestasi-ssb') }}" class="relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Prestasi SSB
                </a>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2 shrink-0">
                {{-- Di halaman turnamen, CTA header membuka form pendaftaran tim (bukan form siswa), hanya saat dibuka. --}}
                @if ($regState === 'open')
                    <a href="#daftar-tim" data-open-team-form class="whitespace-nowrap bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-[11px] xl:text-xs tracking-wider uppercase px-3 sm:px-4 py-2 sm:py-2.5 rounded-lg transition shadow-[0_4px_16px_rgba(246,185,38,0.25)]">
                        DAFTAR TURNAMEN
                    </a>
                @endif
                <a href="{{ route('login') }}" title="Masuk ke Akun" aria-label="Masuk ke Akun" class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-gray-300 hover:text-gold flex items-center justify-center transition shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
                <button type="button" id="mobileMenuBtn" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobileMenu" class="lg:hidden w-9 h-9 sm:w-10 sm:h-10 rounded-lg bg-dark-card border border-dark-border text-gray-300 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown Navigation -->
        <div id="mobileMenu" class="hidden lg:hidden bg-dark-surface border-t border-dark-border px-4 py-4 space-y-2.5 text-sm">
            <a href="{{ url('/#beranda') }}" class="block py-1.5 text-gray-300 hover:text-gold">Beranda</a>
            <a href="{{ url('/#jadwal-latihan') }}" class="block py-1.5 text-gray-300 hover:text-gold">Jadwal Latihan</a>
            <a href="{{ url('/#turnamen') }}" class="block py-1.5 text-gold font-semibold">Turnamen</a>
            <a href="{{ url('/#profil-pelatih') }}" class="block py-1.5 text-gray-300 hover:text-gold">Profil Pelatih</a>
            <a href="{{ url('/#prestasi-ssb') }}" class="block py-1.5 text-gray-300 hover:text-gold">Prestasi SSB</a>
            <a href="{{ route('login') }}" class="block py-1.5 text-gray-300 hover:text-gold">Portal Siswa</a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-10">

        <!-- Breadcrumb & Back Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-[10px] sm:text-[11px] font-bold tracking-wider uppercase text-gray-400">
                <a href="{{ route('home') }}" class="hover:text-white transition">BERANDA</a>
                <span>&rsaquo;</span>
                <a href="{{ url('/#turnamen') }}" class="hover:text-white transition">TURNAMEN</a>
                <span>&rsaquo;</span>
                <span class="text-gold">DETAIL TURNAMEN</span>
            </nav>
            <a href="{{ url('/#turnamen') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-dark-card border border-dark-border hover:border-gold text-[10px] sm:text-[11px] font-bold tracking-wider uppercase text-gray-200 hover:text-gold transition">
                <span>&larr;</span>
                <span>KEMBALI KE TURNAMEN</span>
            </a>
        </div>

        <!-- Hero Banner Image -->
        <div class="rounded-2xl overflow-hidden border border-dark-border bg-dark-card">
            <img
                src="{{ $heroImage }}"
                alt="{{ $content['image_alt'] ?? $tournament->title }}"
                class="w-full h-60 sm:h-80 lg:h-[430px] object-cover object-center"
            >
        </div>

        <!-- Badges & Title -->
        <section class="space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="bg-gold text-black text-[10px] font-extrabold tracking-wider uppercase px-2.5 py-1 rounded">
                    TURNAMEN
                </span>
                <span class="inline-flex items-center gap-1.5 bg-dark-card border border-dark-border text-white text-[10px] font-bold tracking-wider uppercase px-2.5 py-1 rounded">
                    <span class="w-1.5 h-1.5 rounded-full {{ $regState === 'open' ? 'bg-emerald-400' : 'bg-gold' }}"></span>
                    <span>{{ $statusBadge }}</span>
                </span>
                @if ($categories)
                    <span class="bg-dark-card border border-dark-border text-gold text-[10px] font-bold tracking-wider uppercase px-2.5 py-1 rounded">
                        KATEGORI {{ implode(' & ', $categories) }}
                    </span>
                @endif
            </div>

            <h1 class="font-display font-extrabold text-4xl sm:text-5xl lg:text-6xl tracking-tight uppercase leading-[1.03]">
                <span class="text-white">{{ $titleLead }}</span>
                @if ($titleAccent !== '')
                    <span class="text-gold"> {{ $titleAccent }}</span>
                @endif
            </h1>
        </section>

        <!-- Tentang Turnamen + Side Photo -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start pt-2">
            <div class="lg:col-span-7 space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-1 h-6 bg-gold rounded-full"></span>
                    <h2 class="font-display font-extrabold text-2xl sm:text-[26px] tracking-wide text-white uppercase">
                        TENTANG TURNAMEN
                    </h2>
                </div>

                <div class="text-xs sm:text-sm text-gray-300 leading-relaxed space-y-3">
                    <p>
                        {{ $content['summary'] ?? ($tournament->title.' diselenggarakan sebagai ajang kompetisi pembinaan usia muda dengan mengedepankan sportivitas, disiplin taktik, dan fair play di bawah pengawasan panitia resmi Timore Soccer School.') }}
                    </p>
                    @if (data_get($tournament->payload, 'notes'))
                        <p class="text-gray-400 whitespace-pre-line">{{ data_get($tournament->payload, 'notes') }}</p>
                    @endif
                    @if (!empty($content['rules']))
                        <div class="pt-2">
                            <h3 class="text-xs font-bold tracking-wider text-gold uppercase mb-1.5">Ketentuan Pendaftaran Tim</h3>
                            <p class="text-gray-300 whitespace-pre-line">{{ $content['rules'] }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="rounded-2xl overflow-hidden border border-dark-border bg-dark-card">
                    <img
                        src="{{ $cover ? $tournament->publicCoverUrl() : $aboutImage }}"
                        alt="{{ $tournament->title }}"
                        class="w-full h-56 sm:h-64 object-cover"
                    >
                </div>
            </div>
        </section>

        <!-- 4 Info Cards (2x2 Grid) -->
        <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-dark-card border border-dark-border rounded-xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-dark-input border border-dark-border text-gold flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <div>
                    <p class="text-[10px] font-bold tracking-wider text-gray-400 uppercase">TANGGAL PELAKSANAAN</p>
                    <p class="text-sm sm:text-base font-bold text-white mt-0.5">
                        {{ $dateRange }}
                        @if (!empty($content['start_time']))
                            <span class="text-xs font-semibold text-gold">&bull; {{ str_replace(':', '.', $content['start_time']) }} WIT</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="bg-dark-card border border-dark-border rounded-xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-dark-input border border-dark-border text-gold flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </div>
                <div>
                    <p class="text-[10px] font-bold tracking-wider text-gray-400 uppercase">LOKASI PERTANDINGAN</p>
                    <p class="text-sm sm:text-base font-bold text-white mt-0.5">{{ $tournament->subtitle ?: 'Lapangan Utama Timore' }}</p>
                    @if (!empty($content['address']))
                        <p class="text-xs text-gray-400 mt-0.5">{{ $content['address'] }}</p>
                    @endif
                </div>
            </div>

            <div class="bg-dark-card border border-dark-border rounded-xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-dark-input border border-dark-border text-gold flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polygon points="12 6 15.5 9.5 14 14 10 14 8.5 9.5 12 6"/></svg>
                </div>
                <div>
                    <p class="text-[10px] font-bold tracking-wider text-gray-400 uppercase">KATEGORI USIA PESERTA</p>
                    <p class="text-sm sm:text-base font-bold text-white mt-0.5">
                        {{ $categories ? implode(' & ', $categories) : 'Terbuka' }}
                        @if ($entryFee)
                            <span class="text-xs font-semibold text-gold">&bull; {{ $entryFee }}/tim</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="bg-dark-card border border-dark-border rounded-xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-dark-input border border-dark-border text-gold flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <div>
                    <p class="text-[10px] font-bold tracking-wider text-gray-400 uppercase">PENYELENGGARA TURNAMEN</p>
                    <p class="text-sm sm:text-base font-bold text-white mt-0.5">{{ $content['organizer'] ?? 'Timore Soccer School' }}</p>
                    @if (!empty($content['contact']))
                        <p class="text-xs text-gray-400 mt-0.5">Panitia: {{ $content['contact'] }}</p>
                    @endif
                </div>
            </div>
        </section>

        <!-- Bottom CTA Banner -->
        <section class="bg-dark-surface border border-gold/25 rounded-2xl px-6 py-7 sm:px-10 sm:py-8 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div>
                <h2 class="font-display font-extrabold text-2xl sm:text-[28px] tracking-wide text-white uppercase">
                    IKUTI TURNAMEN BERSAMA TIMORE
                </h2>
                <p class="text-xs sm:text-sm text-gray-400 mt-1.5 max-w-xl leading-relaxed">
                    @if ($regState === 'open')
                        Pendaftaran tim dari sekolah sepak bola (SSB) dan klub luar sedang dibuka{{ $categories ? ' untuk kategori '.implode(', ', $categories) : '' }}.
                        @if ($entryFee) Biaya pendaftaran {{ $entryFee }} per tim (pembayaran manual via panitia). @endif
                    @else
                        @switch($tournament->eventStatus())
                            @case('upcoming')
                                Turnamen ini akan datang. Pendaftaran tim dibuka saat turnamen berstatus berlangsung. Siapkan data tim dan penanggung jawab SSB Anda.
                                @break
                            @case('finished')
                                Turnamen ini telah selesai. Terima kasih kepada seluruh tim yang telah berpartisipasi.
                                @break
                            @case('cancelled')
                                Turnamen ini dibatalkan. Silakan hubungi panitia atau cek agenda turnamen lainnya.
                                @break
                            @default
                                Pendaftaran tim untuk turnamen ini sedang ditutup. Silakan hubungi panitia atau cek agenda turnamen lainnya.
                        @endswitch
                    @endif
                </p>
            </div>
            {{-- Tombol hanya muncul saat pendaftaran tim dibuka, dan membuka form pendaftaran tim (bukan form siswa). --}}
            @if ($regState === 'open')
                <button type="button" id="toggleTeamFormBtn" class="whitespace-nowrap bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-xs sm:text-sm tracking-wider uppercase px-6 py-3.5 rounded-lg transition shadow-[0_4px_20px_rgba(246,185,38,0.28)] shrink-0 cursor-pointer">
                    DAFTAR TURNAMEN &rarr;
                </button>
            @endif
        </section>

        <!-- Form Pendaftaran Tim Eksternal (hanya saat pendaftaran dibuka) -->
        @if ($regState === 'open')
            <section id="daftar-tim" class="{{ $showTeamForm ? '' : 'hidden' }} bg-dark-surface border border-gold/40 rounded-2xl p-6 sm:p-8">
                <h3 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase mb-1">
                    FORMULIR PENDAFTARAN TIM SSB / KLUB
                </h3>
                <p class="text-xs sm:text-sm text-gray-400 mb-5">
                    Khusus perwakilan tim / sekolah sepak bola peserta turnamen {{ $tournament->title }}.
                </p>

                @if (session('success'))
                    <div class="mb-5 rounded-lg bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-xs text-emerald-400">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-lg bg-red-500/10 border border-red-500/30 px-4 py-3 text-xs text-red-400">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('public.tournaments.register', $tournament) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf
                    <div>
                        <label for="club" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">NAMA SSB / KLUB ASAL</label>
                        <input id="club" name="club" type="text" value="{{ old('club') }}" required maxlength="120" placeholder="Contoh: SSB Garuda Muda" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                    </div>
                    <div>
                        <label for="team" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">NAMA TIM YANG DIDAFTARKAN</label>
                        <input id="team" name="team" type="text" value="{{ old('team') }}" required maxlength="120" placeholder="Contoh: Garuda Muda A" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                    </div>
                    <div>
                        <label for="category" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">KATEGORI PERTANDINGAN</label>
                        @if ($categories)
                            <select id="category" name="category" required class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                                @endforeach
                            </select>
                        @else
                            <input id="category" name="category" type="text" value="{{ old('category') }}" required maxlength="40" placeholder="Contoh: U-12" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                        @endif
                    </div>
                    <div>
                        <label for="contact_name" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">NAMA PENANGGUNG JAWAB (PIC)</label>
                        <input id="contact_name" name="contact_name" type="text" value="{{ old('contact_name') }}" required maxlength="120" placeholder="Nama lengkap PIC tim" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="whatsapp" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">NOMOR WHATSAPP PIC AKTIF</label>
                        <input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp') }}" required maxlength="22" placeholder="0812-xxxx-xxxx" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                    </div>
                    <div class="sm:col-span-2 flex justify-end pt-2">
                        <button type="submit" class="bg-gold hover:bg-gold-hover text-black font-display font-extrabold text-sm tracking-wider uppercase px-6 py-3 rounded-lg transition cursor-pointer">
                            KIRIM PENDAFTARAN TIM
                        </button>
                    </div>
                </form>
            </section>
        @endif

    </main>

    @include('partials.footer', ['footerSpacing' => 'mt-12'])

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

            const teamFormSection = document.getElementById('daftar-tim');
            if (teamFormSection) {
                const openTeamForm = (event) => {
                    event?.preventDefault();
                    teamFormSection.classList.remove('hidden');
                    teamFormSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                };
                document.querySelectorAll('#toggleTeamFormBtn, [data-open-team-form]')
                    .forEach(trigger => trigger.addEventListener('click', openTeamForm));
                if (location.hash === '#daftar-tim') openTeamForm();
            }
        });
    </script>
</body>
</html>
