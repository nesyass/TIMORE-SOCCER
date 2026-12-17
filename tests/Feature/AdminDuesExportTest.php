<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class AdminDuesExportTest extends TestCase
{
    use RefreshDatabase;

    private function seedFinancePeriod(string $month = '2026-12'): void
    {
        $paidStudent = AdminRecord::create([
            'section' => 'students',
            'title' => 'Aca Pratama',
            'status' => 'active',
            'date' => '2026-10-01',
            'payload' => ['group' => 'U8'],
        ]);

        $unpaidStudent = AdminRecord::create([
            'section' => 'students',
            'title' => '=SUM(A1:A5) Budi',
            'status' => 'active',
            'date' => '2026-10-01',
            'payload' => ['group' => 'U10'],
        ]);

        $paidDue = AdminRecord::create([
            'section' => 'dues',
            'student_id' => $paidStudent->id,
            'title' => $paidStudent->title,
            'billing_month' => $month.'-01',
            'status' => 'paid',
            'amount' => 50000,
            'payload' => [
                'paid_on' => $month.'-05',
                'payment_method' => 'Transfer Bank',
            ],
        ]);

        AdminRecord::create([
            'section' => 'dues',
            'student_id' => $unpaidStudent->id,
            'title' => $unpaidStudent->title,
            'billing_month' => $month.'-01',
            'status' => 'unpaid',
            'amount' => 50000,
        ]);

        AdminRecord::create([
            'section' => 'cashbook',
            'title' => 'SPP Aca Pratama',
            'subtitle' => 'IURAN-'.$paidDue->id,
            'status' => 'income',
            'date' => $month.'-05',
            'amount' => 50000,
            'payload' => ['dues_id' => $paidDue->id],
        ]);

        AdminRecord::create([
            'section' => 'cashbook',
            'title' => 'Pendaftaran Siswa Baru',
            'subtitle' => 'REG-202',
            'status' => 'income',
            'date' => $month.'-06',
            'amount' => 150000,
            'payload' => ['registration_id' => 202],
        ]);
    }

    public function test_non_admin_and_guest_cannot_export_finance_reports(): void
    {
        $this->get('/admin/dues/export?format=xlsx&month=2026-12')->assertForbidden();

        $regular = User::factory()->create(['is_admin' => false]);
        $this->actingAs($regular)
            ->get('/admin/dues/export?format=xlsx&month=2026-12')
            ->assertForbidden();
    }

    public function test_invalid_export_format_returns_422(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get('/admin/dues/export?format=docx&month=2026-12')->assertStatus(422);
    }

    public function test_dues_page_renders_export_links_with_active_filters(): void
    {
        $this->seedFinancePeriod('2026-12');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $response = $this->get('/admin/dues?month=2026-12&class=U8&status=paid&q=Aca');

        $response->assertOk()
            ->assertSee('Ekspor laporan')
            ->assertSee('Excel (.xlsx)')
            ->assertSee('CSV (.csv)')
            ->assertSee('Cetak / Simpan PDF');

        $html = $response->getContent();
        $this->assertStringContainsString('format=xlsx', $html);
        $this->assertStringContainsString('format=csv', $html);
        $this->assertStringContainsString('format=print', $html);
        $this->assertStringContainsString('class=U8', $html);
        $this->assertStringContainsString('status=paid', $html);
        $this->assertStringContainsString('q=Aca', $html);
    }

    public function test_admin_can_export_multi_sheet_xlsx_report_with_formula_protection(): void
    {
        $this->seedFinancePeriod('2026-12');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $response = $this->get('/admin/dues/export?format=xlsx&month=2026-12');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->assertHeader('Content-Disposition', 'attachment; filename="laporan-keuangan-timore-2026-12.xlsx"');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $tmpFile = tempnam(sys_get_temp_dir(), 'timore_xlsx_test_');
        $this->assertNotFalse($tmpFile);

        try {
            file_put_contents($tmpFile, $response->getContent());

            $zip = new ZipArchive();
            $this->assertTrue($zip->open($tmpFile) === true);

            $workbook = (string) $zip->getFromName('xl/workbook.xml');
            $sheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
            $sheet2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
            $sheet3 = (string) $zip->getFromName('xl/worksheets/sheet3.xml');
            $styles = (string) $zip->getFromName('xl/styles.xml');
            $zip->close();

            $this->assertStringContainsString('Ringkasan', $workbook);
            $this->assertStringContainsString('Daftar SPP', $workbook);
            $this->assertStringContainsString('Pemasukan Kas', $workbook);
            $this->assertStringContainsString('Rp ', $styles);

            $this->assertStringContainsString('Desember 2026', $sheet1);
            $this->assertStringContainsString('200000', $sheet1);

            $this->assertStringContainsString('Aca Pratama', $sheet2);
            $this->assertStringContainsString('&apos;=SUM(A1:A5) Budi', $sheet2);
            $this->assertStringContainsString('<t xml:space="preserve">-</t>', $sheet2);
            $this->assertStringContainsString('Transfer Bank', $sheet2);

            $this->assertStringContainsString('SPP Aca Pratama', $sheet3);
            $this->assertStringContainsString('Pendaftaran Siswa Baru', $sheet3);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_admin_can_export_filtered_csv_report_with_utf8_bom(): void
    {
        $this->seedFinancePeriod('2026-12');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $response = $this->get('/admin/dues/export?format=csv&month=2026-12&class=U10&status=unpaid');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $response->assertHeader('Content-Disposition', 'attachment; filename="laporan-keuangan-timore-2026-12.csv"');

        $content = (string) $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('LAPORAN KEUANGAN & SPP TIMORE SOCCER SCHOOL', $content);
        $this->assertStringContainsString('Desember 2026', $content);
        $this->assertStringContainsString("'=SUM(A1:A5) Budi", $content);
        $this->assertStringNotContainsString('Transfer Bank,Pembayaran tercatat', $content);
        $this->assertStringContainsString('Pendaftaran Siswa Baru', $content);
    }

    public function test_admin_can_open_printable_pdf_report_view(): void
    {
        $this->seedFinancePeriod('2026-12');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $response = $this->get('/admin/dues/export?format=print&month=2026-12');

        $response->assertOk()
            ->assertSee('Laporan Keuangan &amp; SPP', false)
            ->assertSee('Desember 2026')
            ->assertSee('Aca Pratama')
            ->assertSee('SPP Aca Pratama')
            ->assertSee('Pendaftaran Siswa Baru')
            ->assertSee('Cetak / Simpan PDF');
    }
}
