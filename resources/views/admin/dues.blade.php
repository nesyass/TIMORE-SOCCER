@extends('admin.layouts.admin')
@section('title', 'Pembayaran')
@push('page-styles')
    <link rel="stylesheet" href="{{ asset('assets/admin/css/billing.css').'?v='.filemtime(public_path('assets/admin/css/billing.css')) }}">
@endpush
@section('content')
    @php
        $formatMonth = \Illuminate\Support\Carbon::parse($month.'-01')->locale('id')->translatedFormat('F Y');
        $rupiah = fn ($amount) => 'Rp '.\Illuminate\Support\Number::format((float) $amount, maxPrecision: 2, locale: 'id');
        $familyFor = fn ($student) => $familySummary->get($student->kk_key.':'.$month.'-01');
    @endphp
    <div class="finance-toolbar">
        <form method="GET" action="{{ route('admin.dues') }}" class="dues-period-form" aria-label="Pilih periode SPP" data-auto-filter>
            <label for="dues-month">Bulan tagihan</label>
            <input id="dues-month" type="month" name="month" value="{{ $month }}" required>
            @foreach(request()->only(['q', 'class', 'status']) as $key => $value)
                @if(is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <noscript><button class="btn" type="submit">Lihat bulan</button></noscript>
        </form>
        <a class="btn dues-settings-link" href="{{ route('admin.dues.settings', ['month' => $month]) }}"><x-admin.icon name="settings"/>Pengaturan SPP</a>
        @if($scheduled)
            <p class="meta-count">Tagihan dijadwalkan terbit {{ \Illuminate\Support\Carbon::parse($scheduled->publish_on)->locale('id')->translatedFormat('d F Y') }}.</p>
        @endif
    </div>

    @php
        $studentTotal = $stats['paid'] + $stats['unpaid'];
        $paidPercent = $studentTotal ? round(100 * $stats['paid'] / $studentTotal) : 0;
    @endphp
    <section class="billing-summary" aria-label="Ringkasan SPP {{ $formatMonth }}">
        <div class="billing-progress">
            <h2>SPP {{ $formatMonth }}</h2>
            <div class="billing-percent"><strong>{{ $paidPercent }}%</strong> siswa lunas</div>
            <progress max="100" value="{{ $paidPercent }}" aria-label="Persentase siswa lunas"></progress>
        </div>
        <div class="billing-amounts">
            <div><span>Sudah lunas</span><strong>{{ $stats['paid'] }} siswa</strong></div>
            <div><span>Belum lunas</span><strong>{{ $stats['unpaid'] }} siswa</strong></div>
            <div><span>Nominal sudah lunas</span><strong>{{ $rupiah($stats['received']) }}</strong></div>
            <div><span>Nominal belum lunas</span><strong>{{ $rupiah($stats['outstanding']) }}</strong></div>
        </div>
    </section>
    <details class="income-report billing-report">
        <summary><x-admin.icon name="wallet"/><span>Pemasukan {{ $formatMonth }}</span><strong>{{ $rupiah($income->sum()) }}</strong><x-admin.icon name="chevron"/></summary>
        <p>Berdasarkan tanggal uang diterima, termasuk pelunasan tunggakan.</p>
        @foreach(['IURAN'=>'SPP','REG'=>'Pendaftaran siswa','TEAM'=>'Turnamen'] as $key=>$label)
            <div class="simple-row"><span>{{ $label }}</span><strong>{{ $rupiah($income->get($key,0)) }}</strong></div>
        @endforeach
    </details>
    <section class="panel dues-roster" aria-label="Daftar SPP siswa">
        <form method="GET" action="{{ route('admin.dues') }}" class="dues-filters" data-auto-filter aria-label="Filter SPP siswa">
            <input type="hidden" name="month" value="{{ $month }}">
            <div class="field"><label for="dues-q" class="sr-only">Cari siswa</label><input id="dues-q" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Cari nama siswa"></div>
            <div class="field">
                <label for="dues-class" class="sr-only">Kelas</label>
                <select id="dues-class" name="class">
                    <option value="">Semua kelas</option>
                    @foreach($studentClasses as $code => $label)
                        <option value="{{ $code }}" @selected($selectedClass === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="dues-status" class="sr-only">Status pembayaran</label>
                <select id="dues-status" name="status">
                    <option value="">Semua status</option>
                    @foreach(['unpaid' => 'Belum lunas', 'review' => 'Perlu validasi', 'paid' => 'Lunas'] as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button class="btn" type="submit">Cari</button></noscript>
        </form>

        @if($dues->isEmpty())
            <div class="empty compact"><x-admin.icon name="file" class="empty-icon" /><h3>Tidak ada siswa yang cocok</h3></div>
        @else
            <div class="table-wrap">
                <table class="records-table dues-table" aria-labelledby="page-title">
                    <thead><tr><th scope="col">Siswa</th><th scope="col">Kelas</th><th scope="col">Status</th><th scope="col" class="money">Nominal</th><th scope="col">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach($dues as $student)
                            @php
                                $due = $monthlyBills->get($student->due_id);
                                $family = $familyFor($student);
                                $class = data_get($student->payload, 'group');
                                $review = $due?->receiptReviewStatus() === 'pending' ? $due : $monthlyBills->get($student->pending_id);
                                $rejected = $due?->receiptReviewStatus() === 'rejected' ? $due : $monthlyBills->get($student->rejected_id);
                                $settled = $student->payment_status === 'paid';
                            @endphp
                            <tr>
                                <td class="record-name"><a class="dues-student-name" href="{{ route('admin.dues.history', ['studentId' => $student->id, ...request()->only(['month', 'q', 'class', 'status'])]) }}" aria-label="Lihat riwayat SPP {{ $student->title }}">@include('admin.player-photo', ['player'=>$student])<span>{{ $student->title }}</span></a></td>
                                <td data-label="Kelas">{{ $studentClasses[$class] ?? $class ?? 'Belum ditentukan' }}</td>
                                <td data-label="Status">
                                    @if($student->payment_status === 'review')
                                        <span class="pill pill-info">Perlu validasi</span>
                                    @else
                                        <x-admin.status-badge :status="$settled ? 'paid' : 'unpaid'" />
                                    @endif
                                </td>
                                <td class="money" data-label="Nominal">{{ $due ? $rupiah($settled ? $due->amount : ($family->amount ?? $due->amount)) : 'Belum terbit' }}</td>
                                <td class="record-actions">
                                    @if($due?->status === 'waived')
                                        <span class="dues-action-note">SPP dibebaskan bersyarat</span>
                                    @elseif($settled)
                                        <span class="dues-action-note">{{ data_get($due->payload, 'enrollment_registration_id') ? 'Termasuk pendaftaran' : (data_get($due->payload, 'covered_by_due_id') ? 'Dibayar bersama keluarga' : 'Pembayaran tercatat') }}</span>
                                    @elseif($student->payment_status === 'review' && $review)
                                        <button type="button" class="btn primary mini" data-open-dialog="review-{{ $review->id }}">Validasi pembayaran</button>
                                    @elseif($due)
                                        <div class="dues-row-action">
                                            <button type="button" class="btn primary mini" data-open-dialog="student-{{ $student->id }}">Catat pembayaran</button>
                                            @if($rejected)<small class="dues-action-note">Bukti ditolak</small>@endif
                                        </div>
                                    @else
                                        <div class="dues-row-action"><span class="dues-action-note">Tagihan belum terbit</span><button type="button" class="btn mini" data-open-dialog="student-{{ $student->id }}">Bebaskan SPP</button></div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('admin.pagination', ['items' => $dues])
        @endif
    </section>

    @foreach($dues as $student)
        @continue($student->payment_status !== 'unpaid')
        @php
            $due = $monthlyBills->get($student->due_id);
            $family = $familyFor($student);
            $rejected = $due?->receiptReviewStatus() === 'rejected' ? $due : $monthlyBills->get($student->rejected_id);
            $form = 'student-'.$student->id;
        @endphp
        @include('admin.dues-student')
    @endforeach

    @foreach($reviews as $review)
        @include('admin.dues-review', ['review' => $review])
    @endforeach
@endsection
