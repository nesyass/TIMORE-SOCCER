@extends('admin.layouts.admin')
@section('title', 'Bayar Beberapa Tagihan')
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.dues', ['month' => $anchor->billing_month->format('Y-m')]) }}" aria-label="Kembali ke Iuran Siswa"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <section class="panel registration-payment-editor">
        <div class="panel-head"><h2>{{ $anchor->student->title }}</h2></div>
        @if($bills->isEmpty())
            <p>Semua tagihan yang terkait sudah selesai.</p>
        @else
            <form class="data-form" method="POST" action="{{ route('admin.dues.group.pay', $anchor) }}" data-dues-group>
                @csrf
                <fieldset class="wide field">
                    <legend>Pilih tagihan yang dilunasi dengan pembayaran ini</legend>
                    @foreach($bills as $bill)
                        <label class="check-field"><input type="checkbox" name="bills[]" value="{{ $bill->id }}" data-dues-amount="{{ \App\Services\StudentDuesBilling::cents($bill->amount) }}" @checked(in_array((string) $bill->id, (array) old('bills', [(string) $anchor->id])))>
                            {{ $bill->student->title }} · {{ $bill->billing_month->locale('id')->translatedFormat('F Y') }} · Rp {{ \Illuminate\Support\Number::format((float) $bill->amount, maxPrecision: 2, locale: 'id') }}
                        </label>
                    @endforeach
                    <p>Total pilihan <strong data-dues-total aria-live="polite"></strong></p>
                </fieldset>
                <div class="field"><label for="group-received">Nominal diterima (Rp)</label><input id="group-received" type="number" min="1" step="0.01" data-rupiah name="amount_received" value="{{ old('amount_received') }}" required></div>
                <div class="field"><label for="group-paid-on">Tanggal bayar</label><input id="group-paid-on" type="date" name="paid_on" max="{{ today('Asia/Jayapura')->toDateString() }}" value="{{ old('paid_on', today('Asia/Jayapura')->toDateString()) }}" required></div>
                <div class="field"><label for="group-method">Metode</label><select id="group-method" name="payment_method" required>
                    @foreach(['Tunai', 'Transfer Bank', 'E-Wallet'] as $method)<option @selected(old('payment_method') === $method)>{{ $method }}</option>@endforeach
                </select></div>
                <div class="wide form-actions"><button class="btn primary" type="submit">Catat pembayaran</button></div>
            </form>
        @endif
    </section>
@endsection
