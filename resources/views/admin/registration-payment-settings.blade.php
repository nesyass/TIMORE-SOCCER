@extends('admin.layouts.admin')
@section('title', 'Metode Pembayaran')
@php
    $returnTo = $team ? route('admin.tournaments.teams.payment-instructions', [$team->tournament_id, $team->id])
        : ($registration > 0 ? route('admin.registrations.payment-instructions', $registration) : route('admin.index', 'registrations'));
@endphp
@section('header-return')
    <a class="btn page-return-button" href="{{ $returnTo }}" aria-label="{{ ($team || $registration > 0) ? 'Kembali ke pratinjau WhatsApp' : 'Kembali ke daftar pendaftaran' }}"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <section class="panel club-editor registration-payment-editor" aria-labelledby="page-title">
        @unless($team)<p>Biaya pendaftaran standar <strong>Rp 100.000</strong> sudah termasuk SPP bulan pertama.</p>@endunless
        <p>Isi minimal satu metode pembayaran.</p>
        <form action="{{ route('admin.registrations.payment-settings.update') }}" method="POST" class="data-form">
            @csrf @method('PUT')
            @if($team)<input type="hidden" name="team" value="{{ $team->id }}">@endif
            @if($registration > 0)<input type="hidden" name="registration" value="{{ $registration }}">@endif
            @foreach(['cash' => 'Tunai · Lokasi dan cara membuat janji', 'bank' => 'Transfer bank · Nama bank, nomor rekening, dan nama pemilik', 'wallet' => 'E-wallet · Penyedia, nomor tujuan, dan nama pemilik'] as $key => $label)
                <div class="field wide">
                    <label for="payment-{{ $key }}">{{ $label }}</label>
                    <textarea id="payment-{{ $key }}" name="{{ $key }}" rows="2" maxlength="240">{{ old($key, $settings->$key) }}</textarea>
                </div>
            @endforeach
            <div class="wide form-actions"><button class="btn primary" type="submit">{{ ($team || $registration > 0) ? 'Simpan dan lihat pesan' : 'Simpan metode' }}</button></div>
        </form>
    </section>
@endsection
