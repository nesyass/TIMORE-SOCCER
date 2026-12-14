@extends('admin.layouts.admin')
@section('title', 'Instruksi Pembayaran')
@php
    $isTeam = isset($tournament);
    $familyWaiver = !$isTeam && data_get($registration->payload, 'family_registration_waiver');
    $returnTo = $isTeam ? route('admin.tournaments.show', $tournament) : route('admin.index', ['section' => 'registrations', 'status' => 'new']);
    $settingsUrl = route('admin.registrations.payment-settings', [$isTeam ? 'team' : 'registration' => $registration->id]);
    $markSentUrl = $isTeam
        ? route('admin.tournaments.teams.instructions-sent', [$tournament, $registration])
        : route('admin.registrations.instructions-sent', $registration);
@endphp
@section('header-return')
    <a class="btn page-return-button" href="{{ $returnTo }}" aria-label="Kembali ke pendaftaran baru"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <div class="dashboard-grid registration-payment-grid">
        <section class="panel registration-payment-methods" aria-labelledby="payment-methods-heading">
            <div class="panel-head"><h2 id="payment-methods-heading">Metode dalam pesan</h2></div>
            <dl class="registration-method-list">
                @foreach(\App\Models\RegistrationPaymentSetting::METHODS as $key => $label)
                    <div>
                        <dt>{{ $label }}</dt>
                        <dd>{{ $settings->$key ?: 'Belum diatur' }}</dd>
                    </div>
                @endforeach
            </dl>
            <a class="btn" href="{{ $settingsUrl }}">Edit metode pembayaran</a>
        </section>
        <section class="panel registration-payment-message" aria-labelledby="payment-message-heading">
            <div class="panel-head"><h2 id="payment-message-heading">Pratinjau WhatsApp</h2></div>
            <p class="registration-recipient">{{ $registration->title }} @if($number) · +{{ $number }} @endif</p>
            <p class="registration-message-preview">{{ $message }}</p>
            @if($number)
                <p class="registration-recipient">Tekan Kirim di WhatsApp, lalu kembali ke sini untuk memperbarui status.</p>
                <div class="registration-payment-actions">
                    <a class="btn" href="{{ 'https://wa.me/'.$number.'?text='.rawurlencode($message) }}" target="_blank" rel="noopener noreferrer">Buka WhatsApp</a>
                    <form method="POST" action="{{ $markSentUrl }}"
                        data-confirm-title="Pesan sudah dikirim?" data-confirm-text="{{ $familyWaiver ? 'Lanjutkan ke konfirmasi pendaftaran dan pembuatan akun.' : 'Status pendaftar akan berubah menjadi Menunggu pembayaran.' }}" data-confirm-action="Sudah dikirim">
                        @csrf <button type="submit" class="btn">Tandai sudah dikirim</button>
                    </form>
                </div>
            @elseif($isTeam)
                <p class="registration-recipient">Nomor WhatsApp PIC belum valid.</p>
            @else
                <p class="registration-recipient">Lengkapi nomor WhatsApp melalui menu Edit di daftar pendaftaran.</p>
                <a class="btn" href="{{ route('admin.index', ['section' => 'registrations', 'status' => 'new', 'q' => $registration->title]) }}">Buka data pendaftaran</a>
            @endif
        </section>
    </div>
@endsection
