@extends('admin.layouts.admin')
@section('title','Beranda')
@section('description', $day->locale('id')->translatedFormat('l, d F Y'))
@section('content')
    @push('page-styles')
        <link rel="stylesheet" href="{{ asset('assets/admin/css/overview.css').'?v='.filemtime(public_path('assets/admin/css/overview.css')) }}">
    @endpush
    <section class="club-overview" aria-label="Ringkasan sekolah">
        <img class="overview-pitch" src="{{ asset('assets/site/pitch.svg') }}" alt="" width="480" height="320">
        <div class="club-caption">Timore Soccer School</div>
        <div class="club-totals">
            <a href="{{ route('admin.index',['section'=>'students','status'=>'active']) }}"><span><x-admin.icon name="users"/>Siswa aktif</span><strong>{{ $students }}</strong></a>
            <a href="{{ route('admin.dues') }}"><span><x-admin.icon name="wallet"/>Pemasukan bulan ini</span><strong>Rp {{ number_format($income,0,',','.') }}</strong></a>
        </div>
    </section>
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
                <button class="btn primary" type="submit">Buka SPP</button>
            </form>
        </section>
    @endif
    <div class="overview-grid">
    <section class="panel simple-list training-today">
        <div class="panel-head"><div><h2>Latihan hari ini</h2><small>{{ $day->timezoneName }}</small></div><a class="btn mini" href="{{ route('admin.index','schedules') }}">Jadwal</a></div>
        @include('admin.sessions')
    </section>
    <section class="panel simple-list">
        <h2>Perlu ditindaklanjuti</h2>
        @if($pending)
            <a class="simple-row task-link" href="{{ route('admin.index',['section'=>'registrations','status'=>'attention']) }}"><span>{{ $pending }} pendaftaran dalam proses</span><strong>Proses</strong></a>
        @endif
        @foreach($reviews as $review)
            <a class="simple-row task-link" href="{{ route('admin.dues',['status'=>'review','month'=>$review->billing_month->format('Y-m')]) }}"><span>{{ $review->total }} bukti SPP {{ $review->billing_month->locale('id')->translatedFormat('F Y') }}</span><strong>Periksa</strong></a>
        @endforeach
        @if(!$pending && $reviews->isEmpty())<p>Semua pendaftaran dan bukti pembayaran sudah ditangani.</p>@endif
    </section>
    @php
        $total = $attendance->sum();
        $percent = $total ? round(100 * $attendance->get('present', 0) / $total) : 0;
    @endphp
    <section class="panel simple-list">
        <h2>Kehadiran siswa</h2>
        <small>30 hari terakhir</small>
        @if($total)
            <div class="attendance-breakdown">
                <div class="attendance-ring" style="--rate:{{ $percent }}%"><strong>{{ $percent }}%</strong><small>Hadir</small></div>
                <dl>
                    @foreach(['present'=>'Hadir','excused'=>'Izin','sick'=>'Sakit','absent'=>'Alpa'] as $key=>$label)
                        <div><dt>{{ $label }}</dt><dd>{{ $attendance->get($key, 0) }}</dd></div>
                    @endforeach
                </dl>
            </div>
        @else
            <p>Belum ada presensi dalam 30 hari terakhir.</p>
        @endif
    </section>
    <section class="panel simple-list">
        <div class="panel-head"><h2>Turnamen terdekat</h2><a class="btn mini" href="{{ route('admin.index','tournaments') }}">Semua</a></div>
        @if($nextTournament)
            <a class="event-preview" href="{{ route('admin.tournaments.show',$nextTournament) }}">
                <time datetime="{{ $nextTournament->date->toDateString() }}"><strong>{{ $nextTournament->date->format('d') }}</strong>{{ $nextTournament->date->locale('id')->translatedFormat('M Y') }}</time>
                <span><strong>{{ $nextTournament->title }}</strong><small>{{ implode(' / ', $nextTournament->tournamentCategories()) }}</small></span>
                <x-admin.icon name="chevron"/>
            </a>
        @else
            <p>Belum ada turnamen mendatang.</p>
        @endif
    </section>
    </div>
@endsection
