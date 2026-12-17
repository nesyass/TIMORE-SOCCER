<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use RuntimeException;
use ZipArchive;

class FinanceReportExporter
{
    private const SOURCE_LABELS = [
        'IURAN' => 'SPP',
        'REG' => 'Pendaftaran siswa',
        'TEAM' => 'Turnamen',
    ];

    /**
     * Build structured dataset shared across XLSX, CSV, and printable PDF views.
     */
    public static function buildDataset(array $report): array
    {
        $monthLabel = Carbon::parse($report['month'].'-01', 'Asia/Jayapura')->locale('id')->translatedFormat('F Y');
        $generatedAt = now('Asia/Jayapura')->locale('id')->translatedFormat('d F Y, H.i').' WIT';

        $stats = $report['stats'];
        $studentTotal = (int) $stats['paid'] + (int) $stats['unpaid'];
        $paidPercent = $studentTotal ? (int) round(100 * $stats['paid'] / $studentTotal) : 0;

        $income = $report['income'];
        $incomeBreakdown = [];
        foreach (self::SOURCE_LABELS as $code => $label) {
            $incomeBreakdown[] = [
                'code' => $code,
                'label' => $label,
                'amount' => (float) $income->get($code, 0),
            ];
        }
        $totalIncome = array_sum(array_column($incomeBreakdown, 'amount'));

        $filterNotes = [];
        if (!empty($report['selectedClass'])) {
            $filterNotes[] = 'Kelas: '.($report['studentClasses'][$report['selectedClass']] ?? $report['selectedClass']);
        }
        if (!empty($report['selectedStatus'])) {
            $statusNames = ['unpaid' => 'Belum lunas', 'review' => 'Perlu validasi', 'paid' => 'Lunas'];
            $filterNotes[] = 'Status: '.($statusNames[$report['selectedStatus']] ?? $report['selectedStatus']);
        }
        if (!empty($report['searchTerm'])) {
            $filterNotes[] = 'Pencarian: '.$report['searchTerm'];
        }

        $duesRows = [];
        $familySummary = $report['familySummary'];
        $monthlyBills = $report['monthlyBills'];
        $studentClasses = $report['studentClasses'];
        $monthStart = $report['month'].'-01';

        foreach ($report['students'] as $index => $student) {
            $due = $monthlyBills->get($student->due_id);
            $family = $student->kk_key ? $familySummary->get($student->kk_key.':'.$monthStart) : null;
            $classCode = data_get($student->payload, 'group');
            $classLabel = $studentClasses[$classCode] ?? $classCode ?? 'Belum ditentukan';
            $settled = $student->payment_status === 'paid';
            $rejected = $due?->receiptReviewStatus() === 'rejected' ? $due : $monthlyBills->get($student->rejected_id);

            $statusLabel = match (true) {
                $due?->status === 'waived' => 'Dibebaskan',
                $student->payment_status === 'review' => 'Perlu validasi',
                $settled => 'Lunas',
                default => 'Belum lunas',
            };

            $amount = $due
                ? (float) ($settled ? $due->amount : ($family->amount ?? $due->amount))
                : null;

            $paidOnRaw = data_get($due?->payload, 'paid_on');
            $paidOn = $paidOnRaw ? Carbon::parse($paidOnRaw)->locale('id')->translatedFormat('d M Y') : '-';
            $method = data_get($due?->payload, 'payment_method') ?: '-';

            $note = match (true) {
                $due?->status === 'waived' => data_get($due->payload, 'waiver_reason') ?: 'SPP dibebaskan bersyarat',
                $settled && data_get($due?->payload, 'enrollment_registration_id') => 'Termasuk biaya pendaftaran',
                $settled && data_get($due?->payload, 'covered_by_due_id') => 'Dibayar bersama keluarga (1 KK)',
                $settled => 'Pembayaran tercatat',
                $student->payment_status === 'review' => 'Menunggu validasi bukti transfer',
                (bool) $rejected => 'Bukti sebelumnya ditolak',
                !$due => 'Tagihan belum terbit',
                default => 'Belum dibayar',
            };

            $duesRows[] = [
                'no' => $index + 1,
                'name' => (string) $student->title,
                'class' => (string) $classLabel,
                'status' => $statusLabel,
                'amount' => $amount,
                'paid_on' => $paidOn,
                'method' => (string) $method,
                'note' => (string) $note,
            ];
        }

        $cashRows = [];
        foreach ($report['cashbook'] as $index => $entry) {
            $source = explode('-', (string) $entry->cash_payment_source, 2)[0];
            $cashRows[] = [
                'no' => $index + 1,
                'date' => $entry->date?->locale('id')->translatedFormat('d M Y') ?? '-',
                'category' => self::SOURCE_LABELS[$source] ?? 'Lainnya',
                'reference' => (string) ($entry->subtitle ?: $entry->cash_payment_source ?: '-'),
                'description' => (string) $entry->title,
                'amount' => (float) $entry->amount,
            ];
        }

        return [
            'month' => $report['month'],
            'month_label' => $monthLabel,
            'generated_at' => $generatedAt,
            'filter_label' => $filterNotes ? implode(' | ', $filterNotes) : 'Semua siswa',
            'summary' => [
                'student_total' => $studentTotal,
                'paid_count' => (int) $stats['paid'],
                'unpaid_count' => (int) $stats['unpaid'],
                'paid_percent' => $paidPercent,
                'received' => (float) $stats['received'],
                'outstanding' => (float) $stats['outstanding'],
                'total_income' => (float) $totalIncome,
            ],
            'income_breakdown' => $incomeBreakdown,
            'dues_rows' => $duesRows,
            'cash_rows' => $cashRows,
        ];
    }

    /**
     * Render UTF-8 BOM CSV suitable for direct opening in Microsoft Excel and Google Sheets.
     */
    public static function toCsv(array $dataset): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new RuntimeException('Gagal menyiapkan buffer CSV.');
        }

        // UTF-8 BOM so Excel recognizes Indonesian characters cleanly.
        fwrite($handle, "\xEF\xBB\xBF");

        $writeRow = static function (array $cells) use ($handle): void {
            $safe = array_map(static fn ($value) => is_string($value) ? self::sanitizeSpreadsheetString($value) : $value, $cells);
            fputcsv($handle, $safe);
        };

        $summary = $dataset['summary'];

        $writeRow(['LAPORAN KEUANGAN & SPP TIMORE SOCCER SCHOOL']);
        $writeRow(['Periode', $dataset['month_label']]);
        $writeRow(['Filter Daftar SPP', $dataset['filter_label']]);
        $writeRow(['Waktu Ekspor', $dataset['generated_at']]);
        $writeRow([]);

        $writeRow(['RINGKASAN SPP PERIODE']);
        $writeRow(['Keterangan', 'Nilai']);
        $writeRow(['Total Siswa', $summary['student_total']]);
        $writeRow(['Siswa Sudah Lunas', $summary['paid_count']]);
        $writeRow(['Siswa Belum Lunas', $summary['unpaid_count']]);
        $writeRow(['Persentase Lunas (%)', $summary['paid_percent'].'%']);
        $writeRow(['Nominal SPP Sudah Lunas (Rp)', self::plainNumber($summary['received'])]);
        $writeRow(['Nominal SPP Belum Lunas (Rp)', self::plainNumber($summary['outstanding'])]);
        $writeRow([]);

        $writeRow(['REKAP PEMASUKAN KAS (BERDASARKAN TANGGAL DANA DITERIMA)']);
        $writeRow(['Sumber Pemasukan', 'Nominal (Rp)']);
        foreach ($dataset['income_breakdown'] as $item) {
            $writeRow([$item['label'], self::plainNumber($item['amount'])]);
        }
        $writeRow(['Total Pemasukan Bulan Ini', self::plainNumber($summary['total_income'])]);
        $writeRow([]);

        $writeRow(['DAFTAR SPP SISWA']);
        $writeRow(['No', 'Nama Siswa', 'Kelas', 'Status', 'Nominal (Rp)', 'Tanggal Bayar', 'Metode Pembayaran', 'Keterangan']);
        foreach ($dataset['dues_rows'] as $row) {
            $writeRow([
                $row['no'],
                $row['name'],
                $row['class'],
                $row['status'],
                $row['amount'] !== null ? self::plainNumber($row['amount']) : 'Belum terbit',
                $row['paid_on'],
                $row['method'],
                $row['note'],
            ]);
        }
        $writeRow([]);

        $writeRow(['RINCIAN PEMASUKAN KAS BULAN '.$dataset['month_label']]);
        $writeRow(['No', 'Tanggal', 'Kategori', 'Referensi', 'Uraian', 'Nominal (Rp)']);
        foreach ($dataset['cash_rows'] as $row) {
            $writeRow([
                $row['no'],
                $row['date'],
                $row['category'],
                $row['reference'],
                $row['description'],
                self::plainNumber($row['amount']),
            ]);
        }
        $writeRow(['', '', '', '', 'TOTAL PEMASUKAN', self::plainNumber($summary['total_income'])]);

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Generate a genuine multi-sheet OpenXML Excel (.xlsx) binary using PHP ZipArchive.
     */
    public static function toXlsx(array $dataset): string
    {
        $summary = $dataset['summary'];

        $summarySheet = [
            [['v' => 'LAPORAN KEUANGAN & SPP TIMORE SOCCER SCHOOL', 's' => 1]],
            [['v' => 'Periode', 's' => 4], ['v' => $dataset['month_label'], 's' => 0]],
            [['v' => 'Filter Daftar SPP', 's' => 4], ['v' => $dataset['filter_label'], 's' => 0]],
            [['v' => 'Waktu Ekspor', 's' => 4], ['v' => $dataset['generated_at'], 's' => 0]],
            [],
            [['v' => 'RINGKASAN SPP PERIODE', 's' => 2], ['v' => 'NILAI', 's' => 2]],
            [['v' => 'Total Siswa', 's' => 0], ['v' => $summary['student_total'], 't' => 'n', 's' => 5]],
            [['v' => 'Siswa Sudah Lunas', 's' => 0], ['v' => $summary['paid_count'], 't' => 'n', 's' => 5]],
            [['v' => 'Siswa Belum Lunas', 's' => 0], ['v' => $summary['unpaid_count'], 't' => 'n', 's' => 5]],
            [['v' => 'Persentase Lunas', 's' => 0], ['v' => $summary['paid_percent'].'%', 's' => 0]],
            [['v' => 'Nominal SPP Sudah Lunas (Rp)', 's' => 0], ['v' => $summary['received'], 't' => 'n', 's' => 3]],
            [['v' => 'Nominal SPP Belum Lunas (Rp)', 's' => 0], ['v' => $summary['outstanding'], 't' => 'n', 's' => 3]],
            [],
            [['v' => 'REKAP PEMASUKAN KAS', 's' => 2], ['v' => 'NOMINAL (RP)', 's' => 2]],
        ];
        foreach ($dataset['income_breakdown'] as $item) {
            $summarySheet[] = [
                ['v' => $item['label'], 's' => 0],
                ['v' => $item['amount'], 't' => 'n', 's' => 3],
            ];
        }
        $summarySheet[] = [
            ['v' => 'Total Pemasukan Bulan Ini', 's' => 4],
            ['v' => $summary['total_income'], 't' => 'n', 's' => 6],
        ];

        $duesSheet = [
            [['v' => 'DAFTAR SPP SISWA - '.mb_strtoupper($dataset['month_label']), 's' => 1]],
            [['v' => 'Filter: '.$dataset['filter_label'], 's' => 0]],
            [],
            [
                ['v' => 'No', 's' => 2],
                ['v' => 'Nama Siswa', 's' => 2],
                ['v' => 'Kelas', 's' => 2],
                ['v' => 'Status', 's' => 2],
                ['v' => 'Nominal (Rp)', 's' => 2],
                ['v' => 'Tanggal Bayar', 's' => 2],
                ['v' => 'Metode Pembayaran', 's' => 2],
                ['v' => 'Keterangan', 's' => 2],
            ],
        ];
        $duesTotalAmount = 0.0;
        foreach ($dataset['dues_rows'] as $row) {
            if ($row['amount'] !== null) {
                $duesTotalAmount += $row['amount'];
            }
            $duesSheet[] = [
                ['v' => $row['no'], 't' => 'n', 's' => 5],
                ['v' => $row['name'], 's' => 0],
                ['v' => $row['class'], 's' => 0],
                ['v' => $row['status'], 's' => 0],
                $row['amount'] !== null
                    ? ['v' => $row['amount'], 't' => 'n', 's' => 3]
                    : ['v' => 'Belum terbit', 's' => 0],
                ['v' => $row['paid_on'], 's' => 0],
                ['v' => $row['method'], 's' => 0],
                ['v' => $row['note'], 's' => 0],
            ];
        }
        $duesSheet[] = [
            ['v' => '', 's' => 4],
            ['v' => 'TOTAL BARIS TAMPIL', 's' => 4],
            ['v' => count($dataset['dues_rows']).' siswa', 's' => 4],
            ['v' => '', 's' => 4],
            ['v' => $duesTotalAmount, 't' => 'n', 's' => 6],
            ['v' => '', 's' => 4],
            ['v' => '', 's' => 4],
            ['v' => '', 's' => 4],
        ];

        $cashSheet = [
            [['v' => 'RINCIAN PEMASUKAN KAS - '.mb_strtoupper($dataset['month_label']), 's' => 1]],
            [['v' => 'Berdasarkan tanggal dana diterima (SPP, Pendaftaran Siswa, dan Turnamen).', 's' => 0]],
            [],
            [
                ['v' => 'No', 's' => 2],
                ['v' => 'Tanggal', 's' => 2],
                ['v' => 'Kategori', 's' => 2],
                ['v' => 'Referensi', 's' => 2],
                ['v' => 'Uraian', 's' => 2],
                ['v' => 'Nominal (Rp)', 's' => 2],
            ],
        ];
        foreach ($dataset['cash_rows'] as $row) {
            $cashSheet[] = [
                ['v' => $row['no'], 't' => 'n', 's' => 5],
                ['v' => $row['date'], 's' => 0],
                ['v' => $row['category'], 's' => 0],
                ['v' => $row['reference'], 's' => 0],
                ['v' => $row['description'], 's' => 0],
                ['v' => $row['amount'], 't' => 'n', 's' => 3],
            ];
        }
        $cashSheet[] = [
            ['v' => '', 's' => 4],
            ['v' => '', 's' => 4],
            ['v' => '', 's' => 4],
            ['v' => '', 's' => 4],
            ['v' => 'TOTAL PEMASUKAN', 's' => 4],
            ['v' => $summary['total_income'], 't' => 'n', 's' => 6],
        ];

        $sheets = [
            ['name' => 'Ringkasan', 'rows' => $summarySheet, 'widths' => [34, 28]],
            ['name' => 'Daftar SPP', 'rows' => $duesSheet, 'widths' => [6, 28, 12, 16, 18, 16, 22, 32]],
            ['name' => 'Pemasukan Kas', 'rows' => $cashSheet, 'widths' => [6, 16, 20, 18, 38, 18]],
        ];

        $tmpPath = tempnam(sys_get_temp_dir(), 'tss_xlsx_');
        if ($tmpPath === false) {
            throw new RuntimeException('Gagal membuat berkas sementara XLSX.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuka arsip XLSX.');
            }

            $zip->addFromString('[Content_Types].xml', self::contentTypesXml(count($sheets)));
            $zip->addFromString('_rels/.rels', self::rootRelsXml());
            $zip->addFromString('xl/workbook.xml', self::workbookXml($sheets));
            $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml(count($sheets)));
            $zip->addFromString('xl/styles.xml', self::stylesXml());

            foreach ($sheets as $idx => $sheet) {
                $zip->addFromString('xl/worksheets/sheet'.($idx + 1).'.xml', self::worksheetXml($sheet['rows'], $sheet['widths']));
            }

            $zip->close();

            return (string) file_get_contents($tmpPath);
        } finally {
            @unlink($tmpPath);
        }
    }

    /**
     * Prevent spreadsheet formula injection (CSV/XLSX) by quoting leading formula characters.
     */
    public static function sanitizeSpreadsheetString(string $value): string
    {
        if ($value === '' || $value === '-') {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    private static function plainNumber(float $amount): string
    {
        return fmod($amount, 1.0) === 0.0
            ? number_format($amount, 0, '.', '')
            : number_format($amount, 2, '.', '');
    }

    private static function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $mod = ($n - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $n = intdiv($n - 1, 26);
        }

        return $letter;
    }

    private static function worksheetXml(array $rows, array $widths): string
    {
        $colsXml = '<cols>';
        foreach ($widths as $idx => $width) {
            $col = $idx + 1;
            $colsXml .= '<col min="'.$col.'" max="'.$col.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';
        foreach ($rows as $rowIndex => $row) {
            $r = $rowIndex + 1;
            if ($row === []) {
                $sheetData .= '<row r="'.$r.'"/>';
                continue;
            }
            $sheetData .= '<row r="'.$r.'">';
            foreach ($row as $colIndex => $cell) {
                $ref = self::colLetter($colIndex).$r;
                $style = (int) ($cell['s'] ?? 0);
                $type = $cell['t'] ?? 'inlineStr';
                if ($type === 'n') {
                    $num = self::plainNumber((float) $cell['v']);
                    $sheetData .= '<c r="'.$ref.'" s="'.$style.'"><v>'.$num.'</v></c>';
                } else {
                    $text = self::sanitizeSpreadsheetString((string) ($cell['v'] ?? ''));
                    $sheetData .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.self::xmlEscape($text).'</t></is></c>';
                }
            }
            $sheetData .= '</row>';
        }
        $sheetData .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$colsXml.$sheetData
            .'</worksheet>';
    }

    private static function contentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbookXml(array $sheets): string
    {
        $nodes = '';
        foreach ($sheets as $idx => $sheet) {
            $id = $idx + 1;
            $nodes .= '<sheet name="'.self::xmlEscape($sheet['name']).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$nodes.'</sheets>'
            .'</workbook>';
    }

    private static function workbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId'.$styleId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    /**
     * Styles:
     * 0 = Default text
     * 1 = Title (bold 13pt navy)
     * 2 = Table header (bold white on navy fill)
     * 3 = Currency Rp (#,##0)
     * 4 = Bold label / total text
     * 5 = Integer (#,##0)
     * 6 = Bold currency Rp (#,##0) on soft tint
     */
    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2">'
            .'<numFmt numFmtId="164" formatCode="#,##0"/>'
            .'<numFmt numFmtId="165" formatCode="&quot;Rp &quot;#,##0"/>'
            .'</numFmts>'
            .'<fonts count="4">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><color rgb="FF101E35"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF101E35"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF101E35"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF3F6FA"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFD6DFEA"/></left><right style="thin"><color rgb="FFD6DFEA"/></right><top style="thin"><color rgb="FFD6DFEA"/></top><bottom style="thin"><color rgb="FFD6DFEA"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="7">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0"/>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0"/>'
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0"/>'
            .'<xf numFmtId="165" fontId="3" fillId="3" borderId="1" xfId="0"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
