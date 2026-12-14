@extends('admin.layouts.admin')
@section('title', 'Dashboard Overview')
@section('description', 'Selamat datang, Administrator. Berikut ringkasan operasional Timore Soccer School.')
@push('page-scripts')
    @if(is_file(public_path('assets/admin/js/enhancements/registration-chart.js')))
        <script type="module" src="{{ asset('assets/admin/js/enhancements/registration-chart.js') }}"></script>
    @endif
@endpush
@section('header-action')
    <form class="inline-filter" data-auto-filter="navigate" action="{{ route('admin.dashboard') }}">
        <input type="hidden" name="months" value="{{ $months }}">
        <label for="period">Periode</label>
        <select id="period" name="period">
            <option value="current" @selected($period === 'current')>Bulan ini</option>
            <option value="previous" @selected($period === 'previous')>Bulan lalu</option>
        </select>
        <noscript><button class="btn" type="submit">Lihat periode</button></noscript>
    </form>
@endsection
@section('content')
    @if($duesNotice)
        @php
            $duesMonth = \Illuminate\Support\Carbon::parse($duesNotice->billing_month);
        @endphp
        <section class="panel dashboard-notice" aria-labelledby="dues-notice-heading">
            <span class="dashboard-notice-icon"><x-admin.icon name="receipt" /></span>
            <div class="dashboard-notice-body">
                <h2 id="dues-notice-heading">Pemberitahuan SPP {{ $duesMonth->locale('id')->translatedFormat('F Y') }}</h2>
                <p>{{ $duesNotice->message }}</p>
            </div>
            <form method="POST" action="{{ route('admin.dues.notices.read') }}" data-submit-once>
                @csrf
                <input type="hidden" name="month" value="{{ $duesMonth->format('Y-m') }}">
                <button class="btn primary" type="submit">Buka iuran</button>
            </form>
        </section>
    @endif
    @php
        $cards = [
            ['student-card', 'Siswa aktif', $counts['students'], 'Siswa dengan status aktif', 'students', ['status' => 'active']],
            ['file-plus', 'Pendaftaran dalam proses', $counts['registrations'], 'Pendaftaran, pembayaran, dan pengiriman akses', 'registrations', ['status' => 'attention', 'period' => $period]],
            ['clock', 'Kedaluwarsa', $counts['expired'], 'Pendaftaran melewati batas '.\App\Models\AdminRecord::STUDENT_REGISTRATION_DAYS.' hari', 'registrations', ['status' => 'expired', 'period' => $period]],
            ['trophy', 'Turnamen', $counts['tournaments'], 'Turnamen terbit yang mendatang', 'tournaments', ['status' => 'upcoming']],
        ];
        $activityIcons = [
            'registrations' => 'file-plus', 'team-registrations' => 'file-plus',
            'students' => 'student-card', 'attendances' => 'clipboard-check',
            'dues' => 'wallet', 'cashbook' => 'wallet', 'schedules' => 'calendar', 'tournaments' => 'trophy',
        ];
    @endphp
    <section class="stats dashboard-stats" aria-label="Ringkasan operasional">
        @foreach ($cards as [$icon, $label, $value, $hint, $section, $filters])
            <a class="stat" href="{{ route('admin.index', ['section' => $section, ...$filters]) }}">
                <span class="dashboard-stat-top"><span class="stat-icon"><x-admin.icon :name="$icon" /></span><x-admin.icon name="chevron" class="dashboard-stat-arrow" /></span>
                <strong>{{ number_format($value, 0, ',', '.') }}</strong>
                <span class="stat-label">{{ $label }}</span>
                <small>{{ $hint }}</small>
            </a>
        @endforeach
    </section>

    <div class="dashboard-grid">
        <section class="panel" aria-labelledby="actions-title">
            <div class="panel-head">
                <h2 id="actions-title">Perlu Tindakan @if($pendingTotal)<span style="color: var(--text-muted); font-weight: 500">({{ number_format($pendingTotal, 0, ',', '.') }})</span>@endif</h2>
                <a class="text-link" href="{{ route('admin.index', ['section' => 'registrations', 'status' => 'attention']) }}">Lihat semua <x-admin.icon name="chevron" /></a>
            </div>
            @forelse ($pending as $registration)
                <div class="activity">
                    <span class="activity-icon tone-warning">
                        <x-admin.icon name="clock" />
                    </span>
                    <div class="activity-copy">
                        <strong>{{ $registration->title }}</strong>
                        <x-admin.status-badge :status="$registration->status" />
                        <small>Masuk {{ $registration->created_at->locale('id')->diffForHumans() }}</small>
                    </div>
                    <a class="btn mini" href="{{ route('admin.index', ['section' => 'registrations', 'q' => $registration->title, 'status' => $registration->status]) }}">Periksa</a>
                </div>
            @empty
                <div class="empty compact"><x-admin.icon name="check" class="empty-icon" /><h3>Tidak ada tindakan mendesak</h3><p>Semua pekerjaan yang terpantau sudah tertangani.</p></div>
            @endforelse
        </section>

        <section class="panel" aria-labelledby="schedule-title">
            <div class="panel-head">
                <h2 id="schedule-title">Jadwal Latihan</h2>
                <a class="text-link" href="{{ route('admin.index', 'schedules') }}">Lihat jadwal <x-admin.icon name="chevron" /></a>
            </div>
            @foreach ($holidays as $holiday)
                <div class="schedule-feature">
                    <span class="activity-icon tone-info"><x-admin.icon name="calendar" /></span>
                    <div>
                        <small>{{ $holiday->session_date->locale('id')->translatedFormat('l, d M Y') }} · WIT</small>
                        <h3>{{ $holiday->schedule->title }} <x-admin.status-badge status="holiday" /></h3>
                        <p>{{ $holiday->reason }}</p>
                    </div>
                </div>
            @endforeach
            @if ($routine->isNotEmpty())
                <p class="section-caption schedule-caption">Jadwal mingguan</p>
            @endif
            @forelse ($routine as $slot)
                <div class="activity">
                    @if(data_get($slot->payload, 'cover'))
                        <img class="record-thumbnail" src="{{ route('admin.cover', ['schedules', $slot]) }}" alt="" loading="lazy" width="48" height="40">
                    @else
                        <span class="activity-icon"><x-admin.icon name="calendar" /></span>
                    @endif
                    <div class="activity-copy"><strong>{{ $slot->title }}</strong><small>{{ $slot->subtitle }}</small></div>
                </div>
            @empty
                @if($holidays->isEmpty())<div class="empty compact"><h3>Jadwal latihan belum tersedia</h3></div>@endif
            @endforelse
        </section>

        <section class="panel dashboard-trend" aria-labelledby="trend-title">
            <div class="panel-head trend-header">
                <h2 id="trend-title">Tren Pendaftaran</h2>
                <form class="inline-filter" data-auto-filter="navigate" action="{{ route('admin.dashboard') }}">
                    <input type="hidden" name="period" value="{{ $period }}">
                    <label for="months" class="sr-only">Rentang tren</label>
                    <select id="months" name="months">
                        @foreach ([3, 6, 12] as $range)
                            <option value="{{ $range }}" @selected($months === $range)>{{ $range }} bulan</option>
                        @endforeach
                    </select>
                    <noscript><button class="btn mini" type="submit">Lihat tren</button></noscript>
                </form>
            </div>
            <p class="section-caption">Jumlah pendaftaran yang diterima per bulan.</p>
            @php($peak = max(1, $trend->max('total')))
            <div class="trend-visual">
                <div id="registration-chart"></div>
                <ul class="chart" aria-label="Jumlah pendaftaran per bulan">
                    @foreach ($trend as $point)
                        <li data-trend-label="{{ $point['label'] }}" data-trend-total="{{ $point['total'] }}">
                            <span class="chart-total">{{ $point['total'] }}</span>
                            <span class="chart-track" aria-hidden="true"><span style="--bar: {{ $point['total'] / $peak * 100 }}%"></span></span>
                            <span class="chart-label">{{ $point['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="panel" aria-labelledby="activity-title">
            <div class="panel-head"><h2 id="activity-title">Aktivitas Terbaru</h2></div>
            @forelse ($recent as $record)
                <a class="activity activity-link" href="{{ $record->section === 'attendances'
                    ? route('admin.attendances.index', ['class' => data_get($record->payload, 'group'), 'date' => $record->date?->toDateString()])
                    : route('admin.index', ['section' => $record->section, 'q' => $record->title]) }}">
                    <span class="activity-icon"><x-admin.icon :name="$activityIcons[$record->section] ?? 'file'" /></span>
                    <div class="activity-copy"><strong>{{ $record->title }}</strong>
                        <small>{{ $sectionLabels[$record->section] ?? $record->section }} · {{ $record->updated_at->copy()->timezone('Asia/Jayapura')->locale('id')->translatedFormat('d M, H.i') }} WIT</small></div>
                    <x-admin.icon name="chevron" />
                </a>
            @empty
                <div class="empty compact"><p>Belum ada aktivitas tercatat.</p></div>
            @endforelse
        </section>
    </div>
    @if($spotlights->isNotEmpty())
        <section class="spotlight-section" aria-labelledby="spotlight-heading">
            <div class="panel-head"><h2 id="spotlight-heading">Sorotan Timore</h2></div>
            <div class="content-card-grid">
                @foreach($spotlights as $record)
                    @include('admin.content-card', ['overview' => true])
                    @include('admin.content-preview', ['overview' => true, 'contentFields' => \App\Models\AdminContentFields::for($record->section)])
                @endforeach
            </div>
        </section>
    @endif
@endsection
