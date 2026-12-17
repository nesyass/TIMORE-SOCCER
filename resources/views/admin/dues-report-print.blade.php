<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Keuangan &amp; SPP {{ $dataset['month_label'] }} - Timore Soccer School</title>
    <style>
        :root {
            --ink: #111827;
            --muted: #4b5563;
            --line: #d1d5db;
            --line-soft: #e5e7eb;
            --surface: #ffffff;
            --surface-soft: #f8fafc;
            --navy: #0f2942;
            --accent: #e9b33b;
            --success-bg: #dcfce7;
            --success-ink: #166534;
            --warning-bg: #fef3c7;
            --warning-ink: #92400e;
            --info-bg: #dbeafe;
            --info-ink: #1e40af;
            --neutral-bg: #f1f5f9;
            --neutral-ink: #334155;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 16px 48px;
            background: #eef2f6;
            color: var(--ink);
            font: 13px/1.5 "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .report-toolbar {
            max-width: 960px;
            margin: 0 auto 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 16px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface);
        }
        .report-toolbar-title {
            font-weight: 700;
            color: var(--navy);
        }
        .report-toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 36px;
            padding: 6px 13px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            color: var(--ink);
            font: 600 13px/1.3 inherit;
            text-decoration: none;
            cursor: pointer;
        }
        .btn:hover { background: #e2e8f0; }
        .btn.primary {
            border-color: var(--navy);
            background: var(--navy);
            color: #ffffff;
        }
        .btn.primary:hover { background: #163952; }
        .report-sheet {
            max-width: 960px;
            margin: 0 auto;
            padding: 32px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--surface);
            box-shadow: 0 8px 24px rgb(15 41 66 / 8%);
        }
        .report-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding-bottom: 18px;
            border-bottom: 2px solid var(--navy);
        }
        .report-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .report-brand img {
            width: 56px;
            height: 56px;
            object-fit: contain;
        }
        .report-brand small {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #9a6a16;
        }
        .report-brand h1 {
            margin: 2px 0 0;
            font-size: 22px;
            line-height: 1.2;
            color: var(--navy);
        }
        .report-meta {
            display: grid;
            gap: 4px;
            text-align: right;
            font-size: 12px;
            color: var(--muted);
        }
        .report-meta strong { color: var(--ink); }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin: 20px 0 24px;
        }
        .summary-card {
            border: 1px solid var(--line);
            border-radius: 10px;
            overflow: hidden;
        }
        .summary-card h2 {
            margin: 0;
            padding: 9px 14px;
            background: var(--navy);
            color: #ffffff;
            font-size: 13px;
            letter-spacing: .02em;
        }
        .summary-card dl {
            margin: 0;
            padding: 10px 14px;
            display: grid;
            gap: 7px;
        }
        .summary-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 6px;
            border-bottom: 1px dashed var(--line-soft);
        }
        .summary-row:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }
        .summary-row dt { color: var(--muted); }
        .summary-row dd {
            margin: 0;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            text-align: right;
        }
        .summary-row.total {
            padding-top: 4px;
            border-top: 1px solid var(--line);
            border-bottom: 0;
        }
        .summary-row.total dt, .summary-row.total dd {
            color: var(--navy);
            font-size: 14px;
            font-weight: 800;
        }
        .section { margin-top: 24px; }
        .section-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
        }
        .section-head h2 {
            margin: 0;
            font-size: 15px;
            color: var(--navy);
        }
        .section-head small { color: var(--muted); }
        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        th, td {
            padding: 8px 9px;
            border: 1px solid var(--line);
            text-align: left;
            vertical-align: top;
        }
        thead th {
            background: var(--surface-soft);
            color: var(--navy);
            font-weight: 700;
            white-space: nowrap;
        }
        tbody tr:nth-child(even) { background: #fbfdff; }
        tfoot th, tfoot td {
            background: #eef4fa;
            color: var(--navy);
            font-weight: 800;
        }
        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .center { text-align: center; }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .badge-paid { background: var(--success-bg); color: var(--success-ink); }
        .badge-unpaid { background: var(--warning-bg); color: var(--warning-ink); }
        .badge-review { background: var(--info-bg); color: var(--info-ink); }
        .badge-waived { background: var(--neutral-bg); color: var(--neutral-ink); }
        .empty-cell {
            padding: 18px;
            text-align: center;
            color: var(--muted);
        }
        .report-footer {
            margin-top: 28px;
            padding-top: 12px;
            border-top: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 11px;
            color: var(--muted);
        }
        @media (max-width: 720px) {
            body { padding: 12px; }
            .report-sheet { padding: 18px; }
            .report-header { flex-direction: column; align-items: flex-start; }
            .report-meta { text-align: left; }
            .summary-grid { grid-template-columns: 1fr; }
        }
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        @media print {
            body {
                padding: 0;
                background: #ffffff;
                font-size: 11.5px;
            }
            .report-toolbar { display: none; }
            .report-sheet {
                max-width: none;
                padding: 0;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }
            .summary-grid { gap: 12px; margin: 16px 0 18px; }
            th, td { padding: 6px 7px; }
        }
    </style>
</head>
<body>
    @php
        $rupiah = fn ($amount) => 'Rp '.\Illuminate\Support\Number::format((float) $amount, maxPrecision: 2, locale: 'id');
        $exportQuery = array_filter([
            'month' => $dataset['month'],
            'q' => is_string(request('q')) ? request('q') : null,
            'class' => is_string(request('class')) ? request('class') : null,
            'status' => is_string(request('status')) ? request('status') : null,
        ], fn ($value) => is_string($value) && $value !== '');
        $summary = $dataset['summary'];
    @endphp

    <div class="report-toolbar">
        <span class="report-toolbar-title">Pratinjau Cetak / PDF &mdash; {{ $dataset['month_label'] }}</span>
        <div class="report-toolbar-actions">
            <button type="button" class="btn primary" data-print-report>Cetak / Simpan PDF</button>
            <a class="btn" href="{{ route('admin.dues.export', [...$exportQuery, 'format' => 'xlsx']) }}" download>Unduh Excel (.xlsx)</a>
            <a class="btn" href="{{ route('admin.dues.export', [...$exportQuery, 'format' => 'csv']) }}" download>Unduh CSV (.csv)</a>
            <a class="btn" href="{{ route('admin.dues', $exportQuery) }}">Kembali</a>
        </div>
    </div>

    <main class="report-sheet">
        <header class="report-header">
            <div class="report-brand">
                <img src="{{ asset('assets/admin/images/timore-crest.png') }}" alt="Logo Timore Soccer School">
                <div>
                    <small>Timore Soccer School</small>
                    <h1>Laporan Keuangan &amp; SPP</h1>
                </div>
            </div>
            <div class="report-meta">
                <div>Periode: <strong>{{ $dataset['month_label'] }}</strong></div>
                <div>Filter Daftar SPP: <strong>{{ $dataset['filter_label'] }}</strong></div>
                <div>Waktu Ekspor: <strong>{{ $dataset['generated_at'] }}</strong></div>
            </div>
        </header>

        <section class="summary-grid" aria-label="Ringkasan Keuangan">
            <article class="summary-card">
                <h2>Ringkasan SPP ({{ $dataset['month_label'] }})</h2>
                <dl>
                    <div class="summary-row"><dt>Total siswa aktif</dt><dd>{{ $summary['student_total'] }} siswa</dd></div>
                    <div class="summary-row"><dt>Sudah lunas</dt><dd>{{ $summary['paid_count'] }} siswa ({{ $summary['paid_percent'] }}%)</dd></div>
                    <div class="summary-row"><dt>Belum lunas</dt><dd>{{ $summary['unpaid_count'] }} siswa</dd></div>
                    <div class="summary-row"><dt>Nominal sudah lunas</dt><dd>{{ $rupiah($summary['received']) }}</dd></div>
                    <div class="summary-row total"><dt>Nominal belum lunas</dt><dd>{{ $rupiah($summary['outstanding']) }}</dd></div>
                </dl>
            </article>

            <article class="summary-card">
                <h2>Rekap Pemasukan Kas ({{ $dataset['month_label'] }})</h2>
                <dl>
                    @foreach($dataset['income_breakdown'] as $item)
                        <div class="summary-row">
                            <dt>{{ $item['label'] }}</dt>
                            <dd>{{ $rupiah($item['amount']) }}</dd>
                        </div>
                    @endforeach
                    <div class="summary-row total">
                        <dt>Total Pemasukan</dt>
                        <dd>{{ $rupiah($summary['total_income']) }}</dd>
                    </div>
                </dl>
            </article>
        </section>

        <section class="section" aria-label="Daftar SPP Siswa">
            <div class="section-head">
                <h2>Daftar SPP Siswa</h2>
                <small>{{ count($dataset['dues_rows']) }} data &middot; {{ $dataset['filter_label'] }}</small>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th class="center" scope="col">No</th>
                            <th scope="col">Nama Siswa</th>
                            <th scope="col">Kelas</th>
                            <th scope="col">Status</th>
                            <th class="num" scope="col">Nominal</th>
                            <th scope="col">Tgl Bayar</th>
                            <th scope="col">Metode</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataset['dues_rows'] as $row)
                            @php
                                $badgeClass = match ($row['status']) {
                                    'Lunas' => 'badge-paid',
                                    'Perlu validasi' => 'badge-review',
                                    'Dibebaskan' => 'badge-waived',
                                    default => 'badge-unpaid',
                                };
                            @endphp
                            <tr>
                                <td class="center">{{ $row['no'] }}</td>
                                <td><strong>{{ $row['name'] }}</strong></td>
                                <td>{{ $row['class'] }}</td>
                                <td><span class="badge {{ $badgeClass }}">{{ $row['status'] }}</span></td>
                                <td class="num">{{ $row['amount'] !== null ? $rupiah($row['amount']) : 'Belum terbit' }}</td>
                                <td>{{ $row['paid_on'] }}</td>
                                <td>{{ $row['method'] }}</td>
                                <td>{{ $row['note'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-cell">Tidak ada data siswa yang cocok dengan filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="section" aria-label="Rincian Pemasukan Kas">
            <div class="section-head">
                <h2>Rincian Pemasukan Kas</h2>
                <small>{{ count($dataset['cash_rows']) }} transaksi berdasarkan tanggal uang diterima</small>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th class="center" scope="col">No</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Referensi</th>
                            <th scope="col">Uraian</th>
                            <th class="num" scope="col">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataset['cash_rows'] as $row)
                            <tr>
                                <td class="center">{{ $row['no'] }}</td>
                                <td>{{ $row['date'] }}</td>
                                <td>{{ $row['category'] }}</td>
                                <td>{{ $row['reference'] }}</td>
                                <td>{{ $row['description'] }}</td>
                                <td class="num">{{ $rupiah($row['amount']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-cell">Belum ada pemasukan kas tercatat pada periode {{ $dataset['month_label'] }}.</td></tr>
                        @endforelse
                    </tbody>
                    @if(count($dataset['cash_rows']) > 0)
                        <tfoot>
                            <tr>
                                <td colspan="5">Total Pemasukan Kas ({{ $dataset['month_label'] }})</td>
                                <td class="num">{{ $rupiah($summary['total_income']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>

        <footer class="report-footer">
            <span>Dokumen resmi sistem administrasi Timore Soccer School</span>
            <span>Dicetak pada {{ $dataset['generated_at'] }}</span>
        </footer>
    </main>

    <script>
        document.querySelector('[data-print-report]')?.addEventListener('click', () => window.print());
    </script>
</body>
</html>
