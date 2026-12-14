@php
    $rupiah = fn ($amount) => 'Rp '.\Illuminate\Support\Number::format((float) $amount, maxPrecision: 2, locale: 'id');
    $hasPhoto = is_string(data_get($student->payload, 'photo')) && str_starts_with(data_get($student->payload, 'photo'), 'student-photos/');
    $initials = collect(preg_split('/\s+/u', trim($student->title)) ?: ['TS'])->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $birthDateValue = data_get($student->payload, 'birth_date');
    $birthDateLabel = $birthDateValue ? \Illuminate\Support\Carbon::parse($birthDateValue)->locale('id')->translatedFormat('d F Y') : null;
    $attendanceRate = $attendanceSummary['total'] > 0
        ? (int) round(($attendanceSummary['present'] / $attendanceSummary['total']) * 100)
        : null;
    $unpaidActionCount = $unpaidDues->count();
    $portalTabs = [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'compact' => 'Beranda'],
        ['id' => 'profil', 'label' => 'Profil Siswa', 'compact' => 'Profil'],
        ['id' => 'jadwal', 'label' => 'Jadwal Latihan', 'compact' => 'Jadwal'],
        ['id' => 'pembayaran', 'label' => 'Pembayaran Bulanan', 'compact' => 'Iuran', 'badge' => $unpaidActionCount > 0 ? $unpaidActionCount : null],
        ['id' => 'absensi', 'label' => 'Absensi Latihan', 'compact' => 'Absensi'],
    ];
    $pageTitle = collect($portalTabs)->firstWhere('id', $activeTab)['label'];
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal Siswa - Timore Soccer School</title>

    @include('partials.timore-fonts')

    @include('partials.site-theme')
    <script src="{{ asset('assets/site/js/profile-photo.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('assets/site/css/portal.css') }}">
</head>
<body class="portal-shell bg-dark-bg text-white font-sans antialiased min-h-screen flex flex-col overflow-x-hidden selection:bg-gold selection:text-black">

    <a class="portal-skip" href="#portal-content">Lewati ke konten</a>

    <header class="portal-header sticky top-0 z-40">
        <a href="{{ route('home') }}" class="portal-brand" aria-label="Timore Soccer School, halaman utama">
            <img src="{{ asset('assets/admin/images/timore-crest.png') }}" alt="" width="40" height="40">
            <span class="portal-brand-label">
                <strong>Timore Soccer School</strong>
                <small>Portal siswa dan wali</small>
            </span>
        </a>
        <div class="portal-header-inner">
            <h1 id="portal-page-title" class="portal-page-title" tabindex="-1">{{ $pageTitle }}</h1>
            <div class="portal-header-actions">
                @include('partials.site-theme-toggle')
                <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                    @csrf
                    <button type="submit" class="site-button site-button--quiet">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="flex-1 flex flex-col lg:flex-row">
        <!-- Portal navigation -->
        <aside aria-label="Menu Portal Siswa" class="portal-sidebar">
            <nav class="portal-nav" aria-label="Navigasi utama">
                @foreach ($portalTabs as $tabItem)
                    @php $isCurrent = $activeTab === $tabItem['id']; @endphp
                    <a
                        href="{{ route('portal.index', ['tab' => $tabItem['id']]) }}"
                        data-live="portal-link-{{ $tabItem['id'] }}"
                        data-tab-link="{{ $tabItem['id'] }}"
                        data-tab-title="{{ $tabItem['label'] }}"
                        aria-label="{{ $tabItem['label'].(!empty($tabItem['badge']) ? ', '.$tabItem['badge'].' tagihan' : '') }}"
                        class="portal-nav-link" @if($isCurrent) aria-current="page" @endif
                    >
                        <span class="portal-nav-item">
                            @switch($tabItem['id'])
                                @case('dashboard')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                                    @break
                                @case('profil')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    @break
                                @case('jadwal')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    @break
                                @case('pembayaran')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    @break
                                @case('absensi')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                    @break
                            @endswitch
                            <span class="portal-nav-label">{{ $tabItem['label'] }}</span>
                            <span class="portal-nav-label-mobile" aria-hidden="true">{{ $tabItem['compact'] }}</span>
                        </span>
                        @if (!empty($tabItem['badge']))
                            <span class="portal-nav-badge" aria-hidden="true">
                                {{ $tabItem['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="portal-sidebar-footer">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="site-button w-full">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
    <main id="portal-content" class="portal-main w-full flex-1 min-w-0" tabindex="-1">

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

<!-- =========================================================
             TAB 1: DASHBOARD RINGKASAN SISWA
        ========================================================== -->
        @php
            $dueFamily = fn ($due) => $familySummary->get($student->kk_key.':'.$due->billing_month?->toDateString());
            $reviewStatus = function ($due) use ($dueFamily) {
                if ($due->status !== 'unpaid') return $due->receiptReviewStatus();

                $family = $dueFamily($due);
                if ($family?->pending_id) return 'pending';

                return $family?->rejected_id ? 'rejected' : $due->receiptReviewStatus();
            };
        @endphp
        <div data-tab-panel="dashboard" data-live="portal-dashboard" class="{{ $activeTab === 'dashboard' ? '' : 'hidden' }} space-y-6">
            @if($notice = $duesNotices->first())
                <section class="bg-dark-surface border border-gold/30 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-white">Pemberitahuan SPP {{ \Illuminate\Support\Carbon::parse($notice->billing_month)->locale('id')->translatedFormat('F Y') }}</h2>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-300">{{ $notice->message }}</p>
                    </div>
                    <a href="{{ route('portal.index', ['tab' => 'pembayaran']) }}" class="text-sm font-semibold text-gold hover:underline">Lihat pembayaran</a>
                </section>
            @endif
            <section class="portal-overview" aria-labelledby="portal-student-name">
                <div class="portal-overview-pitch" aria-hidden="true"><span></span></div>
                <div class="portal-overview-inner">
                    <div class="portal-overview-identity">
                        <button type="button" data-profile-photo-open title="Unggah atau ubah foto profil" aria-label="Unggah atau ubah foto profil" class="site-photo-action relative group shrink-0 cursor-pointer">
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
                            <h2 id="portal-student-name" class="portal-student-name">
                                {{ $student->title }}
                            </h2>
                            <div class="portal-student-meta">
                                <span>
                                    {{ $account->username }}
                                </span>
                                @if ($student->date)
                                    <span>Bergabung {{ $student->date->locale('id')->translatedFormat('d M Y') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <dl class="portal-overview-stats">
                        <div>
                            <dt>Kelompok</dt>
                            <dd>{{ $ageGroup ?: ($student->subtitle ?: 'Umum') }}</dd>
                        </div>
                        <div>
                            <dt>Tagihan aktif</dt>
                            <dd>{{ $unpaidActionCount }}</dd>
                        </div>
                        <div>
                            <dt>Hadir latihan</dt>
                            <dd>{{ $attendanceSummary['present'] }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <div class="portal-dashboard-grid">
                <section class="portal-panel portal-dashboard-section">
                    <div class="flex flex-wrap items-start sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-dark-border/70">
                        <div class="flex items-start gap-3">
                            <span class="w-10 h-10 rounded-xl bg-gold/10 border border-gold/30 text-gold flex items-center justify-center shrink-0 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase leading-none">
                                        Jadwal latihan
                                    </h2>
                                    @if ($ageGroup)
                                        <span class="bg-gold/15 border border-gold/40 text-gold text-[10px] font-bold tracking-wider uppercase px-2.5 py-0.5 rounded">
                                            {{ $ageGroup }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-400 mt-1.5">
                                    Waktu latihan ditampilkan dalam WIT.
                                </p>
                            </div>
                        </div>
                        <button type="button" data-switch-tab="jadwal" class="site-button shrink-0">
                            Lihat jadwal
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
                            @php $slot = $schedule->scheduleSlot(); @endphp
                            <div class="portal-activity-row portal-schedule-row">
                                @if ($cover = $schedule->publicCoverUrl())
                                    <img class="portal-schedule-photo" src="{{ $cover }}" alt="" width="64" height="52" loading="lazy" decoding="async">
                                @endif
                                <div class="min-w-0">
                                    <h3 class="font-semibold text-sm text-white break-words">{{ $schedule->title }}</h3>
                                    <p class="text-xs text-gold mt-1 flex items-center gap-1.5">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ collect([$slot['day'] ? ucfirst($slot['day']) : null, $slot['time'], $slot['location']])->filter()->join(' • ') ?: $schedule->subtitle }}</span>
                                    </p>
                                    @if($schedule->scheduleCoach?->status === 'active')
                                        <p class="text-xs text-gray-400 mt-1">Pelatih {{ $schedule->scheduleCoach->title }}</p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="portal-empty">
                                <x-admin.icon name="calendar" />
                                <p>{{ $ageGroup ? "Belum ada jadwal latihan untuk {$ageGroup}." : 'Belum ada jadwal latihan.' }}</p>
                            </div>
                        @endforelse
                    </div>
                </section>

                <section class="portal-panel portal-dashboard-section">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-dark-border/70">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-gold/10 border border-gold/30 text-gold flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            </span>
                            <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase leading-none">
                                Status pembayaran
                            </h2>
                        </div>
                        <button type="button" data-switch-tab="pembayaran" class="site-button shrink-0">
                            Lihat iuran
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        @forelse ($dues->take(5) as $due)
                            <div class="portal-activity-row flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold text-white">
                                        {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? $due->date?->locale('id')->translatedFormat('F Y') ?? 'Periode Iuran' }}
                                    </p>
                                    <p class="text-[11px] text-gray-400 mt-0.5">{{ data_get($due->payload, 'enrollment_registration_id') ? 'Termasuk biaya pendaftaran' : (data_get($due->payload, 'covered_by_due_id') ? 'Dibayar bersama keluarga' : $rupiah($dueFamily($due)->amount ?? $due->amount)) }}</p>
                                </div>
                                @if ($due->status === 'paid')
                                    <span class="portal-payment-status text-emerald-400"><x-admin.icon name="check" /> Lunas</span>
                                @elseif ($due->status === 'waived')
                                    <span class="portal-payment-status text-sky-300">Dibebaskan</span>
                                @elseif ($reviewStatus($due) === 'rejected')
                                    <button type="button" data-switch-tab="pembayaran" class="site-button site-button--issue">Pembayaran gagal</button>
                                @elseif ($reviewStatus($due) === 'pending')
                                    <span class="portal-payment-status text-sky-300"><x-admin.icon name="clock" /> Menunggu verifikasi</span>
                                @else
                                    <button type="button" data-switch-tab="pembayaran" class="site-button">
                                        Unggah Bukti &rarr;
                                    </button>
                                @endif
                            </div>
                        @empty
                            <div class="portal-empty">
                                <x-admin.icon name="wallet" />
                                <p>Belum ada tagihan iuran tercatat.</p>
                            </div>
                        @endforelse
                    </div>
                </section>

                <section class="portal-panel portal-dashboard-section portal-attendance-band">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-dark-border/70">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            </span>
                            <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase leading-none">
                                Kehadiran latihan
                            </h2>
                        </div>
                        <button type="button" data-switch-tab="absensi" class="site-button shrink-0">
                            Lihat absensi
                        </button>
                    </div>

                    <div class="portal-attendance-content">
                        <div class="portal-attendance-rate">
                            @if ($attendanceRate !== null)
                                <div class="portal-attendance-caption">
                                    <span>{{ $attendanceSummary['present'] }} dari {{ $attendanceSummary['total'] }} sesi dihadiri</span>
                                    <strong>{{ $attendanceRate }}%</strong>
                                </div>
                                <div class="portal-attendance-track" role="progressbar" aria-label="Tingkat kehadiran"
                                    aria-valuenow="{{ $attendanceRate }}" aria-valuemin="0" aria-valuemax="100">
                                    <span style="width: {{ $attendanceRate }}%"></span>
                                </div>
                            @else
                                <p class="portal-row-meta">Belum ada sesi latihan yang dicatat.</p>
                            @endif
                        </div>
                        <dl class="portal-attendance-counts">
                            <div><dt>Hadir</dt><dd>{{ $attendanceSummary['present'] }}</dd></div>
                            <div><dt>Izin</dt><dd>{{ $attendanceSummary['excused'] }}</dd></div>
                            <div><dt>Sakit</dt><dd>{{ $attendanceSummary['sick'] }}</dd></div>
                            <div><dt>Alpa</dt><dd>{{ $attendanceSummary['absent'] }}</dd></div>
                        </dl>
                    </div>
                </section>
            </div>
        </div>

        <!-- =========================================================
             TAB 2: PROFIL SISWA
        ========================================================== -->
        <div data-tab-panel="profil" data-live="portal-profil" class="{{ $activeTab === 'profil' ? '' : 'hidden' }} grid grid-cols-1 xl:grid-cols-12 gap-5">
            <section class="xl:col-span-5 portal-panel bg-dark-surface border border-dark-border rounded-2xl space-y-5">
                <div class="flex items-center gap-4">
                    <button type="button" data-profile-photo-open aria-label="Unggah atau ubah foto profil" class="site-photo-action relative block shrink-0 cursor-pointer group">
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
                    </button>
                    <div class="min-w-0">
                        <span class="inline-block bg-gold/15 border border-gold/40 text-gold text-[10px] font-bold uppercase px-2.5 py-0.5 rounded">{{ $ageGroup ?? 'Siswa Aktif' }}</span>
                        <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase mt-1 truncate">{{ $student->title }}</h2>
                        <div class="flex flex-wrap items-center gap-2 mt-0.5">
                            <p class="text-xs text-gray-400 font-mono">{{ $account->username }}</p>
                            <button type="button" data-profile-photo-open class="site-button site-button--quiet">
                                {{ $hasPhoto ? 'Ganti Foto' : 'Unggah Foto' }}
                            </button>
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

            <div class="min-w-0 xl:col-span-7 space-y-5">
                <!-- Update Profil & Foto -->
                <section class="portal-panel bg-dark-surface border border-dark-border rounded-2xl">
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
                            <button type="button" data-profile-photo-open class="site-button">Atur foto profil</button>
                            @if ($hasPhoto)
                                <label class="inline-flex items-center gap-2 text-xs text-gray-400 mt-2">
                                    <input type="checkbox" name="remove_photo" value="1" class="rounded bg-dark-input border-dark-border">
                                    <span>Hapus foto profil saat menyimpan</span>
                                </label>
                            @endif
                        </div>
                        <div class="sm:col-span-2 flex justify-end">
                            <button type="submit" class="site-button site-button--primary w-full sm:w-auto">
                                SIMPAN PROFIL SISWA
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Ganti Kata Sandi -->
                <section class="portal-panel bg-dark-surface border border-dark-border rounded-2xl">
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
                            <button type="submit" class="site-button w-full sm:w-auto">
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
            <section class="portal-panel bg-dark-surface border border-dark-border rounded-2xl space-y-5">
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
                    <button type="button" data-switch-tab="absensi" class="site-button">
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
                            @if($schedule->scheduleCoach?->status === 'active')
                                <p class="text-xs text-gray-300">Pelatih {{ $schedule->scheduleCoach->title }}</p>
                            @endif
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
            @foreach ($duesNotices as $notice)
                <section class="bg-dark-surface border border-gold/30 rounded-xl p-4">
                    <h2 class="font-semibold text-white">Pemberitahuan SPP {{ \Illuminate\Support\Carbon::parse($notice->billing_month)->locale('id')->translatedFormat('F Y') }}</h2>
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-300">{{ $notice->message }}</p>
                </section>
            @endforeach
            <!-- Metode Pembayaran -->
            <section class="bg-dark-surface border border-gold/25 rounded-2xl p-6">
                <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                    METODE PEMBAYARAN IURAN
                </h2>
                <p class="text-xs sm:text-sm text-gray-400 mt-1 mb-5">
                    Lakukan pembayaran iuran melalui metode yang ditampilkan di bawah, lalu unggah bukti transfer pada tagihan terkait untuk verifikasi admin.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @forelse (array_filter(['Tunai' => $duesSettings?->cash, 'Transfer bank' => $duesSettings?->bank, 'E-wallet' => $duesSettings?->wallet]) as $label => $instruction)
                        <div class="bg-dark-card border border-dark-border rounded-xl p-4">
                            <span class="text-xs font-bold text-gold">{{ $label }}</span>
                            <p class="text-sm text-white mt-1 whitespace-pre-line">{{ $instruction }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-300">Hubungi admin untuk instruksi pembayaran iuran.</p>
                    @endforelse
                </div>
            </section>

            <!-- Tagihan Aktif -->
            <section class="portal-panel bg-dark-surface border border-dark-border rounded-2xl space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                            TAGIHAN IURAN AKTIF
                        </h2>
                        <p class="text-xs text-gray-400 mt-0.5">Unggah bukti transfer untuk mempercepat verifikasi pembayaran Anda.</p>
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
                        $review = $due->receiptReviewStatus();
                        $family = $dueFamily($due);
                        $pendingInFamily = ($family->pending_id ?? null) && (int) $family->pending_id !== $due->id && $review !== 'pending';
                        $failure = $review === 'rejected'
                            ? data_get($due->payload, 'receipt_rejection_reason')
                            : $familyRejections->get($family?->rejected_id);
                    @endphp
                    <div class="bg-dark-card border {{ $dueProof ? 'border-sky-500/40' : 'border-gold/30' }} rounded-xl p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-display font-extrabold text-xl text-white uppercase">
                                        Iuran {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? 'Bulanan' }}
                                    </h3>
                                    @if ($review === 'pending' || $pendingInFamily)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-sky-500/15 text-sky-300 border border-sky-500/30">
                                            Bukti Diunggah &bull; Menunggu Verifikasi Admin
                                        </span>
                                    @elseif ($reviewStatus($due) === 'rejected')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-red-500/15 text-red-300">Pembayaran gagal</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-500/15 text-gold border border-gold/30">
                                            Belum Lunas
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm font-bold text-gold mt-1">Nominal: {{ $rupiah($family->amount ?? $due->amount) }}</p>
                                @if (($family->member_count ?? 0) > 1)
                                    <p class="text-xs text-gray-400">Satu pembayaran untuk seluruh tagihan keluarga pada periode ini.</p>
                                @endif
                                @if ($until = data_get($due->payload, 'period_end'))
                                    <p class="text-xs text-gray-400">Periode {{ $due->billing_month?->locale('id')->translatedFormat('F Y') }} sampai {{ \Illuminate\Support\Carbon::parse($until)->locale('id')->translatedFormat('F Y') }}</p>
                                @endif
                                @if ((float) data_get($due->payload, 'discount_amount') > 0)
                                    <p class="text-xs text-gray-400">Potongan {{ $rupiah($due->payload['discount_amount']) }} · {{ $due->payload['discount_reason'] }}</p>
                                @endif
                                @if ($reviewStatus($due) === 'rejected')
                                    <p class="text-sm text-red-300"><strong>Pesan admin:</strong> {{ $failure }}</p>
                                    <p class="text-xs text-gray-400">Silakan unggah bukti pembayaran yang baru.</p>
                                @endif
                                @if ($dueProof)
                                    <p class="text-xs text-gray-400 mt-1">
                                        Metode: <span class="text-gray-200">{{ $dueMethod ?: 'Transfer' }}</span>
                                        @if ($dueNote) &bull; Pengirim: {{ $dueNote }} @endif
                                        @if ($uploadedAt) &bull; Diunggah {{ \Illuminate\Support\Carbon::parse($uploadedAt)->timezone('Asia/Jayapura')->locale('id')->translatedFormat('d M Y H:i') }} WIT @endif
                                    </p>
                                @endif
                            </div>

                            @if ($dueProof)
                                <a href="{{ route('portal.dues.receipt.show', $due) }}" target="_blank" rel="noopener noreferrer" class="site-button whitespace-nowrap shrink-0">
                                    Lihat Bukti Transfer
                                </a>
                            @endif
                        </div>

                        @if ($pendingInFamily)
                            <p class="text-sm text-gray-300">Bukti pembayaran keluarga sudah diunggah dan sedang diperiksa admin.</p>
                        @else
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
                                    <label for="receipt-{{ $due->id }}" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">BUKTI TRANSFER · MAKS. 2 MB</label>
                                    <input id="receipt-{{ $due->id }}" type="file" name="receipt" required data-receipt-kb="{{ \App\Support\UploadLimits::STORED_KB }}" aria-describedby="receipt-hint-{{ $due->id }} receipt-feedback-{{ $due->id }}" accept="image/jpeg,image/png,image/webp,application/pdf" class="w-full bg-dark-input border border-dark-border rounded-lg px-2.5 py-1.5 text-xs text-gray-300 file:mr-2.5 file:py-1 file:px-2.5 file:rounded file:border-0 file:bg-gold/15 file:text-gold file:font-semibold">
                                    <small id="receipt-hint-{{ $due->id }}" class="text-xs text-gray-400">JPG, PNG, WebP, atau PDF.</small>
                                    <p id="receipt-feedback-{{ $due->id }}" class="text-xs text-red-400 mt-1" role="status"></p>
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="site-button site-button--primary w-full">
                                        {{ $dueProof ? 'Kirim Ulang' : 'Unggah Bukti' }}
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="bg-dark-card border border-emerald-500/30 rounded-xl p-6 text-center">
                        <p class="text-sm font-semibold text-emerald-400">{{ $paidDues->isEmpty() ? 'Belum ada tagihan yang perlu dibayar.' : 'Semua tagihan iuran bulanan Anda saat ini sudah lunas.' }}</p>
                        <p class="text-xs text-gray-400 mt-1">Riwayat pembayaran lengkap dapat dilihat di bawah.</p>
                    </div>
                @endforelse
            </section>

            <!-- Riwayat Pembayaran (dalam Tab Pembayaran Bulanan) -->
            <section id="riwayat-pembayaran" class="portal-panel bg-dark-surface border border-dark-border rounded-2xl space-y-4">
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
                                            Iuran &bull; {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? 'Periode' }}
                                        </p>
                                        <p class="text-sm font-bold text-gold mt-0.5">{{ data_get($due->payload, 'enrollment_registration_id') ? 'Termasuk biaya pendaftaran' : (data_get($due->payload, 'covered_by_due_id') ? 'Dibayar bersama keluarga' : $rupiah($dueFamily($due)->amount ?? $due->amount)) }}</p>
                                    </div>
                                    @if ($due->status === 'paid')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-400 shrink-0">Lunas</span>
                                    @elseif ($due->status === 'waived')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/15 text-sky-300">Dibebaskan</span>
                                        <p class="text-xs text-gray-400">{{ data_get($due->payload, 'waiver_reason') ?? data_get($due->payload, 'discount_reason') }}</p>
                                    @elseif ($reviewStatus($due) === 'rejected')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-500/15 text-red-300">Pembayaran gagal</span>
                                    @elseif ($reviewStatus($due) === 'pending')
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
                                            Iuran &bull; {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? 'Periode' }}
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
                                        <td class="py-3.5 pr-4 font-semibold text-white">{{ data_get($due->payload, 'enrollment_registration_id') ? 'Termasuk biaya pendaftaran' : (data_get($due->payload, 'covered_by_due_id') ? 'Dibayar bersama keluarga' : $rupiah($dueFamily($due)->amount ?? $due->amount)) }}</td>
                                        <td class="py-3.5 pr-4">
                                            @if ($due->status === 'paid')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-400">Lunas</span>
                                            @elseif ($due->status === 'waived')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/15 text-sky-300">Dibebaskan</span>
                                                <p class="text-xs text-gray-400">{{ data_get($due->payload, 'waiver_reason') ?? data_get($due->payload, 'discount_reason') }}</p>
                                            @elseif ($reviewStatus($due) === 'rejected')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-500/15 text-red-300">Pembayaran gagal</span>
                                            @elseif ($reviewStatus($due) === 'pending')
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
             TAB 5: Kehadiran latihan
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

            <section class="portal-panel bg-dark-surface border border-dark-border rounded-2xl space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                            REKAP Kehadiran latihan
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

    </main>

    <footer class="border-t border-dark-border/60 py-4 px-4 text-center text-[11px] text-gray-500">
        &copy; {{ date('Y') }} Timore Soccer School &bull; Portal Siswa
    </footer>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabLinks = document.querySelectorAll('[data-tab-link]');
            const tabPanels = document.querySelectorAll('[data-tab-panel]');
            const title = document.getElementById('portal-page-title');
            const tabs = new Map(Array.from(tabLinks, link => [link.dataset.tabLink, link]));
            const currentTab = () => {
                const tab = new URL(window.location.href).searchParams.get('tab');
                return tab === 'riwayat' ? 'pembayaran' : tabs.has(tab) ? tab : 'dashboard';
            };

            function activateTab(tabId, updateHistory) {
                const link = tabs.get(tabId);
                if (!link) return;

                tabPanels.forEach(panel => {
                    panel.classList.toggle('hidden', panel.dataset.tabPanel !== tabId);
                });
                tabLinks.forEach(tabLink => {
                    if (tabLink === link) tabLink.setAttribute('aria-current', 'page');
                    else tabLink.removeAttribute('aria-current');
                });
                title.textContent = link.dataset.tabTitle;
                if (updateHistory && currentTab() !== tabId) {
                    window.history.pushState({}, '', link.href);
                }
                title.focus({ preventScroll: true });
                window.scrollTo({ top: 0, behavior: 'instant' });
            }

            document.addEventListener('click', function (event) {
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                const control = event.target.closest('[data-tab-link], [data-switch-tab]');
                const tabId = control?.dataset.tabLink ?? control?.dataset.switchTab;
                if (!tabs.has(tabId)) return;

                event.preventDefault();
                activateTab(tabId, true);
            });

            window.addEventListener('popstate', () => activateTab(currentTab(), false));
        });
    </script>
    @include('portal.profile-photo-editor')
    <script>
        document.addEventListener('change', event => {
            const input = event.target;
            if (!input.matches('input[data-receipt-kb]')) return;
            const file = input.files[0];
            const limit = Number(input.dataset.receiptKb);
            const feedback = document.getElementById('receipt-feedback-' + input.id.slice('receipt-'.length));
            let message = '';
            if (file?.type && !input.accept.split(',').includes(file.type)) {
                message = 'Format file belum didukung. Pilih JPG, PNG, WebP, atau PDF.';
            } else if (file?.size > limit * 1024) {
                const size = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(file.size / 1048576);
                message = `Ukuran file ${size} MB. Batasnya ${limit / 1024} MB. Kecilkan file atau pilih yang lain.`;
            }
            input.setCustomValidity(message);
            if (message) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
            feedback.textContent = message;
        });
    </script>
    @include('partials.live-refresh', ['liveVersionUrl' => route('portal.live-version')])
</body>
</html>
