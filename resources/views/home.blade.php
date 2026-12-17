<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Timore Soccer School - Pusat Pembinaan Sepakbola Unggul</title>
    <link rel="preload" as="image" href="{{ $hero['photo_url'] }}" fetchpriority="high">
    <!-- Google Fonts: Barlow Condensed & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.site-theme')
    <link rel="stylesheet" href="{{ asset('assets/site/css/landing.css').'?v='.filemtime(public_path('assets/site/css/landing.css')) }}">
    <script defer src="{{ asset('assets/site/js/landing.js').'?v='.filemtime(public_path('assets/site/js/landing.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/site/css/academy.css').'?v='.filemtime(public_path('assets/site/css/academy.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/css/feedback.css').'?v='.filemtime(public_path('assets/site/css/feedback.css')) }}">
</head>
<body class="academy academy-home bg-dark-bg text-white font-sans antialiased overflow-x-hidden selection:bg-gold selection:text-black">
    <!-- =========================================================
         NAVBAR
    ========================================================== -->
    @include('partials.public-navbar')
    <!-- =========================================================
         1. BERANDA (HERO SECTION)
    ========================================================== -->
    <section id="beranda">
        <div class="match-hero">
            <div class="pitch-lines" aria-hidden="true"></div>
            <div class="match-photo" data-live="hero-photo">
                <img src="{{ $hero['photo_url'] }}" alt="" fetchpriority="high" decoding="async">
            </div>
            <div class="kickoff" aria-hidden="true">
                <div class="kickoff-bounce">
                    <img src="{{ asset('assets/site/football.svg') }}" width="112" height="112" alt="">
                </div>
            </div>
            <div class="match-copy">
                <div class="match-kicker">
                    <svg viewBox="0 0 32 32" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <circle cx="16" cy="16" r="14"/><path fill="currentColor" d="M16 10l6 4-2 7h-8l-2-7z"/>
                        <path d="M16 10V5l-5-2m5 2 5-2M10 14l-5-2-2 4m2-4 1-6m6 15-3 5 4 3m-4-3-5-2m16-3 3 5-4 3m4-3 5-2m-6-10 5-2 2 4m-2-4-1-6"/>
                    </svg>
                    Timore Soccer School
                </div>
                <div data-live="hero-text">
                    <h1 class="font-display">{{ $hero['title'] }}</h1>
                    @if($hero['description'] !== '')<p>{{ $hero['description'] }}</p>@endif
                </div>
                <div class="match-links">
                    <a class="site-button site-button--primary join-school" href="{{ route('public.registrations.create') }}">Daftar Jadi Siswa</a>
                    <a class="site-button" href="#jadwal-latihan"><x-admin.icon name="calendar" /> Jadwal latihan</a>
                </div>
            </div>
        </div>
        <div class="match-stats" data-live="hero-stats">
            <a href="#jadwal-latihan"><strong>{{ $stats['training_days']->count() }}</strong> Hari latihan</a>
            <a href="#profil-pelatih"><strong>{{ $stats['coaches'] }}</strong> Pelatih</a>
            <a href="#prestasi-ssb"><strong>{{ $stats['achievements'] }}</strong> Prestasi</a>
        </div>
    </section>
    <!-- =========================================================
         2. JADWAL LATIHAN
    ========================================================== -->
    <section id="jadwal-latihan" class="py-14 sm:py-16 scroll-mt-20">
        <div data-live="jadwal-latihan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="match-heading">
                <h2 class="font-display">Jadwal latihan</h2>
                <span class="passing-line" aria-hidden="true"></span>
                <a href="{{ route('public.schedules') }}" class="site-button"><x-admin.icon name="calendar" />Semua jadwal</a>
            </div>
                <div class="training-grid">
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
                            $day = $slot['day'] ? ucfirst($slot['day']) : 'Hari menyusul';
                            $time = $slot['time'] ?? ($schedule->subtitle ?: 'Sesuai jadwal WIT');
                            $venue = $slot['location'] ?? 'Lokasi menyusul';
                            $nextHoliday = $schedule->scheduleHolidays->first();
                            $matchedCoach = !$schedule->coach_id && $ageGroup !== '' ? $coaches->first(function ($coach) use ($ageGroup) {
                                $groups = (string) data_get($coach->payload, 'content.groups', '');
                                return preg_match('/(?<![A-Z0-9-])'.preg_quote($ageGroup, '/').'(?![A-Z0-9-])/i', $groups.' '.$coach->subtitle) === 1;
                            }) : null;
                            $assignedCoach = $schedule->scheduleCoach;
                            $coachName = $assignedCoach?->status === 'active' ? $assignedCoach->title : ($matchedCoach?->title ?? 'Tim Pelatih TSS');
                        @endphp
                        <div class="training-slot bg-dark-card border border-dark-border/90 hover:border-gold/40 rounded-xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 transition">
                            <div class="session-strip"><strong>{{ $day }}</strong><span>{{ $time }}</span></div>
                <div class="session-content">
                                <img loading="lazy" decoding="async"
                                    src="{{ $scheduleCover ? $schedule->publicCoverUrl() : $scheduleImages[$index % count($scheduleImages)] }}"
                                    alt="{{ $schedule->title }}"
                                    class="w-20 h-20 sm:w-24 sm:h-20 rounded-lg object-cover shrink-0"
                                >
                                <div>
                                    <h3 class="font-bold text-base sm:text-lg text-white">{{ $schedule->title }}</h3>
                                    <p class="session-group">{{ $ageCaption }}</p>
                                    @if ($nextHoliday)
                                        <p class="inline-flex items-start gap-1.5 mb-2.5 rounded-md bg-red-500/10 border border-red-500/30 px-2.5 py-1 text-[11px] text-red-300">
                                            <span class="font-semibold shrink-0">Libur {{ $nextHoliday->session_date->locale('id')->translatedFormat('l, d M Y') }}</span>
                                            <span class="text-red-300/80">&mdash; {{ $nextHoliday->reason }}</span>
                                        </p>
                                    @endif
                                    <div class="session-meta">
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
            <p class="text-sm text-gray-400 mt-5">Hadir 15 menit sebelum latihan dimulai.</p>
        </div>
    </section>
    <!-- =========================================================
         3. TURNAMEN
    ========================================================== -->
    <section id="turnamen" class="py-12 sm:py-16 scroll-mt-20">
        <div data-live="turnamen" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="match-heading">
                <h2 class="font-display">Turnamen</h2>
                <span class="passing-line" aria-hidden="true"></span>
                <a href="{{ route('public.tournaments') }}" class="site-button"><x-admin.icon name="trophy" />Semua turnamen</a>
            </div>
            <!-- Cards Grid -->
            <div class="collection tournaments-grid">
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
                    <article class="cup-ticket bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                        <div class="relative h-48 overflow-hidden">
                            <img loading="lazy" decoding="async"
                                src="{{ $cover ? $tournament->publicCoverUrl() : $fallbackImages[$idx % count($fallbackImages)] }}"
                                alt="{{ $content['image_alt'] ?? $tournament->title }}"
                                class="w-full h-full object-cover"
                            >
                            <div class="cup-labels absolute top-3 left-3 flex items-center gap-2">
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
                                    {{ \Illuminate\Support\Str::limit(data_get($tournament->payload, 'notes') ?: ($content['summary'] ?? 'Turnamen resmi Timore Soccer School.'), 180) }}
                                </p>
                                <div class="cup-meta mt-4 text-gray-300">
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
                                {{ $registrationOpen ? 'Daftar Tim' : 'Info Turnamen' }}
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-3 bg-dark-card border border-dark-border rounded-xl p-8 text-center text-sm text-gray-400">
                        Belum ada turnamen yang dipublikasikan.
                    </div>
                @endforelse
            </div>
        </div>
    </section>
    <!-- =========================================================
         4. PROFIL PELATIH
    ========================================================== -->
    <section id="profil-pelatih" class="py-12 sm:py-16 scroll-mt-20">
        <div data-live="profil-pelatih" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="match-heading">
                <h2 class="font-display">Tim pelatih</h2>
                <span class="passing-line" aria-hidden="true"></span>
                <a href="{{ route('public.coaches') }}" class="site-button"><x-admin.icon name="users" />Semua pelatih</a>
            </div>
            <div class="collection coaches-grid">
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
                    <div class="coach-profile bg-dark-card border border-dark-border hover:border-gold/40 rounded-xl p-4 sm:p-5 flex gap-4 sm:gap-5 items-start transition">
                        <img loading="lazy" decoding="async"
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
                                                <span class="career-mark" aria-hidden="true"></span>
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
        </div>
    </section>
    <!-- =========================================================
         5. PRESTASI SSB
    ========================================================== -->
    <section id="prestasi-ssb" class="py-12 sm:py-16 scroll-mt-20">
        <div data-live="prestasi-ssb" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="match-heading">
                <h2 class="font-display">Prestasi sekolah</h2>
                <span class="passing-line" aria-hidden="true"></span>
                <a href="{{ route('public.achievements') }}" class="site-button"><x-admin.icon name="award" />Semua prestasi</a>
            </div>
            <div class="collection achievements-grid">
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
                    <article class="award-story bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                        <div class="relative h-48 overflow-hidden">
                            <img loading="lazy" decoding="async"
                                src="{{ $aCover ? $achievement->publicCoverUrl() : $achFallbacks[$aIdx % count($achFallbacks)] }}"
                                alt="{{ $achievement->title }}"
                                class="w-full h-full object-cover"
                            >
                            <span class="award-label absolute top-3 left-3 bg-gold text-black text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">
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
        </div>
    </section>
    @include('partials.footer')
    @include('partials.live-refresh')
</body>
</html>
