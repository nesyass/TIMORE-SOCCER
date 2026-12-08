@extends('admin.layouts.admin')
@section('title', 'Sertifikat Turnamen')
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.certificates.overview') }}" aria-label="Kembali ke daftar turnamen untuk sertifikat" title="Kembali ke daftar turnamen untuk sertifikat"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <section class="panel" aria-labelledby="certificate-signer">
        <div class="panel-head"><h2 id="certificate-signer">Penandatangan Sertifikat</h2></div>
        <form method="POST" action="{{ route('admin.tournaments.certificates.signer', $tournament) }}" enctype="multipart/form-data" class="data-form">
            @csrf @method('PUT')
            <div class="field">
                <label for="signer-name">Nama lengkap</label>
                <input id="signer-name" name="signer_name" maxlength="80" value="{{ old('signer_name', $signer['name'] ?? '') }}" required>
            </div>
            <div class="field">
                <label for="signer-position">Jabatan</label>
                <input id="signer-position" name="signer_position" maxlength="80" value="{{ old('signer_position', $signer['position'] ?? '') }}" placeholder="Contoh: Ketua Panitia" required>
            </div>
            <div class="field wide">
                <label for="signer-signature">Foto tanda tangan</label>
                <input id="signer-signature" type="file" name="signature" accept="image/png,image/jpeg" @required(!$signer) aria-describedby="signature-hint">
                <small id="signature-hint">{{ $signer ? 'Foto sudah tersimpan. Unggah foto baru saat mengganti nama penandatangan.' : 'Gunakan PNG transparan atau JPG berlatar putih.' }} Maksimal 512 KB.</small>
            </div>
            <div class="wide form-actions"><button class="btn" type="submit">Simpan penandatangan</button></div>
        </form>
    </section>
    <section class="panel" aria-labelledby="certificate-selection">
        <div class="panel-head"><h2 id="certificate-selection">{{ $tournament->title }}</h2></div>
        <form method="GET" action="{{ route('admin.tournaments.certificates.index', $tournament) }}" class="filters">
            <div class="field">
                <label for="certificate-class" class="sr-only">Filter kelas siswa</label>
                <select id="certificate-class" name="class">
                    <option value="">Semua kelas</option>
                    @foreach($classes as $code => $label)
                        <option value="{{ $code }}" @selected($class === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn" type="submit">Tampilkan kelas</button>
        </form>
        <form method="POST" action="{{ route('admin.tournaments.certificates.preview', $tournament) }}" class="data-form">
            @csrf
            <div class="field wide">
                <label for="certificate-award">Jenis sertifikat</label>
                <input id="certificate-award" name="award" value="{{ old('award') }}" placeholder="Contoh: Peserta atau Pemain Terbaik" maxlength="100" required aria-describedby="certificate-award-hint">
                <small id="certificate-award-hint">Tulis jenis sertifikat yang akan tercetak di PDF.</small>
            </div>
            <div class="field wide">
                <label for="certificate-activity">Keterangan kegiatan <span>(opsional)</span></label>
                <input id="certificate-activity" name="activity_detail" value="{{ old('activity_detail') }}" placeholder="Contoh: Festival sepak bola usia dini" maxlength="140">
                <small>Nama dan tanggal turnamen diambil dari data turnamen.</small>
            </div>
            <fieldset class="content-fields">
                <legend>Siswa Timore</legend>
                <div class="certificate-recipients">
                    @forelse($students as $student)
                        <label class="check-field"><input type="checkbox" name="student_ids[]" value="{{ $student->id }}" @checked(in_array((string) $student->id, (array) old('student_ids', []), true))>
                            <span>{{ $student->title }} @if($group = $student->studentAgeGroup()) · {{ $classes[$group] ?? $group }} @endif</span>
                        </label>
                    @empty
                        <p>Belum ada siswa aktif pada pilihan ini.</p>
                    @endforelse
                </div>
            </fieldset>
            <fieldset class="content-fields">
                <legend>Tim dari SSB lain</legend>
                <div class="certificate-recipients">
                    @forelse($teams as $team)
                        <label class="check-field"><input type="checkbox" name="team_ids[]" value="{{ $team->id }}" @checked(in_array((string) $team->id, (array) old('team_ids', []), true))>
                            <span>{{ $team->title }} · {{ $team->subtitle }} @if($category = data_get($team->payload, 'category')) · {{ $category }} @endif</span>
                        </label>
                    @empty
                        <p>Belum ada tim luar dengan status Aktif.</p>
                    @endforelse
                </div>
            </fieldset>
            <div class="wide form-actions"><button class="btn primary" type="submit" @disabled(!$signer || ($students->isEmpty() && $teams->isEmpty()))>Pratinjau sertifikat</button></div>
        </form>
    </section>

    <section class="panel certificate-issued" aria-labelledby="certificate-issued">
        <div class="panel-head"><h2 id="certificate-issued">Sertifikat terbit</h2></div>
        @forelse($issued as $certificate)
            <div class="activity">
                <div class="activity-copy">
                    <strong>{{ $certificate->title }}</strong>
                    <small>{{ $certificate->subtitle }} · {{ $certificate->student_id ? 'Portal siswa' : (data_get($certificate->payload, 'club') ?: 'Tim luar') }}</small>
                </div>
                <div class="actions">
                    <a class="btn mini" href="{{ route('admin.tournaments.certificates.download', [$tournament, $certificate]) }}">Unduh PDF</a>
                    @if($contact = $contacts->get($certificate->id))
                        <textarea id="certificate-message-{{ $certificate->id }}" class="sr-only" readonly aria-label="Pesan sertifikat {{ $certificate->title }}">{{ $contact['message'] }}</textarea>
                        <button class="btn mini" type="button" data-copy-text="certificate-message-{{ $certificate->id }}" data-copy-feedback="Pesan disalin.">Salin pesan</button>
                        @if($contact['url'])
                            <a class="btn mini" href="{{ $contact['url'] }}" target="_blank" rel="noopener noreferrer">Buka WhatsApp</a>
                        @else
                            <small>Nomor WhatsApp PIC belum valid.</small>
                        @endif
                        <span class="meta-count" role="status" data-copy-status></span>
                    @endif
                </div>
            </div>
        @empty
            <p>Belum ada sertifikat terbit.</p>
        @endforelse
        @include('admin.pagination', ['items' => $issued])
    </section>
@endsection
