@extends('admin.layouts.admin')
@section('title', 'Presensi Latihan')
@section('header-return')
<a class="btn page-return-button" href="{{ route('admin.index',['section'=>'schedules','date'=>$date]) }}" aria-label="Kembali ke latihan"><x-admin.icon name="chevron"/></a>
@endsection
@section('content')
    <section class="panel" aria-labelledby="page-title">
        <form method="GET" data-auto-filter action="{{ route('admin.attendances.index') }}" class="filters attendance-filters" aria-label="Pilih kelas dan tanggal">
            <div class="field">
                <label for="attendance-class">Kelas</label>
                <select id="attendance-class" name="class" required>
                    <option value="">Pilih kelas</option>
                    @foreach($classes as $code => $class)
                        <option value="{{ $code }}" @selected($selected?->code() === $code)>{{ $class->label() }}{{ $class->archived_at ? ' (arsip)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="attendance-date">Tanggal latihan (WIT)</label>
                <select id="attendance-date" name="date" required>
                    @foreach($weeklyDates as $iso => $label)
                        <option value="{{ $iso }}" @selected($iso === $date)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if($activeSessions->count() > 1)
            <div class="field">
                <label for="attendance-schedule">Sesi latihan</label>
                <select id="attendance-schedule" name="schedule" required>
                    @foreach($activeSessions as $sessionOption)
                        @php $optTime = $sessionOption->scheduleSlot()['time']; @endphp
                        <option value="{{ $sessionOption->id }}" @selected($selectedSchedule?->id === $sessionOption->id)>{{ $sessionOption->title }}{{ $optTime ? ' ('.$optTime.')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <noscript><button class="btn" type="submit">Lihat siswa</button></noscript>
        </form>

        @if($selected && !$hasTraining)
            <div class="empty compact">
                <h2>Tidak ada sesi latihan aktif</h2>
                <p>{{ $selected->label() }} tidak punya sesi latihan aktif pada {{ $day }}. Pilih tanggal latihan lain atau cek jadwal kelas.</p>
                <a class="btn" href="{{ route('admin.index', 'schedules') }}">Lihat Jadwal Rutin</a>
            </div>
        @elseif($students->isNotEmpty())
            @php
                $readOnly = $submitted && !$editing;
                $sessionParams = ['class' => $selected->code(), 'date' => $date, ...($selectedSchedule ? ['schedule' => $selectedSchedule->id] : [])];
                $selectedSlotTime = $selectedSchedule?->scheduleSlot()['time'];
                $retry = old('date') === $date && old('class') === $selected->code() && (string) old('schedule', $selectedSchedule?->id) === (string) $selectedSchedule?->id && !$readOnly;
            @endphp
            <div data-attendance-search>
                <div class="panel-head">
                    <h2 id="attendance-roster">{{ $selected->label() }}{{ $selectedSchedule ? ' · '.$selectedSchedule->title.($selectedSlotTime ? ' ('.$selectedSlotTime.')' : '') : '' }} · {{ $day }}</h2>
                    <span class="meta-count">{{ $saved->count() }} dari {{ $students->count() }} tercatat</span>
                </div>
                <form class="filters" data-attendance-search-form hidden role="search">
                    <div class="field">
                        <label for="attendance-search" class="sr-only">Cari nama siswa</label>
                        <input type="search" id="attendance-search" placeholder="Cari nama siswa">
                    </div>
                </form>
                <p class="sr-only" role="status" data-attendance-results></p>
                <form method="POST" action="{{ route('admin.attendances.store') }}" class="data-form" data-attendance-entry>
                    @csrf
                    <input type="hidden" name="class" value="{{ $selected->code() }}">
                    <input type="hidden" name="date" value="{{ $date }}">
                    @if($selectedSchedule)<input type="hidden" name="schedule" value="{{ $selectedSchedule->id }}">@endif
                    <div class="wide table-wrap">
                        <table class="records-table" aria-labelledby="attendance-roster">
                            <thead><tr><th scope="col">Nama siswa</th><th scope="col">Status kehadiran</th></tr></thead>
                            <tbody>
                                @foreach($students as $student)
                                    @php
                                        $entry = $saved->get($student->id);
                                        $status = ($retry ? old('statuses.'.$student->id) : null) ?? $entry?->status ?? ($readOnly ? null : 'absent');
                                    @endphp
                                    <tr data-attendance-row>
                                        <td class="record-name">
                                            <strong data-attendance-name>{{ $student->title }}</strong>
                                            @if($student->account)<small class="subtitle">{{ '@'.$student->account->username }}</small>@endif
                                            @if($entry && !$entry->daily_attendance_student_id)<small class="subtitle">{{ $entry->title }}</small>@endif
                                        </td>
                                        <td data-label="Status kehadiran">
                                            @if($readOnly && !$entry)<small>Belum tercatat</small>@endif
                                            <fieldset class="attendance-status-options" @disabled($readOnly)>
                                                <legend class="sr-only">Status {{ $student->title }}</legend>
                                                @foreach($statuses as $value => $label)
                                                    <label class="attendance-status-option">
                                                        <input type="radio" name="statuses[{{ $student->id }}]" value="{{ $value }}" @checked($status === $value)>
                                                        <span>{{ $label }}</span>
                                                    </label>
                                                @endforeach
                                            </fieldset>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <p data-attendance-empty hidden>Tidak ada nama siswa yang cocok.</p>
                    </div>
                    <div class="wide form-actions">
                        @if($readOnly)
                            <a class="btn primary" href="{{ route('admin.attendances.index', [...$sessionParams, 'edit' => 1]) }}">Edit presensi</a>
                        @else
                            @if($editing)
                                <a class="btn" href="{{ route('admin.attendances.index', $sessionParams) }}">Batal</a>
                            @endif
                            <button class="btn primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan presensi' }}</button>
                        @endif
                    </div>
                </form>
            </div>
        @else
            <div class="empty compact"><h2>{{ $selected ? 'Tidak ada siswa untuk kelas ini' : 'Pilih kelas untuk melihat daftar siswa' }}</h2></div>
        @endif
    </section>
    @if($legacy->isNotEmpty())
        <details class="panel legacy-dues">
            <summary>Catatan presensi lama · {{ $day }}</summary>
            @foreach($legacy as $record)
                <div class="activity">
                    <div class="activity-copy"><strong>{{ $record->student?->title ?? 'Siswa belum dikaitkan' }}</strong><small>{{ $record->title }}</small></div>
                    <x-admin.status-badge :status="$record->status" />
                </div>
            @endforeach
        </details>
    @endif
@endsection
