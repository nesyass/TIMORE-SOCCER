@extends('admin.layouts.admin')
@php($studentDetails = $registration->section === 'students')
@section('title', $studentDetails ? 'Data dan Dokumen Siswa' : 'Detail Pendaftaran')
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.index', $studentDetails ? 'students' : 'registrations') }}" aria-label="Kembali ke daftar"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-head"><h2>{{ $registration->title }}</h2><x-admin.status-badge :status="$registration->status" /></div>
            <dl class="student-details">
                @foreach([
                    'Kelas usia' => data_get($registration->payload, 'group'),
                    'Tanggal lahir' => data_get($registration->payload, 'birth_date'),
                    'Nama wali' => data_get($registration->payload, 'guardian_name'),
                    'Nomor WhatsApp' => data_get($registration->payload, 'whatsapp'),
                    'Catatan' => data_get($registration->payload, 'notes'),
                    'Tempat lahir' => $identity['tempat_lahir'] ?? null,
                    'NIK siswa' => $identity['nik'] ?? null,
                    'Nomor KK' => $identity['nomor_kk'] ?? null,
                    'Alamat' => $identity['alamat'] ?? null,
                    'Nama lengkap ayah' => $identity['nama_ayah'] ?? null,
                    'Nama lengkap ibu' => $identity['nama_ibu'] ?? null,
                    'Hubungan wali' => $identity['hubungan_wali'] ?? null,
                    'Sekolah asal' => $identity['asal_sekolah'] ?? null,
                ] as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ filled($value) ? $value : '—' }}</dd></div>
                @endforeach
            </dl>
        </section>
        <section class="panel">
            <div class="panel-head"><h2>Dokumen pendaftar</h2></div>
            @foreach(['dokumen_kk' => 'Kartu keluarga', 'dokumen_akta' => 'Akta kelahiran', 'dokumen_ijazah' => 'Ijazah terakhir'] as $key => $label)
                <div class="activity">
                    <strong>{{ $label }}</strong>
                    @if($documents[$key] ?? null)
                        <a class="btn mini" href="{{ route($studentDetails ? 'admin.students.documents' : 'admin.registrations.documents', [$registration, $key]) }}" aria-label="Unduh {{ $label }}">Unduh</a>
                    @else
                        <small>Belum tersedia</small>
                    @endif
                </div>
            @endforeach
        </section>
    </div>
@endsection
