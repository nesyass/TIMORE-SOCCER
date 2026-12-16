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
        ['id' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Beranda', 'compact' => 'Beranda'],
        ['id' => 'profil', 'icon' => 'student-card', 'label' => 'Profil Siswa', 'compact' => 'Profil'],
        ['id' => 'jadwal', 'icon' => 'calendar', 'label' => 'Jadwal Latihan', 'compact' => 'Jadwal'],
        ['id' => 'pembayaran', 'icon' => 'wallet', 'label' => 'Pembayaran SPP', 'compact' => 'SPP', 'badge' => $unpaidActionCount > 0 ? $unpaidActionCount : null],
        ['id' => 'absensi', 'icon' => 'clipboard-check', 'label' => 'Presensi Latihan', 'compact' => 'Presensi'],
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

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @include('partials.site-theme')
    <script src="{{ asset('assets/site/js/profile-photo.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('assets/site/css/portal.css').'?v='.filemtime(public_path('assets/site/css/portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/css/feedback.css').'?v='.filemtime(public_path('assets/site/css/feedback.css')) }}">
</head>
<body class="portal-shell bg-dark-bg text-white font-sans antialiased min-h-screen flex flex-col overflow-x-hidden selection:bg-gold selection:text-black">

    <a class="portal-skip" href="#portal-content">Lewati ke konten</a>

    <header class="portal-header sticky top-0 z-40">
        <a href="{{ route('portal.index') }}" data-switch-tab="dashboard" class="portal-brand" aria-label="Beranda siswa Timore Soccer School">
            <img src="{{ asset('assets/admin/images/timore-crest.png') }}" alt="" width="40" height="40">
            <span class="portal-brand-label">
                <strong>Timore Soccer School</strong>
                <small>Portal siswa dan wali</small>
            </span>
        </a>
        <div class="portal-header-inner">
            <h1 id="portal-page-title" aria-live="polite" class="sr-only">{{ $pageTitle }}</h1>
            <button type="button" id="portal-return" hidden aria-label="Kembali">
                <x-admin.icon name="chevron"/><span></span>
            </button>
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
                    @continue($tabItem['id'] === 'absensi')
                    @php $isCurrent = ($activeTab === 'absensi' ? 'jadwal' : $activeTab) === $tabItem['id']; @endphp
                    <a
                        href="{{ route('portal.index', ['tab' => $tabItem['id']]) }}"
                        data-live="portal-link-{{ $tabItem['id'] }}"
                        data-tab-link="{{ $tabItem['id'] }}"
                        data-tab-title="{{ $tabItem['label'] }}"
                        aria-label="{{ $tabItem['label'].(!empty($tabItem['badge']) ? ', '.$tabItem['badge'].' tagihan' : '') }}"
                        class="portal-nav-link" @if($isCurrent) aria-current="page" @endif
                    >
                        <span class="portal-nav-item">
                            <x-admin.icon :name="$tabItem['icon']" />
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

            @include('partials.field-mark')
            <div class="portal-sidebar-footer">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="site-button w-full">
                        <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
                            <path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5M9 12h12m-5-5 5 5-5 5"/>
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
    <main id="portal-content" class="portal-main w-full flex-1 min-w-0" tabindex="-1">

        @if (session('success'))
            <div class="notice notice-success rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-xs sm:text-sm text-emerald-400" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="notice notice-error rounded-xl bg-red-500/10 border border-red-500/30 px-4 py-3 text-xs sm:text-sm text-red-400" role="alert">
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
                <section class="dues-notification bg-dark-surface border border-gold/30 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-white">Pemberitahuan SPP {{ \Illuminate\Support\Carbon::parse($notice->billing_month)->locale('id')->translatedFormat('F Y') }}</h2>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-300">{{ $notice->message }}</p>
                    </div>
                    <a href="{{ route('portal.index', ['tab' => 'pembayaran']) }}" class="text-sm font-semibold text-gold hover:underline">Lihat pembayaran</a>
                </section>
            @endif
            <section class="portal-overview" aria-labelledby="portal-student-name">
                <img class="portal-overview-pitch" src="{{ asset('assets/site/pitch.svg') }}" alt="" width="480" height="320">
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
                            <p class="portal-kicker">Profil pemain</p>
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
                            <dt>Tagihan SPP</dt>
                            <dd>{{ $unpaidActionCount }}</dd>
                        </div>
                        <div>
                            <dt>Hadir latihan</dt>
                            <dd>{{ $attendanceSummary['present'] }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <div @class(['portal-dashboard-grid', 'is-stacked' => $matchingSchedules->count() >= 2 && $dues->count() <= 2])>
                <section class="portal-panel portal-dashboard-section">
                <div class="portal-section-head">
                    <h2><x-admin.icon name="calendar" />Jadwal latihan</h2>
                    <button type="button" data-switch-tab="jadwal" class="site-button">Lihat jadwal</button>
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

                    @include('portal.training', ['compact' => true])
                </section>

                <section class="portal-panel portal-dashboard-section">
                <div class="portal-section-head">
                    <h2><x-admin.icon name="wallet" />Status pembayaran</h2>
                    <button type="button" data-switch-tab="pembayaran" class="site-button">Lihat SPP</button>
                </div>
                    <div class="payment-preview">
                        @forelse ($dues->take(5) as $due)
                            <div class="portal-activity-row flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="payment-period">
                                        {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? $due->date?->locale('id')->translatedFormat('F Y') ?? 'Periode SPP' }}
                                    </p>
                                    <p class="portal-row-meta">{{ data_get($due->payload, 'enrollment_registration_id') ? 'Termasuk biaya pendaftaran' : (data_get($due->payload, 'covered_by_due_id') ? 'Dibayar bersama keluarga' : $rupiah($dueFamily($due)->amount ?? $due->amount)) }}</p>
                                </div>
                                @if ($due->status === 'paid')
                                    <span class="portal-payment-status text-emerald-400"><x-admin.icon name="check" /> Lunas</span>
                                @elseif ($due->status === 'waived')
                                    <span class="portal-payment-status text-sky-300">Dibebaskan</span>
                                @elseif ($reviewStatus($due) === 'rejected')
                                    <button type="button" data-switch-tab="pembayaran" class="site-button site-button--issue">Pembayaran gagal</button>
                                @elseif ($reviewStatus($due) === 'pending')
                                    <span class="portal-payment-status text-sky-300"><x-admin.icon name="clock" /> Menunggu validasi</span>
                                @else
                                    <button type="button" data-switch-tab="pembayaran" class="site-button">
                                        Unggah Bukti
                                    </button>
                                @endif
                            </div>
                        @empty
                            <div class="portal-empty">
                                <x-admin.icon name="wallet" />
                                <p>Belum ada tagihan SPP tercatat.</p>
                            </div>
                        @endforelse
                    </div>
                </section>

                <section class="portal-panel portal-dashboard-section portal-attendance-band">
                <div class="portal-section-head">
                    <h2><x-admin.icon name="clipboard-check" />Presensi latihan</h2>
                    <button type="button" data-switch-tab="absensi" class="site-button">Lihat presensi</button>
                </div>
                @include('portal.attendance-summary')
                </section>
            </div>
        </div>

        <!-- =========================================================
             TAB 2: PROFIL SISWA
        ========================================================== -->
        <div data-tab-panel="profil" data-live="portal-profil" class="{{ $activeTab === 'profil' ? '' : 'hidden' }} grid items-start grid-cols-1 xl:grid-cols-12 gap-5">
            <section class="xl:col-span-5 portal-panel bg-dark-surface border border-dark-border rounded-2xl space-y-5">
                <div class="profile-identity">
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
                        <h2>{{ $student->title }}</h2>
                        <p class="portal-row-meta">{{ $account->username }}</p>
                        @if ($ageGroup ?: $student->subtitle)
                            <span class="player-class">Kelas {{ $ageGroup ?: $student->subtitle }}</span>
                        @endif
                    </div>
                </div>

                <dl class="profile-fields">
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

            <div class="min-w-0 xl:col-span-7 space-y-3">
                <!-- Update Profil & Foto -->
                <details class="portal-panel profile-option" name="profile-settings" @if($errors->hasAny(['birth_date','address','whatsapp','photo','remove_photo'])) open @endif>
                    <summary>
                        <span class="profile-return"><x-admin.icon name="chevron"/><span class="sr-only">Kembali ke profil</span></span>
                        <x-admin.icon name="student-card" />
                        <span>Perbarui data<small>Data pribadi, kontak, dan foto</small></span>
                    </summary>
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
                                Simpan perubahan
                            </button>
                        </div>
                    </form>
                </details>

                <!-- Ganti Kata Sandi -->
                <details class="portal-panel profile-option" name="profile-settings" @if($errors->hasAny(['current_password','password','password_confirmation'])) open @endif>
                    <summary>
                        <span class="profile-return"><x-admin.icon name="chevron"/><span class="sr-only">Kembali ke profil</span></span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="12" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3M12 15v2"/></svg>
                        <span>Ubah kata sandi<small>Atur kata sandi untuk masuk ke akun</small></span>
                    </summary>
                    <form method="POST" action="{{ route('portal.password') }}" class="password-change grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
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
                                Simpan kata sandi
                            </button>
                        </div>
                    </form>
                </details>
            </div>
        </div>

        <!-- =========================================================
             TAB 3: JADWAL LATIHAN SESUAI KELOMPOK USIA
        ========================================================== -->
        <div data-tab-panel="jadwal" data-live="portal-jadwal" class="{{ $activeTab === 'jadwal' ? '' : 'hidden' }} space-y-6">
            <section class="portal-panel bg-dark-surface border border-dark-border rounded-2xl space-y-5">
                <div class="portal-section-head">
                    <h2><x-admin.icon name="calendar" />Latihan{{ $ageGroup ? ' '.$ageGroup : ' rutin' }}</h2>
                    <button type="button" data-switch-tab="absensi" class="site-button">Lihat presensi</button>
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

                @include('portal.training', ['compact' => false])
            </section>
        </div>

        <!-- =========================================================
             TAB 4: PEMBAYARAN SPP & RIWAYAT PEMBAYARAN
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
                    METODE PEMBAYARAN SPP
                </h2>
                <p class="text-xs sm:text-sm text-gray-400 mt-1 mb-5">
                    Pilih metode pembayaran SPP. Jika membayar lewat transfer, unggah bukti pada tagihan agar admin bisa memvalidasinya.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @forelse (array_filter(['Tunai' => $duesSettings?->cash, 'Transfer bank' => $duesSettings?->bank, 'E-wallet' => $duesSettings?->wallet]) as $label => $instruction)
                        <div class="bg-dark-card border border-dark-border rounded-xl p-4">
                            <span class="text-xs font-bold text-gold">{{ $label }}</span>
                            <p class="text-sm text-white mt-1 whitespace-pre-line">{{ $instruction }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-300">Hubungi admin untuk instruksi pembayaran SPP.</p>
                    @endforelse
                </div>
            </section>

            <!-- Tagihan Aktif -->
            <section class="portal-panel bg-dark-surface border border-dark-border rounded-2xl space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                            TAGIHAN SPP AKTIF
                        </h2>
                        <p class="text-xs text-gray-400 mt-0.5">Unggah bukti transfer untuk mempercepat validasi pembayaran Anda.</p>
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
                                        SPP {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? 'Bulanan' }}
                                    </h3>
                                    @if ($review === 'pending' || $pendingInFamily)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-sky-500/15 text-sky-300 border border-sky-500/30">
                                            Bukti diunggah &bull; Menunggu validasi admin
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
                        <p class="text-sm font-semibold text-emerald-400">{{ $paidDues->isEmpty() ? 'Belum ada tagihan yang perlu dibayar.' : 'Semua tagihan SPP sudah lunas.' }}</p>
                        <p class="text-xs text-gray-400 mt-1">Riwayat pembayaran lengkap dapat dilihat di bawah.</p>
                    </div>
                @endforelse
            </section>

            <!-- Riwayat Pembayaran (dalam Tab Pembayaran SPP) -->
            <section id="riwayat-pembayaran" class="portal-panel bg-dark-surface border border-dark-border rounded-2xl space-y-4">
                <div>
                    <h2 class="font-display font-extrabold text-2xl tracking-wide text-white uppercase">
                        RIWAYAT PEMBAYARAN
                    </h2>
                    <p class="text-xs text-gray-400 mt-0.5">Daftar seluruh pembayaran SPP dan pendaftaran yang tercatat untuk {{ $student->title }}.</p>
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
                                $hasProof = $receiptIds->has($due->id);
                            @endphp
                            <div class="bg-dark-card border border-dark-border rounded-xl p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-white">
                                            SPP &bull; {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? 'Periode' }}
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
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/15 text-sky-300 shrink-0">Menunggu validasi</span>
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
                                        <a href="{{ route('portal.dues.receipt.show', $due) }}" target="_blank" rel="noopener noreferrer" class="portal-proof-link"><x-admin.icon name="receipt"/>Lihat bukti</a>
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
                                    Validasi admin &bull; {{ $registrationRecord->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}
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
                                        $hasProof = $receiptIds->has($due->id);
                                    @endphp
                                    <tr>
                                        <td class="py-3.5 pr-4 font-semibold text-white">
                                            SPP &bull; {{ $due->billing_month?->locale('id')->translatedFormat('F Y') ?? 'Periode' }}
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
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/15 text-sky-300">Menunggu validasi</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-gold">Belum Lunas</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 text-right">
                                            @if ($hasProof)
                                                <a href="{{ route('portal.dues.receipt.show', $due) }}" target="_blank" rel="noopener noreferrer" class="portal-proof-link"><x-admin.icon name="receipt"/>Lihat bukti</a>
                                            @else
                                                <span class="text-gray-500">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                @if ($registrationRecord && (float) $registrationRecord->amount > 0)
                                    <tr>
                                        <td class="py-3.5 pr-4 font-semibold text-white">Pendaftaran Awal Siswa</td>
                                        <td class="py-3.5 pr-4 text-gray-300">Validasi admin</td>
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
             TAB 5: Presensi latihan
        ========================================================== -->
        <div data-tab-panel="absensi" data-live="portal-absensi" class="{{ $activeTab === 'absensi' ? '' : 'hidden' }} space-y-6">
            <section class="portal-panel">
                @include('portal.attendance-summary')
            </section>
            <section class="portal-panel">
                <div class="portal-section-head">
                    <h2><x-admin.icon name="clipboard-check" />Riwayat presensi</h2>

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
                    <article class="attendance-entry">
                        <div class="session-date" aria-hidden="true">
                            <strong>{{ $attendance->date?->format('d') }}</strong>
                            {{ $attendance->date?->locale('id')->translatedFormat('M') }}
                        </div>
                        <div>
                            <p class="portal-row-meta">{{ $attendance->date?->locale('id')->translatedFormat('l, d M Y') ?? 'Tanggal sesi' }}</p>
                            <h3>{{ $attendance->title }}</h3>
                            @if ($attendance->subtitle || data_get($attendance->payload, 'notes'))
                                <p class="portal-row-meta">{{ $attendance->subtitle ?: data_get($attendance->payload, 'notes') }}</p>
                            @endif
                        </div>
                        <span class="attendance-status {{ $attClass }}">{{ $attLabel }}</span>
                    </article>
                @empty
                    <div class="portal-empty"><x-admin.icon name="clipboard-check" />Belum ada presensi latihan yang tercatat.</div>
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
            tabs.set('absensi', tabs.get('jadwal'));
            const currentTab = () => {
                const tab = new URL(window.location.href).searchParams.get('tab');
                return tab === 'riwayat' ? 'pembayaran' : tabs.has(tab) ? tab : 'dashboard';
            };

            const back = document.getElementById('portal-return');
            const previous = document.referrer ? new URL(document.referrer) : null;
            if (currentTab() === 'absensi' && !history.state?.portalFrom &&
                previous?.origin === location.origin && previous.pathname === location.pathname &&
                previous.searchParams.get('tab') === 'absensi' && previous.search !== location.search &&
                (window.navigation?.canGoBack ?? history.length > 1)) {
                history.replaceState({ ...history.state, portalFrom: 'absensi' }, '');
            }
            function syncBack(tabId) {
                const from = history.state?.portalFrom;
                back.hidden = !from && tabId !== 'absensi';
                back.title = from === 'absensi' ? 'Kembali ke halaman presensi sebelumnya'
                    : 'Kembali ke ' + (tabs.get(from)?.dataset.tabTitle ?? 'Jadwal latihan');
                back.setAttribute('aria-label', back.title);
                back.querySelector('span').textContent = from === 'dashboard' ? 'Beranda' : from === 'absensi' ? 'Presensi' : 'Jadwal';
            }
            syncBack(currentTab());
            back.addEventListener('click', () => {
                if (history.state?.portalFrom) return history.back();
                history.replaceState({}, '', tabs.get('jadwal').href);
                activateTab('jadwal', false);
                window.scrollTo({ top: 0, behavior: 'instant' });
            });

            function activateTab(tabId, updateHistory, fromDetail = false) {
                const link = tabs.get(tabId);
                if (!link) return;

                tabPanels.forEach(panel => {
                    panel.classList.toggle('hidden', panel.dataset.tabPanel !== tabId);
                });
                tabLinks.forEach(tabLink => {
                    if (tabLink === link) tabLink.setAttribute('aria-current', 'page');
                    else tabLink.removeAttribute('aria-current');
                });
                title.textContent = tabId === 'absensi' ? 'Presensi Latihan' : link.dataset.tabTitle;
                if (updateHistory && currentTab() !== tabId) {
                    const destination = new URL(link.href);
                    destination.searchParams.set('tab', tabId);
                    const state = fromDetail ? { portalFrom: currentTab() } : {};
                    window.history.pushState(state, '', destination);
                }
                syncBack(tabId);
                document.getElementById("portal-content").focus({ preventScroll: true });
                if (updateHistory) window.scrollTo({ top: 0, behavior: 'instant' });
            }

            document.addEventListener('click', function (event) {
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                const control = event.target.closest('[data-tab-link], [data-switch-tab]');
                const tabId = control?.dataset.tabLink ?? control?.dataset.switchTab;
                if (!tabs.has(tabId)) return;

                event.preventDefault();
                activateTab(tabId, true, !!control.closest('[data-tab-panel]'));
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
