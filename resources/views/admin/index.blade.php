@extends('admin.layouts.admin')
@php
    $statuses = [
        'published' => 'Terbit', 'active' => 'Aktif', 'inactive' => 'Nonaktif',
        'new' => 'Pendaftaran baru', 'pending' => 'Menunggu', 'waiting_payment' => 'Menunggu pembayaran', 'payment_review' => 'Perlu validasi',
        'scheduled' => 'Terjadwal', 'postponed' => 'Ditunda', 'cancelled' => 'Dibatalkan',
        'completed' => 'Selesai', 'income' => 'Pemasukan', 'expense' => 'Pengeluaran',
        'paid' => 'Lunas', 'unpaid' => 'Belum lunas',
        'present' => 'Hadir', 'excused' => 'Izin', 'absent' => 'Tidak hadir', 'rejected' => 'Ditolak',
        'expired' => 'Kedaluwarsa', 'posted' => 'Tercatat', 'archived' => 'Arsip',
        'regular' => 'Sesuai jadwal', 'holiday' => 'Libur',
    ];
    $filterStatuses = array_intersect_key($statuses, array_flip($allowedStatuses));
    if ($statusTabs) $filterStatuses = array_intersect_key($statuses, $statusTabs);
    if ($section === 'registrations') $filterStatuses['attention'] = 'Dalam proses';
    $tournamentEventStatuses = $section === 'tournaments' ? \App\Models\AdminRecord::EVENT_STATUS_LABELS : [];
    $selectedStatus = $section === 'tournaments' && request('status') === 'upcoming' ? 'published' : request('status');
    $selectedEventStatus = $eventStatus ?? ($section === 'tournaments' && request('status') === 'upcoming' ? 'upcoming' : null);
    $addLabel = match ($section) {
        'registrations' => 'Tambah pendaftaran', 'students' => 'Tambah siswa', 'coaches' => 'Tambah pelatih',
        'schedules' => 'Tambah jadwal', 'tournaments' => 'Buat turnamen',
        'team-registrations' => 'Tambah tim', 'dues' => 'Tambah SPP',
        'achievements' => 'Tambah prestasi',
        default => 'Tambah bagian',
    };
    [$emptyTitle, $emptyDescription] = match ($section) {
        'registrations' => ['Belum ada pendaftaran', 'Pendaftaran yang masuk melalui website akan tampil di sini.'],
        'students' => ['Belum ada siswa', 'Siswa yang diverifikasi akan muncul secara otomatis.'],
        'schedules' => ['Jadwal latihan belum tersedia', 'Tambahkan jadwal rutin agar dapat ditampilkan di website.'],
        'tournaments' => ['Belum ada turnamen', 'Buat turnamen untuk ditampilkan di website.'],
        'team-registrations' => ['Belum ada tim mendaftar', 'Tim dari SSB lain akan muncul setelah mengirim formulir.'],
        default => ['Belum ada data', 'Tambahkan data untuk mengisi daftar ini.'],
    };
    $hasFilters = ($section === 'registrations' && request('status') === 'new') ? request()->filled('q') : request()->anyFilled(['q', 'status', 'event_status', 'period']);
    $filtering = $hasFilters || $studentClass !== null;
    $classLabels = ['' => 'Semua kelas', ...$studentClasses];
    $isStudents = $section === 'students';
    $searchLabel = match ($section) {
        'students' => 'Cari nama siswa atau username',
        'coaches' => 'Cari pelatih atau pengurus',
        'registrations' => 'Cari nama pendaftar',
        'achievements' => 'Cari prestasi atau kompetisi',
        'tournaments' => 'Cari turnamen',
        'team-registrations' => 'Cari nama tim atau SSB',
        default => 'Cari nama atau keterangan',
    };
@endphp
@if(in_array($section, ['students', 'registrations']))
    @push('page-styles')
        <link rel="stylesheet" href="{{ asset('assets/admin/css/roster.css') }}">
    @endpush
@endif
@section('title', match($section) {'students','registrations'=>'Siswa','schedules'=>'Latihan','tournaments'=>'Turnamen',default=>$meta[0]})
@section('header-action')
    @if($section === 'students')
        <a class="btn" href="{{ route('admin.students.classes') }}">Kelola kelas</a>
        <button class="btn primary" type="button" data-open-dialog="create-record">Tambah Siswa</button>
    @elseif($section === 'team-registrations')
        <a class="btn primary" href="{{ route('admin.index', 'tournaments') }}">Pilih turnamen</a>
    @else

        <button class="btn primary" type="button" data-open-dialog="create-record"><span aria-hidden="true">+</span> {{ $addLabel }}</button>
    @endif
@endsection
@section('content')
    @if(in_array($section,['students','registrations']))
        <nav class="roster-nav" aria-label="Siswa">
            <a href="{{ route('admin.index','students') }}" @if($isStudents) aria-current="page" @endif><x-admin.icon name="users"/><span>Data siswa</span></a>
            <a href="{{ route('admin.index','registrations') }}" @unless($isStudents) aria-current="page" @endunless><x-admin.icon name="file-plus"/><span>Pendaftaran</span> @if($newCount)<span class="roster-count">{{ $newCount }}</span>@endif</a>
        </nav>
    @endif
    @if($scheduleDate)
        @push('page-styles')
            <link rel="stylesheet" href="{{ asset('assets/admin/css/training.css').'?v='.filemtime(public_path('assets/admin/css/training.css')) }}">
        @endpush
        @include('admin.training-calendar')
    @endif
    <section class="panel {{ in_array($section, ['students','registrations']) ? 'roster-panel' : ($scheduleDate ? 'routine-panel' : '') }}" aria-labelledby="page-title">
        @if($scheduleDate)<div class="panel-head"><h2>Jadwal rutin</h2><small>{{ $records->total() }} jadwal</small></div>@endif
        @if ($isStudents)
            <nav class="squad-filter" data-live-filter-links aria-label="Kelas usia">
                @foreach ($classLabels as $class => $label)
                    <a href="{{ route('admin.index', ['section' => $section, ...request()->only(['q', 'status']), ...($class === '' ? [] : ['class' => $class])]) }}" @if(($studentClass ?? '') === $class) aria-current="page" @endif>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        @endif
        @if ($statusTabs)
            <nav class="tabs status-tabs" data-live-filter-links aria-label="Filter status">
                @foreach ($statusTabs as $state => $count)
                    <a href="{{ route('admin.index', ['section' => $section, ...request()->only(['q', 'period', 'month', 'view']), 'class' => $studentClass, ...($state === '' ? [] : ['status' => $state])]) }}" @if(request('status', '') === $state) aria-current="page" @endif>{{ $state === '' ? 'Semua' : $filterStatuses[$state] }} <span>{{ $count }}</span></a>
                @endforeach
            </nav>
        @endif

        <form method="GET" data-auto-filter action="{{ route('admin.index', $section) }}" class="{{ $isStudents ? 'roster-filters' : 'filters' }}" @if($isStudents) aria-label="Filter daftar siswa" @endif>
            @if ($studentClass)<input type="hidden" name="class" value="{{ $studentClass }}">@endif
            @if (in_array(request('period'), ['current', 'previous'], true))<input type="hidden" name="period" value="{{ request('period') }}">@endif
            @if ($contentFields && request('view') === 'table')<input type="hidden" name="view" value="table">@endif
            <div class="field ">
                <label for="record-query" class="sr-only">{{ $searchLabel }}</label>
                <input id="record-query" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="{{ $searchLabel }}">
            </div>
            @unless($statusTabs)
            @if(!$isStudents)
            <div class="field ">
                <label for="record-status" class="sr-only">{{ match ($section) { 'students' => 'Status siswa', 'schedules' => 'Status tanggal ini', 'tournaments' => 'Status publikasi', default => 'Status' } }}</label>
                <select id="record-status" name="status">
                <option value="">{{ $section === 'tournaments' ? 'Semua publikasi' : 'Semua status' }}</option>
                @foreach ($filterStatuses as $state => $name)
                    <option value="{{ $state }}" @selected($selectedStatus === $state)>{{ $name }}</option>
                @endforeach
            </select></div>
            @if($tournamentEventStatuses)
            <div class="field ">
                <label for="record-event-status" class="sr-only">Status kegiatan</label>
                <select id="record-event-status" name="event_status">
                <option value="">Semua kegiatan</option>
                @foreach ($tournamentEventStatuses as $state => $name)
                    <option value="{{ $state }}" @selected($selectedEventStatus === $state)>{{ $name }}</option>
                @endforeach
            </select></div>
            @endif
            @endif
            @endunless
            @if($statusTabs && is_string(request("status")))<input type="hidden" name="status" value="{{ request("status") }}">@endif
            <noscript><button class="btn" type="submit">Cari</button></noscript>
        </form>

        @if ($records->isEmpty())
            <div class="empty">
                <x-admin.icon name="file" class="empty-icon" />
                <h3>{{ $filtering ? 'Tidak ada hasil' : $emptyTitle }}</h3>
                <p>{{ $filtering ? 'Coba kata kunci atau status lain.' : $emptyDescription }}</p>
                @if ($isStudents && $studentClass && filled(request('q')) && is_string(request('q')))
                    <a class="btn" href="{{ route('admin.index', ['section' => 'students', 'q' => request('q')]) }}">Cari di semua kelas</a>
                @elseif (!$filtering && $isStudents)
                    <a class="btn" href="{{ route('admin.index', 'registrations') }}">Lihat Pendaftaran</a>
                @endif
            </div>
        @elseif($isStudents)
            <div class="squad-list">
                @foreach($records as $record)
                    @php
                        $className = data_get($record->payload, 'group');
                    @endphp
                    <button type="button" class="squad-player" data-open-dialog="student-{{ $record->id }}" aria-haspopup="dialog">
                        @include('admin.player-photo', ['player'=>$record])
                        <span class="player-name">
                            <strong>{{ $record->title }}</strong>
                            @if($record->account)<small>{{ '@'.$record->account->username }}</small>@endif
                        </span>
                        <span class="player-tags">
                            @if($record->status !== 'active')<x-admin.status-badge :status="$record->status"/>@endif
                            <span class="player-class">{{ $studentClasses[$className] ?? $className ?? 'Belum ada kelas' }}</span>
                        </span>
                        <span class="squad-player-action">Buka profil</span>
                        <x-admin.icon name="chevron"/>
                    </button>
                @endforeach
            </div>
            @include('admin.pagination',['items'=>$records])
        @else
            <div class="table-wrap">
                <table @class(['records-table', 'registration-table' => $section === 'registrations', 'tournament-table' => $section === 'tournaments']) aria-labelledby="page-title">
                    <thead><tr>@unless(in_array($section,['registrations','coaches','achievements','tournaments','schedules']))<th scope="col">ID</th>@endunless<th scope="col">{{ $meta[2] }}</th><th scope="col">{{ $section === 'tournaments' ? 'Pendaftaran' : 'Status' }}</th>
                        @if($scheduleDate)<th scope="col">Hari &amp; jam (WIT)</th><th scope="col">Lapangan</th>@endif
                        @unless($scheduleDate)
                            @unless($section === 'coaches')<th scope="col">{{ match ($section) { 'registrations' => 'Batas bayar (WIT)', 'students' => 'Tanggal bergabung', default => 'Tanggal' } }}</th>@endunless
                            @if($section === 'students')<th scope="col">Username</th>
                            @elseif($section === 'tournaments')
                                <th scope="col">Tim terdaftar</th><th scope="col" class="money">Biaya per tim</th>
                            @elseif(!in_array($section, ['coaches','achievements'], true))<th scope="col" class="money">Nominal</th>@endif
                        @endunless
                        <th scope="col">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach ($records as $record)
                            @php($waitingForAccess = $section === 'registrations' && $record->status === 'waiting_payment' && data_get($record->payload, 'verified_at'))
                            <tr>
                                @unless(in_array($section,['registrations','coaches','achievements','tournaments','schedules']))<td class="record-id" data-label="ID">#{{ $record->id }}</td>@endunless
                                <td class="record-name"><div class="record-identity">
                                    @if($covers && data_get($record->payload, 'cover'))<img class="record-thumbnail" src="{{ route('admin.cover', [$section, $record]) }}" alt="" width="48" height="40" loading="lazy">@endif
                                    <div>
                                        <strong>{{ $record->title }}</strong>
                                        @if($scheduleDate)
                                            <small class="training-group">{{ str_replace('U-', 'U', $record->scheduleGroup() ?? '') }}</small>
                                        @elseif($section === 'achievements')
                                            <small class="subtitle">{{ $record->subtitle }} {{ str_replace('U-', 'U', $record->achievementGroup() ?? '') }}</small>
                                        @elseif($section === 'tournaments')
                                            <small class="subtitle">{{ implode(' / ', $record->tournamentCategories()) }}</small>
                                            @if($record->subtitle)<small class="subtitle">{{ $record->subtitle }}</small>@endif
                                        @elseif($groupLabel = data_get($record->payload, 'group') ?: ($isStudents ? null : $record->subtitle))
                                            <small class="subtitle">{{ $isStudents ? ($studentClasses[$groupLabel] ?? $groupLabel) : $groupLabel }}</small>
                                        @endif
                                        @if($scheduleDate && $record->scheduleCoach)
                                            <small class="subtitle">{{ $record->scheduleCoach->title }}{{ $record->scheduleCoach->status === 'inactive' ? ' (nonaktif)' : '' }}</small>
                                        @endif
                                    </div>
                                </div></td>
                                @if($scheduleDate)
                                    @php($nextHoliday = $record->scheduleHolidays->first())
                                    @php($onHoliday = $nextHoliday?->session_date->toDateString() === $scheduleDate)
                                    <td data-label="Status">
                                        <div class="schedule-status-stack">
                                            <x-admin.status-badge :status="$record->status === 'active' ? ($onHoliday ? 'holiday' : 'regular') : $record->status" />
                                            @if($nextHoliday)
                                                <small class="subtitle">{{ $onHoliday ? $nextHoliday->reason : 'Libur '. $nextHoliday->session_date->locale('id')->translatedFormat('d M Y') }}</small>
                                            @endif
                                        </div>
                                    </td>
                                    @php($routineSlot = $record->scheduleSlot())
                                    <td data-label="Hari &amp; jam (WIT)">
                                        <div class="schedule-slot-stack">
                                            <strong>{{ $routineSlot['day'] }}</strong>
                                            <small class="subtitle">{{ $routineSlot['time'] }}</small>
                                            @if($record->date && $record->date->toDateString() > today('Asia/Jayapura')->toDateString())
                                                <small class="subtitle">Mulai {{ $record->date->locale('id')->translatedFormat('d M Y') }}</small>
                                            @endif
                                        </div>
                                    </td>
                                    <td data-label="Lapangan">{{ $routineSlot['location'] ?: 'Belum diatur' }}</td>
                                @else
                                <td data-label="{{ $section === 'tournaments' ? 'Pendaftaran' : 'Status' }}">@if($section === 'tournaments')
                                    <div class="tournament-status-stack">
                                        @if($record->status !== 'published')
                                            <x-admin.status-badge :status="$record->status"/>
                                        @elseif($record->canOpenTeamRegistration())
                                            <span class="pill pill-success">Terbuka</span>
                                        @else
                                            <span class="pill pill-neutral">Tertutup</span>
                                        @endif
                                        <small class="subtitle">{{ $record->status === 'published' ? 'Terbit · ' : '' }}{{ $record->eventStatusLabel() }}</small>
                                    </div>
                                @elseif($section === 'registrations' && $record->status === 'waiting_payment' && data_get($record->payload, 'family_registration_waiver') && !$waitingForAccess)<span class="pill pill-info">Perlu konfirmasi</span>@else<x-admin.status-badge :status="$record->status" />@endif</td>
                                @if($section === 'registrations')
                                    <td data-label="Batas bayar">@if(data_get($record->payload, 'family_registration_waiver'))Bebas biaya keluarga @else{{ data_get($record->payload, 'verified_at') ? 'Pembayaran terverifikasi' : $record->registrationDeadline()->timezone('Asia/Jayapura')->locale('id')->translatedFormat('d M Y, H.i') }}@endif</td>
                                @elseif($section !== 'coaches')
                                    <td data-label="Tanggal">{{ $record->date?->locale('id')->translatedFormat('d M Y') ?? 'â€”' }}</td>
                                @endif
                                @if($section === 'students')
                                    <td data-label="Username">{{ $record->account?->username ?? 'Belum punya akun' }}</td>
                                @elseif($section === 'tournaments')
                                    <td data-label="Tim terdaftar">
                                        <div class="tournament-metric">
                                            <strong>{{ $record->team_entries_count }}</strong>
                                            @if($record->waiting_teams)<small class="subtitle">{{ $record->waiting_teams }} dalam proses</small>@endif
                                        </div>
                                    </td>
                                    @php($fee = data_get($record->payload, 'content.entry_fee') ?? $record->amount)
                                    <td data-label="Biaya per tim" class="money">{{ is_numeric($fee) ? 'Rp '.\Illuminate\Support\Number::format((float) $fee, maxPrecision: 2, locale: 'id') : 'Belum diatur' }}</td>
                                @elseif(!in_array($section, ['coaches','achievements'], true))
                                    <td class="money" data-label="Nominal">{{ $record->amount !== null ? 'Rp '.\Illuminate\Support\Number::format((float)$record->amount, maxPrecision: 2, locale: 'id') : 'â€”' }}</td>
                                @endif
                                @endif
                                <td class="record-actions">
                                    <div class="actions">
                                        @if($section === 'registrations' && $record->status === 'new' && !data_get($record->payload, 'payment_receipt') && !data_get($record->payload, 'family_registration_waiver'))
                                            <a href="{{ route('admin.registrations.payment-instructions', $record) }}" class="btn mini">Siapkan WhatsApp</a>
                                        @endif
                                        @if($waitingForAccess)
                                            <a class="btn mini" href="{{ route('admin.registrations.access', $record) }}">Kirim akses portal</a>
                                        @elseif($section === 'registrations' && ($record->status === 'waiting_payment' || ($record->status === 'new' && (data_get($record->payload, 'family_registration_waiver') || data_get($record->payload, 'payment_receipt')))))
                                            @if(\App\Models\AdminStudentClass::activeCode(data_get($record->payload, 'group'), $studentClasses))
                                                <button class="btn mini primary" type="button" data-open-dialog="verify-{{ $record->id }}">{{ data_get($record->payload, 'family_registration_waiver') ? 'Konfirmasi pendaftaran' : 'Konfirmasi bayar' }}</button>
                                            @else
                                                <button class="btn mini primary" type="button" data-open-dialog="edit-{{ $record->id }}">Pilih kelas</button>
                                            @endif
                                        @endif
                                        @if($section === 'tournaments')
                                            <a class="btn mini primary" href="{{ route('admin.tournaments.show', $record) }}">Kelola tim</a>
                                        @endif
                                        @if($section === 'team-registrations' && !$record->tournament)
                                            <span class="meta-count">Catatan lama tanpa turnamen</span>
                                        @else
                                        <x-admin.action-menu :label="'Aksi untuk '.$record->title">
                                        @if($scheduleDate)
                                            <button class="btn mini" type="button" data-open-dialog="schedule-status-{{ $record->id }}">Atur status</button>
                                        @endif
                                        @if($section === 'registrations')
                                            <a class="btn mini" href="{{ route('admin.registrations.details', $record) }}">Detail dan dokumen</a>
                                        @endif
                                        @if($section === 'registrations' && !data_get($record->payload, 'family_registration_waiver') && in_array($record->status, ['new', 'waiting_payment'], true) && !data_get($record->payload, 'verified_at'))
                                            <a class="btn mini" href="{{ route('admin.dues.settings', ['registration' => $record->id]) }}">Atur biaya pendaftaran</a>
                                        @endif
                                        @if($section === 'registrations' && $record->status === 'active' && data_get($record->payload, 'verified_at') && !data_get($record->payload, 'access_sent_at'))
                                            <a class="btn mini" href="{{ route('admin.registrations.access', $record) }}">Siapkan ulang akses portal</a>
                                        @endif
                                        @if($section === 'registrations' && data_get($record->payload, 'payment_receipt'))
                                            <a class="btn mini" href="{{ route('admin.registrations.receipt', $record) }}">Unduh bukti bayar</a>
                                        @endif
                                        @if($section === 'team-registrations')
                                            <a class="btn mini" href="{{ route('admin.tournaments.show', $record->tournament) }}">Buka turnamen</a>
                                        @else
                                            <button class="btn mini" type="button" data-open-dialog="edit-{{ $record->id }}">Edit</button>
                                        @endif
                                        @if($section === 'tournaments')
                                            @php([$stateAction, $stateLabel, $stateConfirm] = $record->status === 'published'
                                                ? ['archive', 'Arsipkan', 'Publikasi dan pendaftaran tim baru akan ditutup. Data tim tetap tersimpan.']
                                                : ['publish', 'Terbitkan', null])
                                            <form method="POST" action="{{ route('admin.tournaments.state', $record) }}"
                                                @if($stateConfirm) data-confirm-title="{{ $stateLabel }} turnamen?" data-confirm-text="{{ $stateConfirm }}" data-confirm-action="{{ $stateLabel }}" @endif>
                                                @csrf <input type="hidden" name="action" value="{{ $stateAction }}">
                                                <button class="btn mini" type="submit">{{ $stateLabel }}</button>
                                            </form>
                                        @endif
                                        @unless (in_array($section, ['registrations', 'team-registrations'], true) || ($section === 'tournaments' && $record->team_entries_count) || ($section === 'students' && $record->account))
                                            <form method="POST" action="{{ route('admin.destroy', [$section, $record->id]) }}" data-confirm-title="Hapus catatan ini?" data-confirm-text="{{ $section === 'tournaments' ? 'Turnamen akan dihapus dari daftar.' : 'Catatan akan dihapus dari daftar.' }}" data-confirm-action="Hapus" data-confirm-danger>
                                                @csrf @method('DELETE')<button class="btn mini danger" type="submit">Hapus</button>
                                            </form>
                                        @endunless
                                        </x-admin.action-menu>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('admin.pagination', ['items'=>$records])
        @endif
    </section>

    @unless($section === 'team-registrations')
    <dialog class="modal {{ ($isStudents || $section === 'registrations') ? 'student-intake' : '' }}" id="create-record" aria-labelledby="create-heading" @if($errors->any() && old('_form') === 'create') data-restore-form @endif>
        <div class="modal-content">
            <h2 id="create-heading">{{ $addLabel }}</h2>
            @if($isStudents)<p>Tambahkan siswa yang sudah mengikuti latihan. Akun portal langsung dibuat setelah disimpan.</p>@endif
            <form method="POST" action="{{ $isStudents ? route('admin.students.direct.store') : route('admin.store', $section) }}" class="data-form" aria-labelledby="create-heading" @if($covers || $isStudents || $section === 'registrations') enctype="multipart/form-data" @endif>
                @csrf
                @if($section === 'registrations')
                    <input type="hidden" name="_form" value="create">
                    <div class="wide enrollment-fields">
                        @if($errors->any() && old('_form') === 'create')
                            <div role="alert" class="alert error"><strong>Periksa isian dan pilih ulang berkas.</strong>
                                <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                            </div>
                        @endif
                        @include('partials.enrollment-fields', ['selectedClass' => null, 'adminRegistration' => true])
                    </div>
                    @include('partials.document-feedback')
                @else
                    @include('admin.record-fields', ['record' => null])
                @endif
                <div class="wide form-actions">
                    <button type="button" class="btn" data-close-dialog>Batal</button>
                    <button class="btn primary" type="submit">{{ $isStudents ? 'Simpan dan buat akun' : 'Simpan data' }}</button>
                </div>
            </form>
        </div>
    </dialog>
    @endunless

    @foreach ($records as $record)
        @continue($section === 'team-registrations')
        @if($contentFields) @include('admin.content-preview') @endif
        @if($section === 'registrations' && ($record->status === 'waiting_payment' || ($record->status === 'new' && (data_get($record->payload, 'family_registration_waiver') || data_get($record->payload, 'payment_receipt')))) && !data_get($record->payload, 'verified_at'))
            @include('admin.verify-registration')
        @endif
        @if($scheduleDate) @include('admin.schedule-status') @endif
        @if($section === 'students')
            @include('admin.student-profile')
        @endif
        <dialog class="modal" id="edit-{{ $record->id }}" aria-labelledby="edit-heading-{{ $record->id }}" @if($errors->any() && old('_form') === 'edit-'.$record->id) data-restore-form @endif>
            <div class="modal-content">
                <h2 id="edit-heading-{{ $record->id }}">Edit {{ $record->title }}</h2>
                <form method="POST" action="{{ route('admin.update', [$section, $record->id]) }}" class="data-form" aria-labelledby="edit-heading-{{ $record->id }}" @if($covers) enctype="multipart/form-data" @endif>
                    @csrf @method('PUT') @include('admin.record-fields')
                    <div class="wide form-actions">
                        <button type="button" class="btn" data-close-dialog>Batal</button>
                        <button class="btn primary" type="submit">Simpan perubahan</button>
                    </div>
                </form>
            </div>
        </dialog>
    @endforeach

    @include('admin.confirm-dialog')
@endsection
