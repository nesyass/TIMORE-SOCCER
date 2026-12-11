@extends('admin.layouts.admin')
@section('title', 'Potongan Biaya Pendaftaran')
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.index', ['section' => 'registrations']) }}" aria-label="Kembali ke Pendaftaran"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    @php
        $rule = data_get($registration->payload, 'registration_discount', []);
    @endphp
    <section class="panel">
        <form class="data-form" method="POST" action="{{ route('admin.dues.adjustment', 'registrations') }}">
            @csrf
            <input type="hidden" name="record_id" value="{{ $registration->id }}">
            <div class="wide"><strong>{{ $registration->title }}</strong></div>
            <div class="field">
                <label for="discount-kind">Jenis potongan</label>
                <select id="discount-kind" name="kind">
                    @foreach(['none' => 'Tanpa potongan', 'fixed' => 'Nominal (Rp)', 'percent' => 'Persentase (%)'] as $kind => $label)
                        <option value="{{ $kind }}" @selected(old('kind', $rule['kind'] ?? 'none') === $kind)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="discount-value">Nilai potongan</label><input id="discount-value" name="value" type="number" min="0.01" step="0.01" value="{{ old('value', $rule['value'] ?? '') }}"></div>
            <div class="field wide"><label for="discount-reason">Alasan potongan</label><input id="discount-reason" name="reason" maxlength="160" value="{{ old('reason', $rule['reason'] ?? '') }}"></div>
            <div class="form-actions wide"><button class="btn primary" type="submit">Simpan</button></div>
        </form>
    </section>
@endsection
