<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminStudentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_case_sensitive_student_username_without_resetting_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $student = AdminRecord::create(['section' => 'students', 'title' => 'Shinji Kimura', 'status' => 'active']);
        $other = AdminRecord::create(['section' => 'students', 'title' => 'Shinji Kimura', 'status' => 'active']);
        $first = AdminStudentAccount::issueFor($student);
        $second = AdminStudentAccount::issueFor($other);
        $this->assertStringStartsWith('Shinji.Kimura-', $first['username']);
        $this->assertNotSame($first['username'], $second['username']);
        $this->actingAs($admin, 'web')->get('/admin/students')->assertSee('Ganti username');
        $url = "/admin/students/{$student->id}/account/username";
        $this->put($url, ['username' => strtolower($second['username'])])->assertSessionHasErrors('username');
        $this->put($url, ['username' => 'Shinji.Kimura-Tim'])->assertSessionHasNoErrors();
        $this->from('/login')->post('/login', ['login' => 'shinji.kimura-tim', 'password' => $first['password']])->assertSessionHasErrors('login');
        $this->assertGuest('student');
        $this->post('/login', ['login' => $first['username'], 'password' => $first['password']])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'Shinji.Kimura-Tim', 'password' => $first['password']])->assertRedirect('/portal/password');
        $reissued = AdminStudentAccount::issueFor($student);
        $this->assertSame('Shinji.Kimura-Tim', $reissued['username']);
    }

    public function test_admin_must_assign_a_class_and_can_repair_existing_students(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/registrations')->assertOk()->assertSee('id="program_usia"', false)->assertSee('name="program_usia"', false);
        $this->get('/admin/students')->assertOk()->assertSee('id="create-group" name="group" required', false);
        $this->post('/admin/registrations', ['nama_siswa' => 'Pendaftar QA'])->assertSessionHasErrors('program_usia');
        $registration = AdminRecord::create(['section' => 'registrations', 'title' => 'Pendaftar QA', 'status' => 'waiting_payment']);
        $this->post("/admin/registrations/{$registration->id}/verify")->assertSessionHasErrors('group');
        $this->assertSame('waiting_payment', $registration->refresh()->status);

        $student = AdminRecord::create(['section' => 'students', 'title' => 'Siswa tanpa kelas', 'status' => 'active']);
        $fields = ['title' => $student->title, 'status' => 'active'];
        $this->get('/admin/students')->assertSee('Pilih kelas')->assertSee('id="edit-'.$student->id.'-group" name="group" required', false);
        $this->put("/admin/students/{$student->id}", $fields)->assertSessionHasErrors('group');
        $this->put("/admin/students/{$student->id}", $fields + ['group' => 'U-12'])->assertSessionHasNoErrors();
        $this->put("/admin/students/{$student->id}", $fields + ['group' => ''])->assertSessionHasErrors('group');
        $this->assertSame('U-12', $student->refresh()->payload['group']);
        $this->get('/admin/students?class=U-12')->assertSee($student->title);
    }

    public function test_admin_can_add_an_existing_student_and_issue_access_without_enrollment_payment(): void
    {
        Storage::fake('local');
        $url = '/admin/students/direct';
        $fields = ['title' => 'Siswa Lama QA', 'birth_date' => '2015-08-19', 'group' => 'U-12',
            'guardian_name' => 'Wali QA', 'whatsapp' => '+1 202 555 0100', 'nomor_kk' => '0123456789012345',
            'nik' => '1234567890123456', 'nama_ayah' => 'Ayah QA', 'nama_ibu' => 'Ibu QA', 'tempat_lahir' => 'Tidore',
            'alamat' => 'Alamat QA', 'hubungan_wali' => 'Ayah', 'asal_sekolah' => 'Sekolah QA', 'notes' => 'Tidak ada',
            'dokumen_kk' => UploadedFile::fake()->image('kk.png'), 'dokumen_akta' => UploadedFile::fake()->image('akta.png'),
        ];
        $this->actingAs(User::factory()->create())->post($url, $fields)->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/students')->assertOk()->assertSee('Tambah Siswa');
        $this->post($url, ['group' => 'U-99'] + $fields)->assertSessionHasErrors('group');
        $this->post($url, ['nomor_kk' => '123'] + $fields)->assertSessionHasErrors('nomor_kk');
        $this->post($url, array_diff_key($fields, ['dokumen_akta' => null, 'nama_ibu' => null]))
            ->assertSessionHasErrors(['dokumen_akta', 'nama_ibu']);

        $this->post($url, $fields)->assertRedirect(route('admin.index', ['section' => 'students', 'class' => 'U-12']))
            ->assertSessionHas('student_access');

        $student = AdminRecord::where('section', 'students')->sole();
        $this->assertSame(\App\Services\StudentFamily::key('0123456789012345'), $student->kk_key);
        $sealed = session('student_access');
        $access = \Illuminate\Support\Facades\Crypt::decrypt($sealed);
        $this->assertStringNotContainsString($access['password'], $sealed);
        $this->get('/admin/students?class=U-12')->assertOk()
            ->assertSee('Kirim akses via WhatsApp')->assertSee('https://wa.me/12025550100?text=')
            ->assertSee('data-finish-student-access', false)
            ->assertSee(rawurlencode('Login: '.route('login')))
            ->assertSee(rawurlencode('Username: '.$access['username']))
            ->assertSee(rawurlencode('Kata sandi sementara: '.$access['password']))
            ->assertDontSee('id="record-account"', false)->assertDontSee('Siswa aktif tanpa akun');
        $this->get('/admin/students?class=U-12')->assertDontSee($access['password']);
        $this->assertSame('active', $student->status);
        $this->assertSame('U-12', $student->payload['group']);
        $this->assertSame($admin->id, $student->payload['enrolled_by']);
        $this->assertTrue($student->account()->sole()->must_change_password);
        $this->assertTrue(Hash::check($access['password'], $student->account()->sole()->password));
        foreach (['registrations', 'dues'] as $section) {
            $this->assertDatabaseMissing('records', ['section' => $section]);
        }
        $this->post($url, $fields)->assertSessionHasErrors('nik');
        $this->post($url, ['nik' => '1234567890123457'] + $fields)->assertSessionHasErrors('title');
        $this->assertDatabaseCount('student_accounts', 1);
        $this->assertDatabaseCount('records', 1);
        $this->assertSame('Ibu QA', \Illuminate\Support\Facades\Crypt::decrypt($student->payload['identity_details'])['nama_ibu']);
        $this->put(route('admin.update', ['students', $student]), [
            'title' => $student->title, 'status' => 'active', 'nomor_kk' => '1123456789012345',
        ])->assertSessionHasNoErrors();
        $this->assertSame(\App\Services\StudentFamily::key('1123456789012345'), $student->refresh()->kk_key);
        $this->get(route('admin.students.details', $student))->assertOk()->assertSee('Sekolah QA')->assertSee('1123456789012345');
        $this->get(route('admin.students.documents', [$student, 'dokumen_akta']))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('admin.students.documents', [$student, 'dokumen_akta']))->assertForbidden();
    }

    public function test_pending_access_is_encrypted_and_removed_after_its_display_window(): void
    {
        $registration = AdminRecord::create(['section' => 'registrations', 'title' => 'Peserta QA', 'status' => 'waiting_payment']);
        $student = AdminRecord::create(['section' => 'students', 'title' => 'Siswa QA', 'status' => 'active',
            'payload' => ['registration_id' => $registration->id]]);
        $pending = AdminStudentAccount::issuePendingAccess($student);
        $registration->update(['payload' => $pending + ['verified_at' => now()->toIso8601String(), 'whatsapp' => '081234567890']]);
        $plain = \Illuminate\Support\Facades\Crypt::decryptString($pending['pending_access_password']);
        $stored = $student->account()->sole()->password;
        $this->assertNotSame($plain, $stored);
        $this->assertTrue(Hash::check($plain, $stored));

        $this->travel(25)->hours();
        $this->assertNull(AdminStudentAccount::pendingAccess($registration));
        AdminStudentAccount::purgeExpiredPendingAccess();
        $this->assertArrayNotHasKey('pending_access_password', $registration->refresh()->payload);
        $this->assertSame('waiting_payment', $registration->status);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.registrations.access', $registration))->assertSee('Buat kata sandi baru')->assertDontSee($plain);
    }

    public function test_students_cannot_be_created_directly_from_the_admin_directory(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post('/admin/students', ['title' => 'Belum dibayar', 'status' => 'active'])->assertStatus(405);
        $this->assertDatabaseMissing('records', ['section' => 'students']);
        $this->assertDatabaseCount('student_accounts', 0);
    }

    public function test_manual_reference_cannot_shadow_a_student_or_its_income_posting(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $registration = AdminRecord::create(['section' => 'registrations', 'title' => 'Siswa baru', 'status' => 'waiting_payment', 'payload' => ['group' => 'U-12']]);
        $reference = 'REG-'.$registration->id;
        $unrelatedStudent = AdminRecord::create(['section' => 'students', 'title' => 'Siswa berbeda', 'subtitle' => $reference, 'status' => 'active']);
        AdminRecord::create(['section' => 'cashbook', 'title' => 'Referensi manual', 'subtitle' => $reference, 'status' => 'expense', 'amount' => '100']);

        $this->actingAs($admin)->post("/admin/registrations/{$registration->id}/verify", [
            'paid_at' => now('Asia/Jayapura')->format('Y-m-d\TH:i'), 'amount' => '250000', 'confirmed' => '1',
        ])->assertSessionHasNoErrors();
        $student = AdminRecord::where('section', 'students')->where('payload->registration_id', $registration->id)->sole();
        $this->assertNotSame($unrelatedStudent->id, $student->id);
        $this->assertTrue($student->account()->exists());
        $this->assertFalse($unrelatedStudent->account()->exists());
        $income = AdminRecord::where('section', 'cashbook')->where('payload->registration_id', $registration->id)->sole();
        $this->assertSame('250000.00', $income->amount);
        $this->assertSame('income', $income->status);
    }

    public function test_receipt_is_private_and_verification_posts_confirmed_income_only_once(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-11-23 12:00:00', 'UTC'));
        $admin = User::factory()->create(['is_admin' => true]);
        $registration = AdminRecord::create(['section' => 'registrations', 'title' => 'Siswa Bukti Bayar', 'status' => 'waiting_payment', 'amount' => 250000, 'payload' => ['group' => 'U-12']]);
        $verify = "/admin/registrations/{$registration->id}/verify";
        $download = "/admin/registrations/{$registration->id}/receipt";
        $payment = ['paid_at' => '2026-11-23T21:00', 'amount' => '275000', 'confirmed' => '1'];
        $this->actingAs($admin)->post($verify, $payment + ['receipt' => UploadedFile::fake()->create('invalid.txt', 1, 'text/plain')])
            ->assertSessionHasErrors('receipt');
        $this->assertDatabaseCount('student_accounts', 0);
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);

        $this->post($verify, $payment + ['receipt' => UploadedFile::fake()->image('bukti.png')])->assertSessionHasNoErrors();
        $receipt = $registration->refresh()->payload['payment_receipt'];
        Storage::disk('local')->assertExists($receipt);
        $this->get($download)->assertDownload("bukti-bayar-REG-{$registration->id}.png");
        $this->post($verify, ['amount' => '555000'] + $payment + ['receipt' => UploadedFile::fake()->image('duplikat.png')])->assertSessionHasNoErrors();
        $this->assertSame([$receipt], Storage::disk('local')->allFiles('payment-receipts'));
        $entry = AdminRecord::where('section', 'cashbook')->sole();
        $this->assertSame('income', $entry->status);
        $this->assertSame('275000.00', $entry->amount);
        $this->assertSame('2026-11-23', $entry->date->toDateString());
        $this->get('/admin/cashbook?month=2026-11')->assertRedirect('/admin/dues?month=2026-11');
        $this->get('/admin/dues?month=2026-11')->assertOk()->assertViewHas('income', fn ($income) => (float) $income['REG'] === 275000.0);
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get($download)->assertForbidden();
    }

    public function test_expiry_blocks_late_confirmation_and_preserves_the_registration(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 12:00:00', 'UTC'));
        $admin = User::factory()->create(['is_admin' => true]);
        $record = AdminRecord::create([
            'section' => 'registrations', 'title' => 'Siswa QA', 'status' => 'waiting_payment',
            'payload' => ['group' => 'U-12', 'whatsapp' => '+1 202 555 0100'],
        ]);
        $record->forceFill(['created_at' => now()->subDays(7)])->save();

        $this->actingAs($admin)->post("/admin/registrations/{$record->id}/verify", [
            'paid_at' => now('Asia/Jayapura')->subHours(2)->format('Y-m-d\TH:i'), 'amount' => '250000', 'confirmed' => '1',
        ])->assertConflict();
        $this->actingAs($admin)->get('/admin/registrations?status=expired')->assertOk()->assertSee('Siswa QA');
        $this->assertSame('expired', $record->refresh()->status);
        $this->assertDatabaseCount('student_accounts', 0);
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);
    }

    public function test_timely_confirmation_issues_access_that_can_be_reset(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-11-23 12:00:00', 'UTC'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $profile = [
            'group' => 'U-12', 'whatsapp' => '+1 202 555 0100', 'birth_date' => '2015-08-19',
            'guardian_name' => 'Wali QA', 'notes' => 'Hubungi wali sebelum latihan.',
        ];
        $registrationPayload = [
            'nama_siswa' => 'Siswa QA', 'program_usia' => $profile['group'], 'no_whatsapp' => $profile['whatsapp'],
            'tanggal_lahir' => $profile['birth_date'], 'nama_wali' => $profile['guardian_name'], 'catatan' => $profile['notes'],
            'nik' => '3234567890123456', 'nomor_kk' => '3234567890123457', 'nama_ayah' => 'Ayah QA', 'nama_ibu' => 'Ibu QA',
            'tempat_lahir' => 'Tidore', 'alamat' => 'Jl. QA', 'hubungan_wali' => 'Ayah', 'asal_sekolah' => 'SD QA',
            'dokumen_kk' => UploadedFile::fake()->image('kk.png'), 'dokumen_akta' => UploadedFile::fake()->image('akta.png'),
        ];
        $this->post('/pendaftaran', ['tanggal_lahir' => '2027-01-01'] + $registrationPayload)
            ->assertSessionHasErrors('tanggal_lahir');
        $this->post('/pendaftaran', $registrationPayload)->assertSessionHasNoErrors();
        $record = AdminRecord::where('section', 'registrations')->sole();
        $record->forceFill(['created_at' => now()->subHours(167)])->save();
        $url = "/admin/registrations/{$record->id}/verify";
        $payment = [
            'paid_at' => now('Asia/Jayapura')->subHours(2)->format('Y-m-d\TH:i'), 'amount' => '250000', 'confirmed' => '1', 'payment_method' => 'cash',
        ];
        $settings = '/admin/registrations/payment-settings';
        $preview = "/admin/registrations/{$record->id}/payment-instructions";
        $this->get('/admin/registrations?status=new')->assertOk()->assertSee('Siapkan WhatsApp')->assertSee(url($preview));
        $this->get($preview)->assertOk()->assertSee('Belum diatur')->assertSee('Edit metode pembayaran')->assertDontSee('REG-');
        $this->get($settings.'?registration='.$record->id)->assertOk()->assertSee('nomor rekening')->assertSee('Simpan dan lihat pesan');
        $this->put($settings, [])->assertSessionHasErrors('cash');
        $this->put($settings, ['registration' => $record->id, 'cash' => 'Bayar di lapangan', 'bank' => 'BRI 12345 a.n. Timore', 'wallet' => 'DANA 081234567890'])
            ->assertRedirect($preview)->assertSessionHasNoErrors();
        $this->get($preview)->assertOk()->assertSee('Tandai sudah dikirim')->assertDontSee('REG-')
            ->assertSee('https://wa.me/12025550100?text=')->assertSee(rawurlencode('Bayar di lapangan'))
            ->assertSee(rawurlencode('BRI 12345 a.n. Timore'))->assertSee(rawurlencode('DANA 081234567890'));
        $this->post($url, $payment)->assertSessionHasErrors('status');
        $this->assertSame('new', $record->refresh()->status);
        $this->post("/admin/registrations/{$record->id}/instructions-sent")->assertSessionHasNoErrors();
        $this->assertSame('waiting_payment', $record->refresh()->status);
        $accessUrl = "/admin/registrations/{$record->id}/access";
        $this->from('/admin/registrations')->post($url, $payment)->assertRedirect($accessUrl);
        $account = AdminStudentAccount::sole();
        $this->assertSame('waiting_payment', $record->refresh()->status);
        $this->travel(2)->hours();
        AdminRecord::expireRegistrations();
        $this->assertSame('waiting_payment', $record->refresh()->status);
        $encrypted = $record->payload['pending_access_password'];
        $password = \Illuminate\Support\Facades\Crypt::decryptString($encrypted);
        $this->assertTrue(Hash::check($password, $account->password));
        $this->assertSame('cash', $record->payload['payment_method']);
        $student = AdminRecord::findOrFail($account->student_id);
        foreach ($profile as $key => $value) $this->assertSame($value, $student->payload[$key]);

        $message = "Halo, pembayaran pendaftaran Timore Soccer School untuk Siswa QA sudah dikonfirmasi.\n\n"
            ."Silakan masuk ke portal siswa dengan akses berikut.\nLogin: ".route('login')."\nUsername: {$account->username}\nKata sandi sementara: {$password}\n\n"
            .'Setelah masuk, buat kata sandi baru untuk membuka Portal Siswa. Terima kasih!';
        $this->get('/admin/registrations?status=waiting_payment')->assertSee('Kirim akses portal')->assertSee('Pembayaran terverifikasi')->assertDontSee($password);
        $this->get($accessUrl)->assertOk()->assertSee('Buka WhatsApp')->assertSee('https://wa.me/12025550100?text='.rawurlencode($message))
            ->assertSee($password)->assertDontSee('Salin pesan')->assertHeader('Cache-Control', 'no-store, private');
        $this->get($accessUrl)->assertSee($password);
        $this->post($accessUrl.'/sent')->assertSessionHasErrors('access');
        $this->put("/admin/registrations/{$record->id}", ['title' => $record->title, 'whatsapp' => '081234567890'])->assertSessionHasNoErrors();
        $this->post($accessUrl.'/sent', ['access_version' => hash('sha256', $encrypted.'|12025550100|'.$account->username)])->assertSessionHasErrors('access');
        $this->get($accessUrl)->assertSee('https://wa.me/6281234567890?text=');
        $this->post($accessUrl.'/sent', ['access_version' => hash('sha256', $encrypted.'|6281234567890|'.$account->username)])->assertSessionHasNoErrors();
        $this->assertSame('active', $record->refresh()->status);
        $this->assertArrayNotHasKey('pending_access_password', $record->payload);
        $this->get($accessUrl)->assertNotFound();
        $this->get('/admin/students?q='.$account->username)->assertSee($account->username)
            ->assertSee('19 Agustus 2015')->assertSee('Wali QA')->assertSee('Hubungi wali sebelum latihan.')
            ->assertDontSee($password);
        $this->put("/admin/students/{$student->id}", [
            'title' => $student->title, 'status' => 'active', 'guardian_name' => 'Wali QA diperbarui', 'whatsapp' => '+1 202 555 0101',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Wali QA diperbarui', $student->refresh()->payload['guardian_name']);
        $this->assertSame('+1 202 555 0101', $student->payload['whatsapp']);
        $this->assertSame('2015-08-19', $student->payload['birth_date']);

        $this->from('/admin/students')->post("/admin/students/{$account->student_id}/account/reset")
            ->assertRedirect('/admin/students')->assertSessionHas('student_access');
        $this->assertFalse(Hash::check($password, $account->refresh()->password));
        $this->assertTrue(Hash::check(\Illuminate\Support\Facades\Crypt::decrypt(session('student_access'))['password'], $account->password));
        $this->assertDatabaseCount('student_accounts', 1);
    }

    public function test_admin_can_reset_forgotten_student_password_without_knowing_old_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $student = AdminRecord::create([
            'section' => 'students', 'title' => 'Aca Lupa Sandi', 'status' => 'active',
            'payload' => ['group' => 'U-8', 'whatsapp' => '081234567890'],
        ]);
        $initial = AdminStudentAccount::issueFor($student);
        $account = $student->account()->sole();
        $account->update(['must_change_password' => false]);

        $this->actingAs($admin, 'web')
            ->from('/admin/students')
            ->post("/admin/students/{$student->id}/account/reset")
            ->assertRedirect('/admin/students')
            ->assertSessionHas('student_access');

        $access = \Illuminate\Support\Facades\Crypt::decrypt(session('student_access'));
        $this->assertTrue($access['is_reset']);
        $this->assertNotSame($initial['password'], $access['password']);
        $this->assertTrue($account->fresh()->must_change_password);
        $this->assertTrue(Hash::check($access['password'], $account->fresh()->password));

        $this->actingAs($admin, 'web')->get('/admin/students')->assertOk()
            ->assertSee('Kata sandi sementara siap dibagikan')
            ->assertSee('https://wa.me/6281234567890?text=')
            ->assertSee($access['password']);

        // One-time display: disappears on next page load.
        $this->actingAs($admin, 'web')->get('/admin/students')->assertOk()
            ->assertDontSee($access['password']);

        // Student logs in with temporary password and is forced to create a new private password.
        $this->post('/admin/logout');
        $this->post('/login', ['login' => $access['username'], 'password' => $access['password']])
            ->assertRedirect('/portal/password');
    }
}
