@extends('admin.layouts.admin')
@section('title', 'Iuran Siswa')
@section('content')
    @php
        $formatMonth = \Illuminate\Support\Carbon::parse($month.'-01')->locale('id')->translatedFormat('F Y');
        $rupiah = fn ($amount) => 'Rp '.\Illuminate\Support\Number::format((float) $amount, maxPrecision: 2, locale: 'id');
        $familyFor = fn ($student) => $familySummary->get($student->kk_key.':'.$month.'-01');
    @endphp
    <div class="finance-toolbar">
        <form method="GET" action="{{ route('admin.dues') }}" class="dues-period-form" aria-label="Pilih periode iuran" data-auto-filter>
            <label for="dues-month">Bulan tagihan</label>
            <input id="dues-month" type="month" name="month" value="{{ $month }}" required>
            @foreach(request()->only(['q', 'class', 'status']) as $key => $value)
                @if(is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <noscript><button class="btn" type="submit">Lihat bulan</button></noscript>
        </form>
        <a class="btn dues-settings-link" href="{{ route('admin.dues.settings', ['month' => $month]) }}">Pengaturan iuran</a>
        @if($scheduled)
            <p class="meta-count">Tagihan dijadwalkan terbit {{ \Illuminate\Support\Carbon::parse($scheduled->publish_on)->locale('id')->translatedFormat('d F Y') }}.</p>
        @endif
    </div>

    <section class="stats dues-stats" aria-label="Ringkasan iuran {{ $formatMonth }}">
        @foreach ([
            ['check', 'Sudah lunas', $stats['paid'], 'Jumlah siswa'],
            ['clock', 'Belum lunas', $stats['unpaid'], 'Jumlah siswa'],
            ['wallet', 'Nominal belum lunas', $rupiah($stats['outstanding']), 'Total tagihan yang belum dibayar'],
            ['receipt', 'Nominal sudah lunas', $rupiah($stats['received']), 'Total pembayaran tercatat'],
        ] as [$icon, $label, $value, $hint])
            <div class="stat">
                <span class="stat-label"><span class="stat-icon"><x-admin.icon :name="$icon" /></span>{{ $label }}</span>
                <strong>{{ $value }}</strong>
                <small>{{ $hint }}</small>
            </div>
        @endforeach
    </section>

    <section class="panel dues-roster" aria-label="Daftar iuran siswa">
        <form method="GET" action="{{ route('admin.dues') }}" class="dues-filters" data-auto-filter aria-label="Filter iuran siswa">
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
                                <td class="record-name"><button type="button" class="dues-student-name" data-open-dialog="{{ $student->payment_status === 'review' && $review ? 'review-'.$review->id : 'student-'.$student->id }}">{{ $student->title }}</button></td>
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
                                        <span class="dues-action-note">Pembayaran tercatat</span>
                                    @elseif($student->payment_status === 'review' && $review)
                                        <button type="button" class="btn primary mini" data-open-dialog="review-{{ $review->id }}">Validasi pembayaran</button>
                                    @elseif($due)
                                        <div class="dues-row-action">
                                            <button type="button" class="btn mini" data-open-dialog="student-{{ $student->id }}">Catat pembayaran</button>
                                            @if($rejected)<small class="dues-action-note">Bukti ditolak</small>@endif
                                        </div>
                                    @else
                                        <span class="dues-action-note">Tagihan belum terbit</span>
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
        @continue($student->payment_status === 'review')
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
