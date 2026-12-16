@extends('admin.layouts.admin')
@section('title', 'Riwayat SPP')
@section('header-return')
    <a class="btn page-return-button" href="{{ request('from') === 'students' ? route('admin.index','students') : route('admin.dues', request()->only(['month','q','class','status'])) }}" aria-label="Kembali"><x-admin.icon name="chevron"/></a>
@endsection
@section('content')
    <div class="dues-history-heading">
        <div><span>Riwayat pembayaran siswa</span><h2>{{ $student->title }}</h2></div>
    </div>
    <section class="panel" aria-label="Riwayat SPP {{ $student->title }}">
        @if($history->isEmpty())
            <p>Belum ada tagihan SPP yang tercatat.</p>
        @else
            <div class="table-wrap"><table class="records-table">
                <thead><tr><th>Bulan</th><th>Status</th><th>Nominal</th><th>Keterangan</th><th>Tanggal pembayaran</th><th>Bukti bayar</th></tr></thead>
                <tbody>
                @foreach($history as $due)
                    @php($family = $familySummary->get($student->kk_key.':'.$due->billing_month->toDateString()))
                    <tr>
                        <td>{{ $due->billing_month->locale('id')->translatedFormat('F Y') }}</td>
                        <td>@if($due->status === 'unpaid' && ($due->receiptReviewStatus() === 'pending' || $family?->pending_id))<span class="pill pill-info">Perlu validasi</span>@else<x-admin.status-badge :status="$due->status" />@endif</td>
                        <td>{{ data_get($due->payload, 'enrollment_registration_id') ? 'Termasuk pendaftaran' : (data_get($due->payload, 'covered_by_due_id') ? 'Dibayar bersama keluarga' : 'Rp '.\Illuminate\Support\Number::format((float) ($due->status === 'unpaid' ? ($family->amount ?? $due->amount) : $due->amount), maxPrecision: 2, locale: 'id')) }}</td>
                        <td>{{ data_get($due->payload, 'waiver_reason') ?: data_get($due->payload, 'payment_method') ?: '—' }}</td>
                        <td>{{ data_get($due->payload, 'paid_on') ? \Illuminate\Support\Carbon::parse($due->payload['paid_on'])->locale('id')->translatedFormat('d M Y') : '—' }}</td>
                        <td>@if($receiptIds->has($due->id))<a class="dues-text-link" href="{{ route('admin.dues.receipt', ['id' => $due->id, 'preview' => 1]) }}" target="_blank" rel="noopener noreferrer">Lihat bukti</a>@else<span class="meta-count">—</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @include('admin.pagination', ['items' => $history])
        @endif
    </section>
@endsection
