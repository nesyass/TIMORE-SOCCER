<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\BillingFamily;
use App\Models\User;
use App\Services\StudentDuesBilling;
use App\Services\StudentFamily;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDuesBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_automatic_monthly_billing_is_idempotent_and_keeps_old_rates(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-01 00:02:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        AdminRecord::create(['section'=>'students', 'title'=>'Siswa aktif', 'status'=>'active', 'date'=>'2026-11-15']);
        StudentDuesBilling::ensureMonthly();
        $this->put('/admin/dues/monthly', ['amount'=>60000, 'bank'=>'Bank sekolah'])->assertRedirect('/admin/dues');
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-01 00:01:00', 'Asia/Jayapura'));
        StudentDuesBilling::ensureMonthly();
        StudentDuesBilling::ensureMonthly();
        $this->assertDatabaseCount('dues_notices', 2);
        $this->assertDatabaseCount('dues_publications', 2);
        $this->assertSame(['50000.00','60000.00'], StudentDuesBilling::bills()->orderBy('billing_month')->pluck('amount')->all());
    }


    public function test_registration_confirmation_lists_only_active_students_from_the_same_family(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $kk = '1234567890123456';
        $key = StudentFamily::key($kk);
        foreach ([
            ['Kakak Pertama', 'U-12', 'active', $key],
            ['Kakak Kedua', 'U-8', 'active', $key],
            ['Sudah Keluar', 'U-10', 'inactive', $key],
            ['Keluarga Lain', 'U-10', 'active', StudentFamily::key('1234567890123457')],
        ] as [$title, $group, $status, $family]) {
            AdminRecord::create(['section' => 'students', 'title' => $title, 'status' => $status,
                'kk_key' => $family, 'payload' => ['group' => $group]]);
        }
        AdminRecord::create(['section' => 'registrations', 'title' => 'Elsa', 'status' => 'new',
            'date' => today('Asia/Jayapura'), 'amount' => 100000, 'payload' => ['group' => 'U-8',
                'identity_details' => \Illuminate\Support\Facades\Crypt::encrypt(['nomor_kk' => $kk])]]);
        $this->get('/admin/registrations')->assertOk()
            ->assertSeeInOrder(['Siswa aktif dengan nomor KK yang sama', 'Kakak Kedua', 'U8', 'Kakak Pertama', 'U12'])
            ->assertDontSee('Sudah Keluar')->assertDontSee('Keluarga Lain')->assertDontSee($kk);
    }

    public function test_sibling_registration_is_free_and_inherits_family_bills(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-20 12:00:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $kk = '1234567890123456';
        $older = AdminRecord::create(['section' => 'students', 'title' => 'Kakak', 'status' => 'active',
            'date' => '2026-10-01', 'kk_key' => StudentFamily::key($kk)]);
        $this->post(route('admin.dues.settings.publish'), ['month' => '2026-12', 'publish_on' => '2026-12-20', 'amount' => 50000])->assertSessionHasNoErrors();
        $previous = AdminRecord::create(['section' => 'dues', 'title' => 'Kakak', 'student_id' => $older->id,
            'billing_month' => '2026-11-01', 'status' => 'unpaid', 'amount' => 50000]);
        $registration = AdminRecord::create(['section' => 'registrations', 'title' => 'Adik', 'status' => 'waiting_payment', 'amount' => 100000,
            'payload' => ['group' => 'U-12', 'identity_details' => \Illuminate\Support\Facades\Crypt::encrypt(['nomor_kk' => $kk])]]);
        $this->post('/admin/registrations/'.$registration->id.'/verify', [
            'paid_at' => now('Asia/Jayapura')->format('Y-m-d\TH:i'), 'amount' => 0, 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $bill = StudentDuesBilling::bills()->where('student_id', $older->id)->where('billing_month', '2026-12-01')->sole();
        $this->assertSame('unpaid', $bill->status);
        $this->assertSame('unpaid', $previous->refresh()->status);
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);
        $younger = AdminRecord::where('section', 'students')->where('title', 'Adik')->sole();
        $this->assertSame(2, StudentDuesBilling::bills()->where('student_id', $younger->id)->where('status', 'unpaid')->count());
        $this->post(route('admin.dues.pay', $bill), ['amount_received' => 50000, 'payment_method' => 'Tunai'])->assertSessionHasNoErrors();
        $this->assertSame('paid', StudentDuesBilling::bills()->where('student_id', $younger->id)->where('billing_month', '2026-12-01')->sole()->status);
        $this->assertSame('unpaid', $previous->refresh()->status);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-02 12:00:00', 'Asia/Jayapura'));
        $this->post(route('admin.dues.settings.publish'), ['month' => '2027-01', 'publish_on' => '2027-01-02', 'amount' => 50000])->assertSessionHasNoErrors();
        $this->assertSame(2, StudentDuesBilling::bills()->where('billing_month', '2027-01-01')->where('status', 'unpaid')->count());
    }

    public function test_an_inherited_debt_can_be_paid_from_the_younger_account_only_after_review(): void
    {
        Storage::fake('local');
        $key = StudentFamily::key('0000000000000011');
        $older = AdminRecord::create(['section' => 'students', 'title' => 'Kakak', 'status' => 'active', 'kk_key' => $key]);
        $original = AdminRecord::create(['section' => 'dues', 'student_id' => $older->id, 'title' => 'Kakak',
            'billing_month' => '2026-01-01', 'status' => 'unpaid', 'amount' => 50000]);
        $younger = AdminRecord::create(['section' => 'students', 'title' => 'Adik', 'status' => 'active',
            'date' => '2026-12-01', 'kk_key' => $key]);
        AdminStudentAccount::issueFor($younger);
        $account = $younger->account()->sole();
        $account->update(['must_change_password' => false]);
        $this->actingAs($account, 'student')->get('/portal?tab=pembayaran')->assertOk()->assertSee('Januari 2026');
        $copy = StudentDuesBilling::bills()->where('student_id', $younger->id)->sole();
        $this->post(route('portal.dues.receipt', $copy), [
            'payment_method' => 'Transfer Bank', 'receipt' => UploadedFile::fake()->create('bukti.pdf', 15, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $this->post(route('admin.dues.pay', $original), ['amount_received' => 50000])->assertSessionHasErrors('bills');
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);
        $this->get('/admin/dues?month=2026-01&status=review')->assertSee('Validasi pembayaran');
        $accept = ['receipt_version' => hash('sha256', $copy->refresh()->payload['payment_receipt'])];
        $this->post(route('admin.dues.pay', $copy), $accept)->assertSessionHasNoErrors();
        $this->post(route('admin.dues.pay', $copy), $accept)->assertSessionHasNoErrors();
        $this->assertSame('paid', $original->refresh()->status);
        $this->assertSame('paid', $copy->refresh()->status);
        $this->assertSame('50000.00', AdminRecord::where('section', 'cashbook')->sole()->amount);
    }

    public function test_a_published_rate_cannot_be_changed_retroactively(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 12:00:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $publish = ['month' => '2026-12', 'publish_on' => '2026-12-11', 'amount' => 50000];
        $this->post(route('admin.dues.settings.publish'), $publish)->assertSessionHasNoErrors();
        $this->post(route('admin.dues.settings.publish'), [...$publish, 'amount' => 75000])->assertSessionHasErrors('amount');
        $this->assertDatabaseHas('dues_publications', ['billing_month' => '2026-12-01', 'amount' => '50000.00']);
        $late = AdminRecord::create(['section' => 'students', 'title' => 'Siswa Baru', 'status' => 'active', 'date' => '2026-12-15']);
        StudentDuesBilling::syncPublishedCurrentMonth($late->id);
        $old = StudentDuesBilling::bills()->where('student_id', $late->id)->sole();
        $this->post('/admin/dues/generate', ['month' => '2026-12', 'amount' => 75000])->assertSessionHasErrors('amount');
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-01 12:00:00', 'Asia/Jayapura'));
        $this->post(route('admin.dues.settings.publish'), ['month' => '2027-01', 'publish_on' => '2027-01-01', 'amount' => 75000])->assertSessionHasNoErrors();
        $this->assertSame('50000.00', $old->refresh()->amount);
        $this->assertSame('75000.00', StudentDuesBilling::bills()->where('billing_month', '2027-01-01')->sole()->amount);
    }

    public function test_pending_family_receipt_still_needs_review_after_sibling_registration(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-20 12:00:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $kk = '1234567890123456';
        $older = AdminRecord::create(['section' => 'students', 'title' => 'Kakak', 'status' => 'active', 'kk_key' => StudentFamily::key($kk)]);
        $bill = AdminRecord::create(['section' => 'dues', 'student_id' => $older->id, 'title' => 'Kakak',
            'billing_month' => '2026-12-01', 'status' => 'unpaid', 'amount' => 50000,
            'payload' => ['payment_receipt' => 'payment-receipts/test.pdf', 'receipt_review' => 'pending']]);
        $registration = AdminRecord::create(['section' => 'registrations', 'title' => 'Adik', 'status' => 'waiting_payment', 'amount' => 100000,
            'payload' => ['group' => 'U-12', 'identity_details' => \Illuminate\Support\Facades\Crypt::encrypt(['nomor_kk' => $kk])]]);
        $this->post('/admin/registrations/'.$registration->id.'/verify', [
            'paid_at' => now('Asia/Jayapura')->format('Y-m-d\TH:i'), 'amount' => 0, 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame('unpaid', $bill->refresh()->status);
        $this->assertSame('pending', $bill->receiptReviewStatus());
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);
        $younger = AdminRecord::where('section', 'students')->where('title', 'Adik')->sole();
        $this->assertSame('unpaid', StudentDuesBilling::bills()->where('student_id', $younger->id)->sole()->status);
        $account = $younger->account()->sole();
        $account->update(['must_change_password' => false]);
        $this->actingAs($account, 'student')->get('/portal?tab=pembayaran')->assertOk()
            ->assertSee('Bukti pembayaran keluarga sudah diunggah dan sedang diperiksa admin');
        $this->actingAs(User::where('is_admin', true)->firstOrFail(), 'web');
        $this->post(route('admin.dues.pay', $bill), ['receipt_version' => hash('sha256', 'payment-receipts/test.pdf')])->assertSessionHasNoErrors();
        $this->assertSame('paid', StudentDuesBilling::bills()->where('student_id', $younger->id)->sole()->status);
    }

    public function test_registration_covers_entry_month_and_later_arrears_remain_payable(): void
    {
        Storage::fake('local');
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-25 12:00:00', 'Asia/Jayapura'));
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $registration = AdminRecord::create([
            'section' => 'registrations', 'title' => 'Siswa Baru', 'status' => 'waiting_payment', 'amount' => 100000,
            'payload' => ['group' => 'U-12', 'whatsapp' => '081234567890'],
        ]);
        $this->post('/admin/registrations/'.$registration->id.'/verify', [
            'paid_at' => now('Asia/Jayapura')->format('Y-m-d\TH:i'), 'amount' => 100000, 'confirmed' => 1,
            'receipt' => UploadedFile::fake()->image('pendaftaran.jpg'),
        ])->assertSessionHasNoErrors();
        $student = AdminRecord::where('section', 'students')->sole();
        $december = StudentDuesBilling::bills()->where('student_id', $student->id)->sole();
        $this->assertSame('paid', $december->status);
        $this->assertSame('2026-12-01', $december->billing_month->toDateString());
        $this->assertSame('0.00', $december->amount);
        $this->assertSame($registration->id, $december->payload['enrollment_registration_id']);

        $this->post('/admin/dues/settings/publish', ['month' => '2026-12', 'publish_on' => '2026-12-25', 'amount' => 50000])->assertSessionHasNoErrors();
        $this->assertSame(1, StudentDuesBilling::bills()->count());
        $this->assertSame('100000.00', AdminRecord::where('section', 'cashbook')->sole()->amount);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-02 12:00:00', 'Asia/Jayapura'));
        $this->post('/admin/dues/settings/publish', ['month' => '2027-01', 'publish_on' => '2027-01-02', 'amount' => 50000])->assertSessionHasNoErrors();
        $january = StudentDuesBilling::bills()->where('student_id', $student->id)->where('billing_month', '2027-01-01')->sole();
        $this->assertSame('unpaid', $january->status);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-12-02 12:00:00', 'Asia/Jayapura'));
        $this->get('/admin/dues?month=2027-01&status=unpaid')->assertOk()->assertSee('Siswa Baru');
        $this->get('/admin/dues/students/'.$student->id.'/history')->assertOk()->assertSee('Termasuk pendaftaran')->assertSee('Januari 2027');
        $this->get(route('admin.dues.receipt', $december))->assertOk();
        $this->post('/admin/dues/'.$january->id.'/pay', [
            'paid_on' => '2027-12-02', 'payment_method' => 'Tunai', 'amount_received' => 50000,
        ])->assertSessionHasNoErrors();
        $this->assertSame('paid', $january->refresh()->status);
        $account = $student->account()->sole();
        $account->update(['must_change_password' => false]);
        $this->actingAs($account, 'student')->get('/portal?tab=pembayaran')->assertOk()
            ->assertSee('Termasuk biaya pendaftaran')->assertSee('Januari 2027')->assertDontSee(route('portal.dues.receipt', $january))
            ->assertSee(route('portal.dues.receipt.show', $december));
        $this->get(route('portal.dues.receipt.show', $december))->assertOk();
    }

    public function test_current_publication_covers_late_students_at_the_published_rate(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 09:00:00', 'Asia/Jayapura'));
        $admin = User::factory()->create(['is_admin' => true]);
        $familyKey = StudentFamily::key('0123456789012345');
        $sibling = AdminRecord::create([
            'section' => 'students', 'title' => 'Saudara QA', 'status' => 'active', 'kk_key' => $familyKey,
        ]);

        $this->actingAs($admin)->post(route('admin.dues.settings.publish'), [
            'month' => '2026-12', 'publish_on' => '2026-12-11', 'amount' => 65000, 'cash' => 'Bayar tunai.',
        ])->assertSessionHasNoErrors();
        $month = '2026-12-01';
        StudentDuesBilling::bills()->where('student_id', $sibling->id)->where('billing_month', $month)
            ->update(['status' => 'paid']);
        \App\Models\DuesSetting::findOrFail(1)->update(['amount' => 75000]);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-14 09:00:00', 'Asia/Jayapura'));
        $late = AdminRecord::create(['section' => 'students', 'title' => 'Nesya QA', 'status' => 'active']);
        $lateSibling = AdminRecord::create([
            'section' => 'students', 'title' => 'Saudara Baru QA', 'status' => 'active', 'kk_key' => $familyKey,
        ]);
        AdminStudentAccount::issueFor($late);
        $account = $late->account()->sole();
        $account->update(['must_change_password' => false]);

        $this->actingAs($account, 'student')->get('/portal?tab=pembayaran')->assertOk()->assertSee('65.000');
        $this->actingAs($admin, 'web')->get('/admin/dues?month=2026-12&q=Nesya')->assertOk()->assertSee('65.000');
        $this->get('/admin/dues?month=2026-12&q=Saudara')->assertOk()->assertSee('Saudara Baru QA');
        $this->assertDatabaseHas('records', [
            'section' => 'dues', 'student_id' => $late->id, 'billing_month' => $month, 'status' => 'unpaid', 'amount' => '65000.00',
        ]);
        $this->assertDatabaseHas('records', [
            'section' => 'dues', 'student_id' => $lateSibling->id, 'billing_month' => $month, 'status' => 'paid',
        ]);
        $this->assertSame(3, StudentDuesBilling::bills()->count());
    }

    public function test_scheduled_dues_snapshot_discounts_and_accept_one_family_payment(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-09 12:00:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/dues/settings')->assertOk();
        $this->put('/admin/dues/settings', [
            'amount' => '150000', 'start_month' => '2026-12', 'interval_months' => 3, 'issue_day' => 5,
            'due_day' => 10, 'automatic' => 1, 'bank' => 'Rekening iuran QA',
        ])->assertSessionHasNoErrors();
        $this->post('/admin/dues/families', ['name' => 'Keluarga QA'])->assertSessionHasNoErrors();
        $family = BillingFamily::sole();
        $first = AdminRecord::create(['section' => 'students', 'title' => 'Shinji QA', 'status' => 'active']);
        $second = AdminRecord::create(['section' => 'students', 'title' => 'Akbar QA', 'status' => 'active']);
        $this->get('/admin/dues/settings')->assertOk()->assertDontSee('Keluarga QA');
        foreach ([$first, $second] as $student) {
            $rule = $student->is($second)
                ? ['kind' => 'percent', 'value' => 100, 'reason' => 'Diskon saudara', 'from' => '2026-12', 'until' => '2027-02']
                : ['kind' => 'none'];
            $this->post('/admin/dues/adjustments/students', ['record_id' => $student->id, 'family_id' => $family->id] + $rule)->assertSessionHasNoErrors();
        }
        StudentDuesBilling::issueScheduled();
        StudentDuesBilling::issueScheduled();
        $bills = AdminRecord::where('section', 'dues')->get()->keyBy('student_id');
        $this->assertCount(2, $bills);
        $this->assertSame('2027-02-28', $bills[$second->id]->payload['period_end']);
        $this->assertSame('2026-12-10', $bills[$second->id]->payload['due_on']);
        $this->assertSame('waived', $bills[$second->id]->status);
        $this->assertSame('0.00', $bills[$second->id]->amount);
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);
        $this->post('/admin/dues/generate', ['month' => '2027-01', 'amount' => 100000])->assertSessionHasErrors('month');
        $this->post('/admin/dues/generate', ['month' => '2027-03', 'amount' => 160000])->assertSessionHasNoErrors();
        $later = AdminRecord::where('section', 'dues')->where('student_id', $second->id)->where('billing_month', '2027-03-01')->sole();
        $this->assertSame('160000.00', $later->amount);
        $this->assertSame('waived', $bills[$second->id]->refresh()->status);

        $url = '/admin/dues/'.$bills[$first->id]->id.'/group-payment';
        $this->get($url)->assertOk()->assertSee('Akbar QA');
        $payment = ['bills' => [$bills[$first->id]->id, $later->id], 'paid_on' => '2026-12-09', 'payment_method' => 'Tunai'];
        $this->post($url, $payment + ['amount_received' => 150000])->assertSessionHasErrors('amount_received');
        $this->post($url, $payment + ['amount_received' => 310000])->assertSessionHasNoErrors();
        $this->post($url, $payment + ['amount_received' => 310000])->assertSessionHasNoErrors();
        $this->assertSame('310000.00', AdminRecord::where('section', 'cashbook')->sole()->amount);
        $this->assertSame('paid', $later->refresh()->status);
        $this->assertSame('paid', $bills[$first->id]->refresh()->status);
    }

    public function test_kk_family_pays_once_per_period_and_both_portals_show_the_result(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $key = StudentFamily::key('0123456789012345');
        $makeStudent = fn ($name, $kk) => AdminRecord::create([
            'section' => 'students', 'title' => $name, 'status' => 'active', 'kk_key' => $kk,
        ]);
        $first = $makeStudent('Shinji QA', $key);
        $second = $makeStudent('Akbar QA', $key);
        $other = $makeStudent('Siswa QA', null);
        $firstCredentials = AdminStudentAccount::issueFor($first);
        AdminStudentAccount::issueFor($second);
        $firstAccount = $first->account()->sole();
        $secondAccount = $second->account()->sole();
        $firstAccount->update(['must_change_password' => false]);
        $secondAccount->update(['must_change_password' => false]);

        $this->actingAs($admin, 'web')->get('/admin/dues/settings?month=2026-12')->assertOk()->assertSee('value="50000"', false);
        $publish = ['month' => '2026-12', 'notice' => 'SPP Desember sudah tersedia untuk wali.'];
        $this->post('/admin/dues/generate', $publish)->assertSessionHasNoErrors();
        $this->get('/admin')->assertOk()->assertSee($publish['notice']);
        $this->get('/admin/dues?month=2026-12')->assertOk()
            ->assertViewHas('stats', fn ($stats) => (float) $stats['outstanding'] === 100000.0)
            ->assertSee('Nominal belum lunas');

        $this->put('/admin/dues/settings', [
            'amount' => 60000, 'start_month' => '2026-12', 'interval_months' => 1, 'issue_day' => 1, 'due_day' => 10,
        ])->assertSessionHasNoErrors();
        $this->post('/admin/dues/generate', ['month' => '2027-01'])->assertSessionHasNoErrors();

        $bill = fn ($student, $month = '2026-12-01') => StudentDuesBilling::bills()
            ->where('student_id', $student->id)->where('billing_month', $month)->sole();
        $firstDue = $bill($first);
        $secondDue = $bill($second);
        $this->assertSame('50000.00', $secondDue->amount);
        $this->assertSame('60000.00', $bill($first, '2027-01-01')->amount);

        $upload = fn () => ['payment_method' => 'Transfer Bank', 'receipt' => UploadedFile::fake()->create('bukti.pdf', 15, 'application/pdf')];
        $this->actingAs($secondAccount, 'student')->get('/portal?tab=pembayaran')->assertOk()->assertSee($publish['notice']);
        $this->post(route('portal.dues.receipt', $secondDue), $upload())->assertSessionHasNoErrors();
        $this->post('/login', [
            'login' => $firstCredentials['username'],
            'password' => $firstCredentials['password'],
        ])->assertRedirect('/portal');
        $this->get(route('portal.dues.receipt.show', $secondDue))->assertNotFound();
        $this->get('/portal?tab=pembayaran')->assertOk()
            ->assertSee('Bukti pembayaran keluarga sudah diunggah');
        $this->post(route('portal.dues.receipt', $firstDue), $upload())->assertSessionHasErrors('receipt');

        $payment = ['paid_on' => today('Asia/Jayapura')->toDateString()];
        $this->actingAs($admin, 'web')->post(route('admin.dues.pay', $secondDue), $payment + [
            'receipt_version' => hash('sha256', $secondDue->refresh()->payload['payment_receipt']),
        ])->assertSessionHasNoErrors();
        $this->post(route('admin.dues.pay', $firstDue), $payment + ['amount_received' => 50000])->assertSessionHasNoErrors();
        $this->assertSame('50000.00', AdminRecord::where('section', 'cashbook')->sole()->amount);
        $this->assertSame('paid', $firstDue->refresh()->status);
        $this->assertSame($secondDue->id, $firstDue->payload['covered_by_due_id']);
        $preview = route('admin.dues.receipt', ['id' => $firstDue->id, 'preview' => 1]);
        $this->get(route('admin.dues.history', $first))->assertOk()->assertSee($preview);
        $this->get($preview)->assertOk();
        $this->assertSame('unpaid', $bill($other)->status);
        $this->assertSame('unpaid', $bill($first, '2027-01-01')->status);

        $later = $makeStudent('Adik QA', $key);
        $this->post('/admin/dues/generate', $publish)->assertSessionHasNoErrors();
        $this->assertSame('paid', $bill($later)->status);
        $this->actingAs($firstAccount, 'student')->get('/portal?tab=pembayaran')->assertOk()
            ->assertSee('Dibayar bersama keluarga')->assertSee(route('portal.dues.receipt.show', $firstDue));
        $this->get(route('portal.dues.receipt.show', $firstDue))->assertOk();
        $this->get(route('portal.dues.receipt.show', $secondDue))->assertNotFound();
        $this->get(route('portal.dues.receipt.show', $bill($first, '2027-01-01')))->assertNotFound();
    }

    public function test_uploaded_proof_is_rejected_and_replaced_before_being_accepted(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $student = AdminRecord::create(['section' => 'students', 'title' => 'Siswa Bukti QA', 'status' => 'active']);
        AdminStudentAccount::issueFor($student);
        $account = $student->account()->sole();
        $account->update(['must_change_password' => false]);
        $bill = AdminRecord::create(['section' => 'dues', 'title' => $student->title, 'student_id' => $student->id, 'status' => 'unpaid', 'amount' => 150000, 'billing_month' => '2026-11-01']);
        $upload = fn () => ['payment_method' => 'Transfer Bank', 'receipt' => UploadedFile::fake()->image('bukti.png', 48, 48)];
        $path = '/portal/dues/'.$bill->id.'/receipt';
        $this->actingAs($account, 'student')->post($path, $upload())->assertSessionHasNoErrors();
        $pre = hash('sha256', $bill->refresh()->payload['payment_receipt']);
        $this->actingAs($admin, 'web')->get('/admin/dues?status=review')->assertOk()->assertViewHas('dues', fn ($dues) => $dues->total() === 1);
        $url = '/admin/dues/'.$bill->id;
        $this->get('/admin/dues?status=review')->assertSee('Validasi pembayaran')->assertSee('Buka bukti di tab baru');
        $this->get(route('admin.dues.receipt', ['id' => $bill->id, 'preview' => 1]))
            ->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'inline; filename=bukti-bayar-SPP-'.$bill->id.'.png');
        $this->post($url.'/reject', ['receipt_version' => $pre])->assertSessionHasErrors('reason');
        $this->post($url.'/reject', ['receipt_version' => $pre, 'reason' => 'Mutasi belum masuk'])->assertSessionHasNoErrors();
        $this->get('/admin/dues?status=review')->assertViewHas('dues', fn ($dues) => $dues->total() === 0);
        $this->actingAs($account, 'student')->get('/portal?tab=pembayaran')->assertSee('Pembayaran gagal')->assertSee('Mutasi belum masuk');
        $this->post($path, $upload())->assertSessionHasNoErrors();
        $next = hash('sha256', $bill->refresh()->payload['payment_receipt']);
        $payment = ['paid_on' => today('Asia/Jayapura')->toDateString()];
        $this->actingAs($admin, 'web')->post($url.'/pay', $payment + ['receipt_version' => $pre])->assertSessionHasErrors('receipt_version');
        $this->post($url.'/pay', $payment + ['receipt_version' => $next])->assertSessionHasNoErrors();
        $this->assertSame('paid', $bill->refresh()->status);
        $this->assertSame('accepted', $bill->receiptReviewStatus());
        $this->actingAs($account, 'student')->get('/portal?tab=pembayaran')
            ->assertOk()->assertSee(route('portal.dues.receipt.show', $bill));
        $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'inline; filename=bukti-bayar-SPP-'.$bill->id.'.png');
        $this->assertSame('150000.00', AdminRecord::where('section', 'cashbook')->sole()->amount);
    }

    public function test_monthly_roster_scheduled_publication_and_waiver_reason(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 09:00:00', 'Asia/Jayapura'));
        $admin = User::factory()->create(['is_admin' => true]);
        $student = AdminRecord::create(['section' => 'students', 'title' => 'Siswa Januari', 'status' => 'active', 'payload' => ['group' => 'U-12']]);
        $sibling = AdminRecord::create(['section' => 'students', 'title' => 'Siswa November', 'status' => 'active', 'payload' => ['group' => 'U-10']]);
        AdminStudentAccount::issueFor($student);
        $account = $student->account()->sole();
        $account->update(['must_change_password' => false]);
        $this->actingAs($admin, 'web')->get('/admin/dues?month=2027-01')->assertOk()
            ->assertSee('Siswa Januari')->assertSee('Siswa November')->assertSee('Tagihan belum terbit')
            ->assertViewHas('stats', fn ($stats) => $stats['unpaid'] === 2 && (float) $stats['outstanding'] === 0.0);
        $this->get('/admin/dues?month=2027-01&class=U-12&status=unpaid')->assertSee('Siswa Januari')->assertDontSee('Siswa November');

        $this->post(route('admin.dues.settings.publish'), [
            'month' => '2027-01', 'publish_on' => '2027-01-04', 'amount' => 50000,
            'cash' => 'Bayar tunai di lapangan.', 'bank' => 'Rekening QA', 'wallet' => 'E-wallet QA',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.dues', ['month' => '2027-01']));
        StudentDuesBilling::publishReady();
        $this->assertDatabaseMissing('records', ['section' => 'dues']);
        $this->actingAs($account, 'student')->get('/portal?tab=pembayaran')->assertDontSee(StudentDuesBilling::DEFAULT_NOTICE);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-04 00:02:00', 'Asia/Jayapura'));
        StudentDuesBilling::publishReady();
        StudentDuesBilling::publishReady();
        $this->assertSame(2, StudentDuesBilling::bills()->count());
        $this->assertDatabaseCount('dues_notices', 1);
        $this->get('/portal?tab=pembayaran')->assertSee(StudentDuesBilling::DEFAULT_NOTICE)->assertSee('Rekening QA');

        $path = route('admin.dues.waive', $student);
        $this->actingAs($admin, 'web')->post($path, ['month' => '2027-01', 'reason' => '  '])->assertSessionHasErrors('reason');
        $this->post($path, ['month' => '2027-01', 'reason' => 'Beasiswa Januari'])->assertSessionHasNoErrors();
        $this->get('/admin/dues?month=2027-01&status=paid')->assertOk()
            ->assertSee('SPP dibebaskan bersyarat')->assertDontSee('Siswa November')
            ->assertViewHas('stats', fn ($stats) => $stats['paid'] === 1 && $stats['unpaid'] === 1
                && (float) $stats['received'] === 0.0 && (float) $stats['outstanding'] === 50000.0);
        $this->get('/admin/dues?month=2027-02')->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['paid'] === 0 && $stats['unpaid'] === 2 && (float) $stats['outstanding'] === 0.0);
        $this->assertSame('unpaid', StudentDuesBilling::bills()->where('student_id', $sibling->id)->sole()->status);
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);
        $this->actingAs($account, 'student')->get('/portal?tab=pembayaran')->assertSee('Beasiswa Januari');
    }

    public function test_registration_waiver_carries_family_without_posting_income(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $family = BillingFamily::create(['name' => 'Keluarga QA']);
        $registration = AdminRecord::create([
            'section' => 'registrations', 'title' => 'Pendaftar QA', 'status' => 'waiting_payment', 'amount' => 250000,
            'payload' => ['group' => 'U-12', 'whatsapp' => '081234567890'],
        ]);
        $this->post('/admin/dues/adjustments/registrations', [
            'record_id' => $registration->id, 'family_id' => $family->id, 'kind' => 'percent', 'value' => 100, 'reason' => 'Potongan saudara',
        ])->assertSessionHasNoErrors();
        $this->assertSame('0.00', $registration->refresh()->amount);
        $this->post('/admin/registrations/'.$registration->id.'/verify', [
            'paid_at' => now('Asia/Jayapura')->format('Y-m-d\TH:i'), 'amount' => 0, 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame($family->id, AdminRecord::where('section', 'students')->sole()->payload['billing_family_id']);
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);
    }
}
