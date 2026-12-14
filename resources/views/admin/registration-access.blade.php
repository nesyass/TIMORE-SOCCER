@extends('admin.layouts.admin')
@section('title', 'Kirim Akses Portal')
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.index', ['section' => 'registrations', 'status' => $registration->status]) }}" aria-label="Kembali ke daftar pendaftaran"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <section class="panel registration-access-panel" aria-labelledby="registration-access-heading">
        <div class="panel-head">
            <h2 id="registration-access-heading">{{ $student->title }}</h2>
            <x-admin.status-badge :status="$registration->status" />
        </div>
        @if($message)
            <p class="registration-recipient">{{ data_get($registration->payload, 'family_registration_waiver') ? 'Pendaftaran keluarga sudah dikonfirmasi.' : 'Pembayaran sudah diterima.' }} Kirim pesan berikut ke siswa atau wali{{ $number ? ' di +'.$number : '' }}.</p>
            <p class="registration-message-preview">{{ $message }}</p>
        @elseif($alreadyUsed)
            <p class="registration-recipient">Siswa sudah mengganti kata sandi di portal. Tandai sudah dikirim bila akses sudah dibagikan.</p>
        @else
            <p class="registration-recipient">Kata sandi sementara sebelumnya sudah tidak bisa ditampilkan. Buat kata sandi baru jika akses belum sempat dikirim.</p>
            <form method="POST" action="{{ route('admin.registrations.access.reissue', $registration) }}"
                data-confirm-title="Buat kata sandi sementara baru?" data-confirm-text="Kata sandi sebelumnya akan berhenti berlaku." data-confirm-action="Buat kata sandi baru">
                @csrf <button class="btn" type="submit">Buat kata sandi baru</button>
            </form>
        @endif
        @if(!$number)
            <p class="registration-recipient">Nomor WhatsApp perlu diperbarui lewat menu Edit pada data pendaftaran.</p>
            <a class="btn" href="{{ route('admin.index', ['section' => 'registrations', 'q' => $registration->title]) }}">Buka data pendaftaran</a>
        @elseif($message || $alreadyUsed)
            @if($message)<p class="registration-recipient">Tekan Kirim di WhatsApp, lalu kembali ke sini dan tandai sudah dikirim. Halaman ini bisa dibuka lagi dari daftar pendaftaran.</p>@endif
            <div class="registration-payment-actions">
                @if($message)
                    <a class="btn" href="{{ 'https://wa.me/'.$number.'?text='.rawurlencode($message) }}" target="_blank" rel="noopener noreferrer">Buka WhatsApp</a>
                @endif
                <form method="POST" action="{{ route('admin.registrations.access.sent', $registration) }}" data-submit-once>
                    @csrf
                    <input type="hidden" name="access_version" value="{{ $version }}">
                    <button class="btn" type="submit">Tandai akses sudah dikirim</button>
                </form>
            </div>
        @endif
    </section>
@endsection
