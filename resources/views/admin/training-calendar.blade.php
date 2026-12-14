@php
    $week = $day->copy()->startOfWeek(1);
    $todayLocal = today($day->timezone);
    $dateLink = fn ($date) => route('admin.index', ['section'=>'schedules', ...request()->only(['q','status']), 'date'=>$date->toDateString()]);
@endphp
<section class="training-agenda" aria-labelledby="training-heading">
    <div class="training-banner">
        <svg viewBox="0 0 360 230" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="5" y="5" width="350" height="220" rx="2"/>
            <path d="M180 5v220 M5 57h56v116H5 M5 89h22v52H5 M355 57h-56v116h56 M355 89h-22v52h22"/>
            <circle cx="180" cy="115" r="35"/><circle cx="180" cy="115" r="3"/>
            <path d="M61 92q22 23 0 46 M299 92q-22 23 0 46"/>
        </svg>
        <header>
            <div>
                <h2 id="training-heading">{{ $day->locale('id')->translatedFormat('l, d F Y') }}</h2>
                <small>{{ $sessions->count() }} sesi &middot; {{ $day->timezoneName }}</small>
            </div>
            <form data-auto-filter action="{{ route('admin.index','schedules') }}" class="training-picker">
                @unless($todayLocal->isSameDay($day))
                    <span data-live-filter-links><a href="{{ $dateLink($todayLocal) }}">Hari ini</a></span>
                @endunless
                <input type="date" aria-label="Tanggal latihan" name="date" value="{{ $day->toDateString() }}" required>
            </form>
        </header>
        <nav class="training-week" data-live-filter-links aria-label="Pilih hari latihan">
            <a href="{{ $dateLink($day->copy()->subWeek()) }}" aria-label="Minggu sebelumnya"><x-admin.icon name="arrow-left"/></a>
            @foreach(range(0,6) as $offset)
                @php($date = $week->copy()->addDays($offset)->locale('id'))
                <a href="{{ $dateLink($date) }}" aria-label="{{ $date->translatedFormat('l, d F Y') }}"
                    @if($date->isSameDay($day)) aria-current="date" @endif @class(['is-today'=>$date->isSameDay($todayLocal)])>
                    <span>{{ $date->translatedFormat('D') }}</span>
                    <strong>{{ $date->format('j') }}</strong>
                </a>
            @endforeach
            <a href="{{ $dateLink($day->copy()->addWeek()) }}" aria-label="Minggu berikutnya"><x-admin.icon name="arrow-left"/></a>
        </nav>
    </div>
    <div class="training-sessions">
        @include('admin.sessions')
    </div>
</section>
