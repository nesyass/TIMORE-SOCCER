@extends('admin.layouts.admin')
@section('title', 'Instruksi Pembayaran')
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.index', ['section' => 'registrations', 'status' => 'new']) }}" aria-label="Kembali ke pendaftaran baru"><x-admin.icon name="arrow-left" /></a>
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
            <a class="btn" href="{{ route('admin.registrations.payment-settings', ['registration' => $registration->id]) }}">Edit metode pembayaran</a>
        </section>
        <section class="panel registration-payment-message" aria-labelledby="payment-message-heading">
            <div class="panel-head"><h2 id="payment-message-heading">Pratinjau WhatsApp</h2></div>
            <p class="registration-recipient">{{ $registration->title }} @if($number) · +{{ $number }} @endif</p>
            <p class="registration-message-preview">{{ $message }}</p>
            @if($number)
                <p class="registration-recipient">Tekan Kirim di WhatsApp, lalu kembali ke sini untuk memperbarui status.</p>
                <div class="registration-payment-actions">
                    <a class="btn" href="{{ 'https://wa.me/'.$number.'?text='.rawurlencode($message) }}" target="_blank" rel="noopener noreferrer">Buka WhatsApp</a>
                    <form method="POST" action="{{ route('admin.registrations.instructions-sent', $registration) }}"
                        data-confirm-title="Instruksi sudah dikirim?" data-confirm-text="Status pendaftar akan berubah menjadi Menunggu pembayaran." data-confirm-action="Sudah dikirim">
                        @csrf <button type="submit" class="btn">Tandai sudah dikirim</button>
                    </form>
                </div>
            @else
                <p class="registration-recipient">Lengkapi nomor WhatsApp melalui menu Edit di daftar pendaftaran.</p>
                <a class="btn" href="{{ route('admin.index', ['section' => 'registrations', 'status' => 'new', 'q' => $registration->title]) }}">Buka data pendaftaran</a>
            @endif
        </section>
    </div>
@endsection
