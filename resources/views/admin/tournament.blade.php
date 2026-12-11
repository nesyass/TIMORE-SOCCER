@extends('admin.layouts.admin')

@php
    $state = $tournament->teamRegistrationState();
    $blockers = $tournament->teamRegistrationBlockers();
    $info = data_get($tournament->payload, 'content', []);
    $teamStatuses = ['new' => 'Pendaftaran baru', 'waiting_payment' => 'Menunggu pembayaran', 'active' => 'Aktif', 'expired' => 'Kedaluwarsa'];
    $rupiah = fn ($amount) => 'Rp '.\Illuminate\Support\Number::format((float) $amount, maxPrecision: 2, locale: 'id');
    $date = fn ($day) => $day ? \Illuminate\Support\Carbon::parse($day)->locale('id')->translatedFormat('d M Y') : '—';
@endphp
@section('title', $tournament->title)
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.index', 'tournaments') }}" aria-label="Kembali ke Turnamen TSS" title="Kembali ke Turnamen TSS"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <div class="dashboard-grid tournament-overview">
        <section class="panel">
            <div class="panel-head"><h2>Pengaturan turnamen</h2><x-admin.status-badge :status="$tournament->status" /></div>
            <dl class="student-details">
                <div><dt>Lokasi</dt><dd>{{ $tournament->subtitle ?: '—' }}</dd></div>
                <div><dt>Tanggal turnamen</dt><dd>{{ $date($tournament->date) }}</dd></div>
                <div><dt>Pendaftaran WIT</dt><dd>{{ $date($info['opens_on'] ?? null) }} – {{ $date($info['closes_on'] ?? null) }}</dd></div>
                <div><dt>Biaya per tim</dt><dd>{{ isset($info['entry_fee']) ? $rupiah($info['entry_fee']) : 'Belum diatur' }}</dd></div>
                <div><dt>Kategori</dt><dd>{{ implode(', ', $tournament->tournamentCategories()) ?: 'Belum diatur' }}</dd></div>
                <div><dt>Status kegiatan</dt><dd>{{ $tournament->eventStatusLabel() }}</dd></div>
                <div><dt>Status pendaftaran</dt><dd><span class="pill {{ $state === 'open' ? 'pill-success' : '' }}">{{ $state === 'open' ? 'Terbuka' : 'Tertutup' }}</span></dd></div>
            </dl>
            <div class="actions tournament-actions">
                <button class="btn" type="button" data-open-dialog="edit-tournament">Edit detail</button>
                <button class="btn" type="button" data-open-dialog="spotlight-{{ $tournament->id }}">Pratinjau poster</button>
                @php
                    [$action, $label, $confirm] = $tournament->status === 'published'
                        ? ['draft', 'Jadikan draf', 'Publikasi dan pendaftaran tim baru akan ditutup. Data tim tetap tersimpan.']
                        : ['publish', 'Terbitkan', null];
                @endphp
                <form method="POST" class="data-form" action="{{ route('admin.tournaments.state', $tournament) }}"
                    @if($confirm) data-confirm-title="{{ $label }}?" data-confirm-text="{{ $confirm }}" data-confirm-action="{{ $label }}" @endif>
                    @csrf <input type="hidden" name="action" value="{{ $action }}">
                    <button class="btn" type="submit">{{ $label }}</button>
                </form>
            </div>
            <p class="section-caption">
                Pendaftaran tim terbuka saat turnamen diterbitkan, statusnya <strong>Berlangsung</strong>, dan tanggalnya berada dalam periode pendaftaran yang diatur.
                @if($blockers) Saat ini tertutup karena {{ implode(', ', $blockers) }}. @endif
            </p>
        </section>
        <section class="panel">
            <div class="panel-head"><h2>Ringkasan tim</h2></div>
            <dl class="student-details">
                <div><dt>Total pendaftar</dt><dd>{{ $counts->sum() }}</dd></div>
                <div><dt>Pendaftaran baru</dt><dd>{{ $counts->get('new', 0) }}</dd></div>
                <div><dt>Menunggu pembayaran</dt><dd>{{ $counts->get('waiting_payment', 0) }}</dd></div>
                <div><dt>Pembayaran berhasil</dt><dd>{{ $counts->get('active', 0) }}</dd></div>
                <div><dt>Kedaluwarsa</dt><dd>{{ $counts->get('expired', 0) }}</dd></div>
            </dl>
        </section>
    </div>

    <section class="panel tournament-teams" aria-labelledby="team-list-heading">
        <div class="panel-head">
            <div><h2 id="team-list-heading">Tim pendaftar</h2><p class="section-caption">Daftar tim dari SSB atau klub eksternal.</p></div>
            @if($state === 'open')<button type="button" class="btn primary" data-open-dialog="add-team">Catat tim</button>@endif
        </div>
        <form class="filters" method="GET" data-auto-filter action="{{ route('admin.tournaments.show', $tournament) }}" aria-label="Filter tim pendaftar">
            <div class="field"><label for="team-query" class="sr-only">Cari tim atau SSB</label><input id="team-query" type="search" name="q" placeholder="Cari tim atau SSB" value="{{ $filters['q'] ?? '' }}"></div>
            <div class="field"><label for="team-status" class="sr-only">Status pembayaran</label><select id="team-status" name="status">
                <option value="">Semua status</option>
                @foreach($teamStatuses as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach
            </select></div>
            <noscript><button type="submit" class="btn">Cari</button></noscript>
        </form>
        @if($teams->isEmpty())
            <div class="empty compact"><p>{{ array_filter($filters) ? 'Tidak ada tim yang cocok dengan filter.' : 'Belum ada tim yang tercatat di turnamen ini.' }}</p></div>
        @else
            <div class="table-wrap">
                <table class="records-table" aria-labelledby="team-list-heading">
                    <thead><tr><th scope="col">Tim dan SSB</th><th scope="col">Kategori</th><th scope="col">Kontak PIC</th><th scope="col">Status</th><th scope="col">Batas konfirmasi (WIT)</th><th scope="col" class="money">Biaya</th><th scope="col">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach($teams as $entry)
                            <tr>
                                <td class="record-name"><strong>{{ $entry->title }}</strong><small class="subtitle">{{ $entry->subtitle }}</small></td>
                                <td data-label="Kategori">{{ data_get($entry->payload, 'category') ?: '—' }}</td>
                                <td data-label="Kontak PIC"><span>{{ data_get($entry->payload, 'contact_name') ?: '—' }}<small class="subtitle">{{ data_get($entry->payload, 'whatsapp') }}</small></span></td>
                                <td data-label="Status">
                                    @if($entry->status === 'active')<span class="pill pill-success">Pembayaran berhasil</span>
                                    @else<x-admin.status-badge :status="$entry->status" />@endif
                                </td>
                                <td data-label="Batas konfirmasi">{{ $entry->registrationDeadline()->timezone('Asia/Jayapura')->locale('id')->translatedFormat('d M Y, H.i') }}</td>
                                <td data-label="Biaya" class="money">{{ $entry->amount !== null ? $rupiah($entry->amount) : '—' }}</td>
                                <td class="record-actions"><div class="actions">
                                    @if($entry->status === 'new')
                                        <a class="btn mini primary" href="{{ route('admin.tournaments.teams.payment-instructions', [$tournament, $entry]) }}">Siapkan WhatsApp</a>
                                    @elseif($entry->status === 'waiting_payment')
                                        <button class="btn mini primary" type="button" data-open-dialog="verify-{{ $entry->id }}">Konfirmasi bayar</button>
                                    @endif
                                    @if(data_get($entry->payload, 'payment_receipt'))
                                        <a class="btn mini" href="{{ route('admin.tournaments.teams.receipt', [$tournament, $entry]) }}">Unduh bukti</a>
                                    @endif
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('admin.pagination', ['items' => $teams])
        @endif
    </section>

    @foreach($teams as $entry)
        @if($entry->status === 'waiting_payment')
            @include('admin.verify-registration', ['record' => $entry])
        @endif
    @endforeach
    @include('admin.content-preview', ['record' => $tournament, 'overview' => true])

    @if($state === 'open')
    <dialog class="modal" id="add-team" aria-labelledby="add-team-heading" @if($errors->any() && old('_form') === 'add-team') data-restore-form @endif>
        <div class="modal-content">
            <h2 id="add-team-heading">Catat pendaftaran tim</h2>
            <p>@if(!empty($info['entry_fee']))Jumlah yang ditagihkan adalah {{ $rupiah($info['entry_fee']) }}.@else Biaya per tim belum diatur; nominal diisi saat konfirmasi pembayaran.@endif Tim dicatat sebagai pendaftaran baru. Kirim instruksi pembayaran ke PIC dari daftar tim.</p>
            <form class="data-form" method="POST" action="{{ route('admin.tournaments.teams.store', $tournament) }}" aria-labelledby="add-team-heading">
                @csrf <input type="hidden" name="_form" value="add-team">
                @foreach(['club' => 'Nama SSB / klub', 'team' => 'Nama tim', 'contact_name' => 'Nama penanggung jawab', 'whatsapp' => 'Nomor WhatsApp PIC'] as $field => $label)
                    <div class="field"><label for="team-{{ $field }}">{{ $label }}</label>
                        <input id="team-{{ $field }}" name="{{ $field }}" type="{{ $field === 'whatsapp' ? 'tel' : 'text' }}" value="{{ old('_form') === 'add-team' ? old($field) : '' }}" required maxlength="{{ $field === 'whatsapp' ? 22 : 120 }}">
                        @if(old('_form') === 'add-team') @error($field)<small class="field-error">{{ $message }}</small>@enderror @endif
                    </div>
                @endforeach
                <div class="field wide"><label for="team-category">Kategori tim</label>
                    <select id="team-category" name="category" required>
                        <option value="">Pilih kategori</option>
                        @foreach($tournament->tournamentCategories() as $category)<option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>@endforeach
                    </select>
                    @if(old('_form') === 'add-team') @error('category')<small class="field-error">{{ $message }}</small>@enderror @endif</div>
                <div class="wide form-actions"><button type="button" class="btn" data-close-dialog>Batal</button><button type="submit" class="btn primary">Catat pendaftaran</button></div>
            </form>
        </div>
    </dialog>
    @endif
    <dialog class="modal" id="edit-tournament" aria-labelledby="edit-tournament-heading" @if($errors->any() && old('_form') === 'edit-'.$tournament->id) data-restore-form @endif>
        <div class="modal-content">
            <h2 id="edit-tournament-heading">Edit detail turnamen</h2>
            <form method="POST" action="{{ route('admin.update', ['tournaments', $tournament]) }}" enctype="multipart/form-data" class="data-form" aria-labelledby="edit-tournament-heading">
                @csrf @method('PUT')
                @include('admin.record-fields', ['record' => $tournament, 'section' => 'tournaments', 'meta' => ['Turnamen TSS', 'trophy', 'Nama turnamen', 'draft'], 'covers' => true,
                    'allowedStatuses' => ['draft', 'published', 'archived'], 'statuses' => ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip']])
                <div class="wide form-actions"><button type="button" class="btn" data-close-dialog>Batal</button><button type="submit" class="btn primary">Simpan detail</button></div>
            </form>
        </div>
    </dialog>
    @include('admin.confirm-dialog')
@endsection
