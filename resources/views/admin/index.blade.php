@extends('admin.layouts.admin')
@php
    $statuses = [
        'draft' => 'Draf', 'published' => 'Terbit', 'active' => 'Aktif', 'inactive' => 'Nonaktif',
        'new' => 'Pendaftaran baru', 'pending' => 'Menunggu', 'waiting_payment' => 'Menunggu pembayaran', 'payment_review' => 'Perlu verifikasi',
        'scheduled' => 'Terjadwal', 'postponed' => 'Ditunda', 'cancelled' => 'Dibatalkan',
        'completed' => 'Selesai', 'income' => 'Pemasukan', 'expense' => 'Pengeluaran',
        'paid' => 'Lunas', 'unpaid' => 'Belum lunas',
        'present' => 'Hadir', 'excused' => 'Izin', 'absent' => 'Tidak hadir', 'rejected' => 'Ditolak',
        'expired' => 'Kedaluwarsa', 'posted' => 'Tercatat', 'archived' => 'Arsip',
        'regular' => 'Sesuai jadwal', 'holiday' => 'Libur',
    ];
    $filterStatuses = array_intersect_key($statuses, array_flip($allowedStatuses));
    $filterStatuses += array_intersect_key($statuses, array_flip(array_keys($statusTabs)));
    if ($section === 'registrations') $filterStatuses['attention'] = 'Dalam proses';
    if ($section === 'cashbook') $filterStatuses['posted'] = $statuses['posted'];
    if ($section === 'tournaments') $filterStatuses['upcoming'] = 'Akan datang';
    $addLabel = match ($section) {
        'registrations' => 'Tambah pendaftaran', 'students' => 'Tambah siswa', 'coaches' => 'Tambah pelatih',
        'students' => 'Tambah Siswa', 'schedules' => 'Tambah jadwal', 'tournaments' => 'Buat turnamen',
        'team-registrations' => 'Tambah tim', 'cashbook' => 'Tambah transaksi', 'dues' => 'Tambah iuran',
        'certificates' => 'Tambah sertifikat', 'achievements' => 'Tambah prestasi',
        default => 'Tambah bagian',
    };
    [$emptyTitle, $emptyDescription] = match ($section) {
        'registrations' => ['Belum ada pendaftaran', 'Pendaftaran yang masuk melalui website akan tampil di sini.'],
        'students' => ['Belum ada siswa', 'Siswa yang diverifikasi akan muncul secara otomatis.'],
        'schedules' => ['Jadwal latihan belum tersedia', 'Tambahkan jadwal rutin agar dapat ditampilkan di website.'],
        'tournaments' => ['Belum ada turnamen', 'Buat turnamen untuk ditampilkan di website.'],
        'team-registrations' => ['Belum ada tim mendaftar', 'Tim dari SSB lain akan muncul setelah mengirim formulir.'],
        'certificates' => ['Belum ada sertifikat diterbitkan', 'Sertifikat terbit akan tersedia bagi siswa/wali terkait.'],
        'cashbook' => ['Belum ada transaksi', 'Catat penerimaan atau pengeluaran yang sudah terjadi.'],
        default => ['Belum ada data', 'Tambahkan data untuk mengisi daftar ini.'],
    };
    $hasFilters = request()->anyFilled(['q', 'status', 'period', 'account']);
    $filtering = $hasFilters || $studentClass !== null;
    $classLabels = ['' => 'Semua kelas', ...$studentClasses];
    $isStudents = $section === 'students';
    $cardsOnly = $section === 'achievements';
    $searchLabel = match ($section) {
        'students' => 'Cari nama siswa atau username',
        'coaches' => 'Cari pelatih atau pengurus',
        'registrations' => 'Cari nama pendaftar',
        'achievements' => 'Cari prestasi atau kompetisi',
        'tournaments' => 'Cari turnamen',
        'team-registrations' => 'Cari nama tim atau SSB',
        default => 'Cari nama atau keterangan',
    };
    $reset = route('admin.index', ['section' => $section, 'class' => $studentClass, ...($finance ? ['month' => $finance['month']] : [])]);
@endphp
@if($isStudents)
    @push('page-styles')
        <link rel="stylesheet" href="{{ asset('assets/admin/css/bootstrap-grid-5.3.9.min.css') }}">
    @endpush
@endif
@section('title', $section === 'cashbook' ? 'Keuangan Sekolah' : $meta[0])
@section('header-action')
    @if($section === 'students')
        <a class="btn" href="{{ route('admin.students.classes') }}">Kelola kelas</a>
        <button class="btn primary" type="button" data-open-dialog="create-record">Tambah Siswa</button>
    @elseif($section === 'team-registrations')
        <a class="btn primary" href="{{ route('admin.index', 'tournaments') }}">Pilih turnamen</a>
    @else
        @if($section === 'registrations')<a class="btn" href="{{ route('admin.registrations.payment-settings') }}">Metode pembayaran</a>@endif
        <button class="btn primary" type="button" data-open-dialog="create-record"><span aria-hidden="true">+</span> {{ $addLabel }}</button>
    @endif
@endsection
@section('content')
    @if ($finance) @include('admin.finance-summary') @endif
    @if ($studentStats) @include('admin.student-summary') @endif
    <section class="panel" aria-labelledby="page-title">
        @if($contentFields)
            <nav class="tabs" aria-label="Tampilan daftar">
                <a href="{{ route('admin.index', ['section' => $section, ...request()->only(['q', 'status'])]) }}" @if(request('view') !== 'table') aria-current="page" @endif>Kartu</a>
                <a href="{{ route('admin.index', ['section' => $section, ...request()->only(['q', 'status']), 'view' => 'table']) }}" @if(request('view') === 'table') aria-current="page" @endif>Tabel</a>
            </nav>
        @endif

        @if ($isStudents)
            <nav class="student-class-nav" aria-label="Kelas usia">
                @foreach ($classLabels as $class => $label)
                    <a href="{{ route('admin.index', ['section' => $section, ...request()->only(['q', 'status', 'account']), ...($class === '' ? [] : ['class' => $class])]) }}" @if(($studentClass ?? '') === $class) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        @endif
        @if ($statusTabs)
            <nav class="tabs status-tabs" aria-label="Filter status">
                @foreach ($statusTabs as $state => $count)
                    <a href="{{ route('admin.index', ['section' => $section, ...request()->only(['q', 'period', 'account']), 'class' => $studentClass, ...($state === '' ? [] : ['status' => $state])]) }}" @if(request('status', '') === $state) aria-current="page" @endif>{{ $state === '' ? 'Semua' : $filterStatuses[$state] }} <span>{{ $count }}</span></a>
                @endforeach
            </nav>
        @endif

        <form method="GET" action="{{ route('admin.index', $section) }}" class="{{ $isStudents ? 'row g-2 align-items-end student-filters' : 'filters' }}" @if($isStudents) aria-label="Filter daftar siswa" @endif>
            @if ($studentClass)<input type="hidden" name="class" value="{{ $studentClass }}">@endif
            @if (in_array(request('period'), ['current', 'previous'], true))<input type="hidden" name="period" value="{{ request('period') }}">@endif
            @if ($finance)<input type="hidden" name="month" value="{{ $finance['month'] }}">@endif
            @if ($contentFields && request('view') === 'table')<input type="hidden" name="view" value="table">@endif
            <div class="field {{ $isStudents ? 'col-12 col-xl' : '' }}">
                <label for="record-query" class="sr-only">{{ $searchLabel }}</label>
                <input id="record-query" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="{{ $searchLabel }}">
            </div>
            <div class="field {{ $isStudents ? 'col-6 col-xl-auto' : '' }}">
                <label for="record-status" class="sr-only">{{ match ($section) { 'students' => 'Status siswa', 'schedules' => 'Status hari ini', default => 'Status' } }}</label>
                <select id="record-status" name="status">
                <option value="">{{ $scheduleDate ? 'Semua status hari ini' : 'Semua status' }}</option>
                @foreach ($filterStatuses as $state => $name)
                    <option value="{{ $state }}" @selected(request('status') === $state)>{{ $name }}</option>
                @endforeach
            </select></div>
            @if($isStudents)
                <div class="field col-6 col-xl-auto"><label for="record-account" class="sr-only">Akses akun</label><select id="record-account" name="account">
                    <option value="">Semua akun</option>
                    <option value="issued" @selected(request('account') === 'issued')>Akun tersedia</option>
                    <option value="awaiting" @selected(request('account') === 'awaiting')>Belum punya akun</option>
                </select></div>
            @endif
            @if($isStudents)
                <div class="col-12 col-xl-auto student-filter-actions">
                    <button class="btn" type="submit">Terapkan filter</button>
                    @if($hasFilters)<a class="btn ghost" href="{{ $reset }}">Reset filter</a>@endif
                </div>
            @else
                <button class="btn" type="submit">Cari</button>
                @if($filtering)<a class="btn ghost" href="{{ $reset }}">Reset filter</a>@endif
            @endif
        </form>

        @if ($records->isEmpty())
            <div class="empty">
                <x-admin.icon name="file" class="empty-icon" />
                <h3>{{ $filtering ? 'Tidak ada hasil' : $emptyTitle }}</h3>
                <p>{{ $filtering ? 'Coba kata kunci atau status lain.' : $emptyDescription }}</p>
                @if (!$filtering && $section === 'students')
                    <a class="btn" href="{{ route('admin.index', 'registrations') }}">Lihat Pendaftaran</a>
                @endif
            </div>
        @elseif($cardsOnly || ($contentFields && request('view') !== 'table'))
            <div class="content-card-grid">
                @foreach($records as $record) @include('admin.content-card') @endforeach
            </div>
            @include('admin.pagination', ['items' => $records])
        @else
            <div class="table-wrap">
                <table @class(['records-table', 'registration-table' => $section === 'registrations']) aria-labelledby="page-title">
                    <thead><tr>@unless($section === 'registrations')<th scope="col">ID</th>@endunless<th scope="col">{{ $meta[2] }}</th><th scope="col">Status</th>
                        @unless($scheduleDate)
                            <th scope="col">{{ match ($section) { 'registrations' => 'Batas bayar (WIT)', 'students' => 'Tanggal bergabung', default => 'Tanggal' } }}</th>
                            @if($section === 'students')<th scope="col">Username</th>@else<th scope="col" class="money">Nominal</th>@endif
                        @endunless
                        <th scope="col">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach ($records as $record)
                            @php($waitingForAccess = $section === 'registrations' && $record->status === 'waiting_payment' && data_get($record->payload, 'verified_at'))
                            <tr>
                                @unless($section === 'registrations')<td class="record-id" data-label="ID">#{{ $record->id }}</td>@endunless
                                <td class="record-name"><div class="record-identity">
                                    @if($covers && data_get($record->payload, 'cover'))<img class="record-thumbnail" src="{{ route('admin.cover', [$section, $record]) }}" alt="" width="48" height="40" loading="lazy">@endif
                                    <div><strong>{{ $record->title }}</strong>@if($groupLabel = data_get($record->payload, 'group') ?: ($isStudents ? null : $record->subtitle))<small class="subtitle">{{ $isStudents ? ($studentClasses[$groupLabel] ?? $groupLabel) : $groupLabel }}</small>@endif</div>
                                </div></td>
                                @if($scheduleDate)
                                    @php($nextHoliday = $record->scheduleHolidays->first())
                                    @php($onHoliday = $nextHoliday?->session_date->toDateString() === $scheduleDate)
                                    <td data-label="Status">
                                        <div>
                                            <x-admin.status-badge :status="$record->status === 'active' ? ($onHoliday ? 'holiday' : 'regular') : $record->status" />
                                            @if($nextHoliday)
                                                <small class="subtitle">{{ $onHoliday ? $nextHoliday->reason : 'Libur '. $nextHoliday->session_date->locale('id')->translatedFormat('d M Y') }}</small>
                                            @endif
                                        </div>
                                    </td>
                                @else
                                <td data-label="Status"><x-admin.status-badge :status="$record->status" /></td>
                                @if($section === 'registrations')
                                    <td data-label="Batas bayar">{{ $waitingForAccess ? 'Pembayaran terverifikasi' : $record->created_at->copy()->addDay()->timezone('Asia/Jayapura')->locale('id')->translatedFormat('d M Y, H.i') }}</td>
                                @else
                                    <td data-label="Tanggal">{{ $record->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</td>
                                @endif
                                @if($section === 'students')
                                    <td data-label="Username">{{ $record->account?->username ?? 'Belum punya akun' }}</td>
                                @else
                                    <td class="money" data-label="Nominal">{{ $record->amount !== null ? 'Rp '.\Illuminate\Support\Number::format((float)$record->amount, maxPrecision: 2, locale: 'id') : '—' }}</td>
                                @endif
                                @endif
                                <td class="record-actions">
                                    <div class="actions">
                                        @if($scheduleDate)
                                            <button class="btn mini" type="button" data-open-dialog="schedule-status-{{ $record->id }}">Atur status</button>
                                        @endif
                                        @if($section === 'registrations' && $record->status === 'new')
                                            <a href="{{ route('admin.registrations.payment-instructions', $record) }}" class="btn mini">Siapkan WhatsApp</a>
                                        @endif
                                        @if($waitingForAccess)
                                            <a class="btn mini" href="{{ route('admin.registrations.access', $record) }}">Kirim akses portal</a>
                                        @elseif($section === 'registrations' && $record->status === 'waiting_payment')
                                            @if(\App\Models\AdminStudentClass::activeCode(data_get($record->payload, 'group'), $studentClasses))
                                                <button class="btn mini primary" type="button" data-open-dialog="verify-{{ $record->id }}">Konfirmasi bayar</button>
                                            @else
                                                <button class="btn mini primary" type="button" data-open-dialog="edit-{{ $record->id }}">Pilih kelas</button>
                                            @endif
                                        @endif
                                        @if($section === 'tournaments')
                                            <a class="btn mini primary" href="{{ route('admin.tournaments.show', $record) }}">Kelola tim</a>
                                        @endif
                                        @if($section === 'cashbook' && $record->isLinkedPayment())
                                            <span class="meta-count">Pencatatan otomatis</span>
                                        @elseif($section === 'team-registrations' && !$record->tournament)
                                            <span class="meta-count">Catatan lama tanpa turnamen</span>
                                        @elseif($section === 'certificates' && $record->tournament_id)
                                            <a class="btn mini" href="{{ route('admin.tournaments.certificates.download', [$record->tournament_id, $record]) }}">Unduh PDF</a>
                                        @else
                                        <x-admin.action-menu :label="'Aksi untuk '.$record->title">
                                        @if($section === 'registrations' && $record->status === 'active' && data_get($record->payload, 'verified_at') && !data_get($record->payload, 'access_sent_at'))
                                            <a class="btn mini" href="{{ route('admin.registrations.access', $record) }}">Siapkan ulang akses portal</a>
                                        @endif
                                        @if($section === 'registrations' && data_get($record->payload, 'payment_receipt'))
                                            <a class="btn mini" href="{{ route('admin.registrations.receipt', $record) }}">Unduh bukti bayar</a>
                                        @endif
                                        @if($section === 'students')
                                            <button class="btn mini" type="button" data-open-dialog="student-{{ $record->id }}">Profil</button>
                                            @if($studentClasses && \App\Models\AdminStudentClass::activeCode(data_get($record->payload, 'group'), $studentClasses))
                                                <button class="btn mini" type="button" data-open-dialog="move-class-{{ $record->id }}">Pindah kelas</button>
                                            @endif
                                            @if(($record->account || data_get($record->payload, 'registration_id')) && $record->status === 'active')
                                                <form method="POST" action="{{ route('admin.students.account.reset', $record) }}"
                                                    data-confirm-title="{{ $record->account ? 'Buat ulang kata sandi?' : 'Terbitkan akses siswa?' }}"
                                                    data-confirm-text="{{ $record->account ? 'Kata sandi lama akan langsung berhenti berlaku.' : 'Akun dibuat untuk siswa yang pendaftarannya sudah terverifikasi.' }}"
                                                    data-confirm-action="{{ $record->account ? 'Buat ulang' : 'Terbitkan' }}">
                                                    @csrf<button class="btn mini" type="submit">{{ $record->account ? 'Reset sandi' : 'Terbitkan akses' }}</button>
                                                </form>
                                            @endif
                                        @endif
                                        @if ($section === 'certificates')
                                            <button class="btn mini" type="button" data-open-dialog="certificate-{{ $record->id }}">Pratinjau</button>
                                        @endif
                                        @if($contentFields)
                                            <button type="button" class="btn mini" data-open-dialog="poster-{{ $record->id }}">Pratinjau</button>
                                        @endif
                                        @if($section === 'team-registrations')
                                            <a class="btn mini" href="{{ route('admin.tournaments.show', $record->tournament) }}">Buka turnamen</a>
                                        @else
                                            <button class="btn mini" type="button" data-open-dialog="edit-{{ $record->id }}">Edit</button>
                                        @endif
                                        @unless (in_array($section, ['registrations', 'cashbook', 'team-registrations'], true) || ($section === 'students' && $record->account))
                                            <form method="POST" action="{{ route('admin.destroy', [$section, $record->id]) }}" data-confirm-title="Hapus catatan ini?" data-confirm-text="Catatan akan dihapus dari daftar." data-confirm-action="Hapus" data-confirm-danger>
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
            @if ($records->hasPages())
                <nav class="pagination" aria-label="Halaman daftar">
                    @if ($records->previousPageUrl())<a class="btn" href="{{ $records->previousPageUrl() }}">Sebelumnya</a>@endif
                    <span>Halaman {{ $records->currentPage() }} dari {{ $records->lastPage() }}</span>
                    @if ($records->nextPageUrl())<a class="btn" href="{{ $records->nextPageUrl() }}">Berikutnya</a>@endif
                </nav>
            @endif
        @endif
    </section>

    @unless($section === 'team-registrations')
    <dialog class="modal" id="create-record" aria-labelledby="create-heading" @if($errors->any() && old('_form') === 'create') data-restore-form @endif>
        <div class="modal-content">
            <h2 id="create-heading">{{ $addLabel }}</h2>
            @if($isStudents)<p>Tambahkan siswa yang sudah mengikuti latihan. Akun portal langsung dibuat setelah disimpan.</p>@endif
            <form method="POST" action="{{ $isStudents ? route('admin.students.direct.store') : route('admin.store', $section) }}" class="data-form" aria-labelledby="create-heading" @if($covers) enctype="multipart/form-data" @endif>
                @csrf @include('admin.record-fields', ['record' => null])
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
        @continue($section === 'certificates' && $record->tournament_id)
        @if($cardsOnly || $contentFields) @include('admin.content-preview') @endif
        @if($section === 'registrations' && $record->status === 'waiting_payment' && !data_get($record->payload, 'verified_at'))
            @include('admin.verify-registration')
        @endif
        @if($scheduleDate) @include('admin.schedule-status') @endif
        @if($section === 'students')
            @include('admin.student-profile')
            @if($studentClasses) @include('admin.move-student-class') @endif
        @endif
        @continue($section === 'cashbook' && $record->isLinkedPayment())
        @if ($section === 'certificates')
            <dialog class="modal certificate-modal" id="certificate-{{ $record->id }}" aria-labelledby="certificate-heading-{{ $record->id }}">
                <div class="modal-content">
                    <h2 id="certificate-heading-{{ $record->id }}">Pratinjau Sertifikat</h2>
                    <div class="certificate-paper">
                        <x-admin.icon name="award" />
                        <small>Timore Soccer School</small>
                        <h3>Certificate of Completion</h3>
                        <strong>{{ $record->title }}</strong>
                        @if ($record->subtitle)<span>{{ $record->subtitle }}</span>@endif
                        <footer><span>{{ $record->date?->locale('id')->translatedFormat('d M Y') ?? 'Tanggal belum ditetapkan' }}</span><span>Contoh tata letak</span></footer>
                    </div>
                    <p class="certificate-hint">Pratinjau ini hanya untuk melihat tata letak sertifikat.</p>
                    <div class="form-actions"><button type="button" class="btn" data-close-dialog>Tutup</button></div>
                </div>
            </dialog>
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
