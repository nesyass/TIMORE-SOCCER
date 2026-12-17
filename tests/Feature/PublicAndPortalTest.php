<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicAndPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_resetting_a_student_password_revokes_an_existing_portal_session(): void
    {
        $student = AdminRecord::create(['section' => 'students', 'title' => 'Siswa QA', 'status' => 'active']);
        AdminStudentAccount::issueFor($student);
        $account = $student->account()->sole();
        $account->update(['must_change_password' => false]);

        $this->actingAs($account, 'student')->get('/portal')->assertOk();
        $replacement = AdminStudentAccount::issueFor($student);

        $this->actingAs($account->fresh(), 'student')->get('/portal')->assertRedirect('/login');
        $this->assertGuest('student');
        $this->post('/login', [
            'login' => $replacement['username'],
            'password' => $replacement['password'],
        ])->assertRedirect('/portal/password');
    }

    private function registrationIdentity(): array
    {
        return [
            'nik' => '0000000000000001', 'nomor_kk' => '0000000000000002',
            'tempat_lahir' => 'Tidore', 'alamat' => 'Alamat uji',
            'nama_ayah' => 'Nama Ayah QA', 'nama_ibu' => 'Nama Ibu QA', 'hubungan_wali' => 'Ibu',
            'asal_sekolah' => 'Sekolah QA', 'catatan' => 'Tidak ada',
            'dokumen_kk' => UploadedFile::fake()->create('kk.pdf', 20, 'application/pdf'),
            'dokumen_akta' => UploadedFile::fake()->create('akta.pdf', 20, 'application/pdf'),
        ];
    }

    public function test_public_registration_detects_an_existing_family(): void
    {
        Storage::fake('local');
        AdminRecord::create(['section' => 'students', 'title' => 'Kakak', 'status' => 'active',
            'kk_key' => \App\Services\StudentFamily::key('0000000000000002')]);
        $this->post('/pendaftaran', [
            'nama_siswa' => 'Adik', 'tanggal_lahir' => '2015-05-10', 'program_usia' => 'U-12',
            'nama_wali' => 'Wali', 'no_whatsapp' => '081234567890', 'catatan' => 'Tidak ada',
        ] + $this->registrationIdentity())->assertSessionHasNoErrors();
        $registration = AdminRecord::where('section', 'registrations')->sole();
        $this->assertSame('0.00', $registration->amount);
        $this->assertNotNull(data_get($registration->payload, 'family_registration_waiver'));
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.registrations.payment-instructions', $registration))->assertOk()
            ->assertSee('Biaya pendaftaran dibebaskan')->assertSee('SPP mengikuti tagihan keluarga');
        $this->get('/admin/registrations')->assertOk()->assertSee('Konfirmasi pendaftaran')->assertDontSee('Siapkan WhatsApp');
        $path = route('admin.registrations.verify', $registration);
        $this->post($path, ['confirmed' => 1, 'amount' => 100000])->assertSessionHasErrors('amount');
        $this->post($path, ['confirmed' => 1])->assertRedirect(route('admin.registrations.access', $registration));
        $this->post($path, ['confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertSame('waiting_payment', $registration->refresh()->status);
        $this->assertSame('0.00', $registration->amount);
        $this->assertTrue(AdminRecord::where('section', 'students')->where('title', 'Adik')->sole()->account()->exists());
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);
    }

    public function test_public_home_displays_published_content_only_and_handles_registration(): void
    {
        Storage::fake('local');
        AdminRecord::create(['section' => 'schedules', 'title' => 'Latihan Rutin U-12', 'subtitle' => 'Sabtu 08.00', 'status' => 'active']);
        AdminRecord::create(['section' => 'events', 'title' => 'Event Tersembunyi', 'status' => 'published', 'date' => '2027-01-09']);
        AdminRecord::create(['section' => 'tournaments', 'title' => 'Turnamen Terbit', 'status' => 'published', 'date' => '2027-01-10']);
        AdminRecord::create(['section' => 'tournaments', 'title' => 'Turnamen Draf Rahasia', 'status' => 'archived', 'date' => '2027-01-11']);
        AdminRecord::create([
            'section' => 'coaches',
            'title' => 'Coach Terbit',
            'subtitle' => 'Pelatih Teknik',
            'status' => 'active',
            'payload' => [
                'content' => [
                    'visibility' => 'published',
                    'birth_place' => 'Tidore',
                    'birth_date' => '1986-01-01',
                    'career' => [['role' => 'Persiter Ternate']],
                ],
            ],
        ]);
        AdminRecord::create(['section' => 'coaches', 'title' => 'Coach Draf', 'status' => 'active', 'payload' => ['content' => ['visibility' => 'archived']]]);
        AdminRecord::create(['section' => 'achievements', 'title' => 'Juara 1 Nasional', 'status' => 'published']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Latihan Rutin U-12')
            ->assertDontSee('Event Tersembunyi')
            ->assertSee('Turnamen Terbit')
            ->assertDontSee('HUBUNGI SEKRETARIAT TURNAMEN')
            ->assertDontSee('KONSULTASI PENEMPATAN')
            ->assertDontSee('KONSULTASIKAN PILIHAN KELAS LATIHAN')
            ->assertDontSee('Konsultasi perkembangan')
            ->assertDontSee('Turnamen Draf Rahasia')
            ->assertSee('Coach Terbit')
            ->assertSee('Tidore, 01 Januari 1986')
            ->assertSee('Pengalaman bermain')
            ->assertSee('Persiter Ternate')
            ->assertDontSee('Coach Draf')
            ->assertSee('Juara 1 Nasional')
            ->assertSee('Jl. Kemakmuran No. 869 Tidore')
            ->assertSee('&#64;timoresoccerschool', false)
            ->assertDontSee('PROGRAM PELATIHAN')
            ->assertDontSee('Kode Etik Atlet')
            ->assertDontSee('FREE TRIAL')
            ->assertDontSee('JENIS PENDAFTARAN');

        $this->post('/pendaftaran', [
            'nama_siswa' => 'Budi Santoso Junior',
            'tanggal_lahir' => '2015-05-10',
            'program_usia' => 'U-12',
            'nama_wali' => 'Budi Santoso',
            'no_whatsapp' => '081234567890',
            'catatan' => 'Pernah ikut SSB lokal',
        ] + $this->registrationIdentity())->assertRedirect(route('public.registrations.create'))->assertSessionHas('success');

        $registration = AdminRecord::where('section', 'registrations')->where('title', 'Budi Santoso Junior')->sole();
        $this->assertSame('new', $registration->status);
        $this->assertSame('100000.00', $registration->amount);
        $this->assertSame('U-12', $registration->payload['group']);
        $this->assertSame('Budi Santoso', $registration->payload['guardian_name']);
        $this->assertStringNotContainsString('0000000000000001', json_encode($registration->payload));
        $documentUrl = "/admin/registrations/{$registration->id}/documents/dokumen_kk";
        $details = "/admin/registrations/{$registration->id}/details";
        $this->get($documentUrl)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($documentUrl)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get($details)->assertOk()->assertSee('0000000000000001')->assertSee('Nama Ibu QA');
        $this->get($documentUrl)->assertDownload('dokumen-kk.pdf');
        $this->get("/admin/registrations/{$registration->id}/documents/dokumen_ijazah")->assertNotFound();
    }

    public function test_enrolled_address_is_shared_with_the_portal_and_student_details_without_changing_original_application(): void
    {
        $identity = \Illuminate\Support\Facades\Crypt::encrypt(['alamat' => 'Alamat pendaftaran QA', 'nik' => '0000000000000009']);
        $registration = AdminRecord::create(['section' => 'registrations', 'title' => 'Profil QA', 'status' => 'active',
            'payload' => ['identity_details' => $identity]]);
        $student = AdminRecord::create(['section' => 'students', 'title' => 'Profil QA', 'status' => 'active',
            'payload' => ['registration_id' => $registration->id, 'group' => 'U-10']]);
        AdminStudentAccount::issueFor($student);
        $account = $student->account()->sole();
        $account->update(['must_change_password' => false]);
        $this->actingAs($account, 'student')->get('/portal?tab=profil')->assertOk()
            ->assertSee('Alamat pendaftaran QA')->assertDontSee('0000000000000009');
        $this->post('/portal/profile', ['whatsapp' => '0812----'])->assertSessionHasErrors('whatsapp');
        $this->post('/portal/profile', ['address' => 'Domisili baru QA'])->assertSessionHas('success');
        $this->get('/portal?tab=profil')->assertSee('Domisili baru QA')->assertDontSee('Alamat pendaftaran QA');
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web')
            ->get(route('admin.students.details', $student))->assertOk()->assertSee('Domisili baru QA');
        $this->assertSame($identity, $registration->fresh()->payload['identity_details']);
    }

    public function test_public_collections_limit_previews_and_keep_order_across_pages(): void
    {
        $awards = collect(range(1, 10))->map(fn ($n) => AdminRecord::create([
            'section' => 'achievements', 'status' => 'published', 'title' => 'Piala '.$n,
            'date' => '2026-01-'.sprintf('%02d', $n),
        ]));
        $awards->first()->forceFill(['updated_at' => now()->addMinute()])->save();
        foreach (['cancelled', 'finished', 'upcoming', 'ongoing'] as $status) {
            AdminRecord::create(['section' => 'tournaments', 'title' => $status, 'status' => 'published',
                'payload' => ['content' => ['event_status' => $status]]]);
        }
        $this->get('/')->assertOk()
            ->assertViewHas('achievements', fn ($items) => $items->count() === 3 && $items->first()->is($awards->first()))
            ->assertViewHas('stats', fn ($stats) => $stats['achievements'] === 10)
            ->assertViewHas('tournaments', fn ($items) => $items->pluck('title')->all() === ['ongoing', 'upcoming', 'finished']);
        $this->get('/prestasi')->assertOk()->assertSee('Berikutnya')
            ->assertViewHas('achievements', fn ($items) => $items->count() === 9 && $items->first()->is($awards->first()));
        $this->get('/prestasi?page=2')->assertOk()->assertSee('Sebelumnya')
            ->assertViewHas('achievements', fn ($items) => $items->count() === 1 && $items->first()->is($awards[1]));
        $this->get('/turnamen')->assertOk()->assertViewHas('tournaments',
            fn ($items) => $items->pluck('title')->all() === ['ongoing', 'upcoming', 'finished', 'cancelled']);
        $this->get('/jadwal')->assertOk();
        $this->get('/pelatih')->assertOk();
    }

    public function test_public_training_days_cover_sessions_beyond_the_six_home_cards(): void
    {
        foreach (range(1, 7) as $day) {
            AdminRecord::create(['section' => 'schedules', 'title' => 'Sesi '.$day, 'status' => 'active',
                'date' => '2026-12-0'.$day, 'payload' => ['group' => 'U-10', 'start_time' => '15:00']]);
        }
        $this->get('/')->assertOk()->assertViewHas('schedules', fn ($rows) => $rows->count() === 6)
            ->assertViewHas('stats', fn ($stats) => $stats['training_days']->count() === 7);
    }

    public function test_private_portal_refresh_tracks_family_dues_and_personal_attendance_only(): void
    {
        $url = route('portal.live-version');
        $this->getJson($url)->assertUnauthorized();
        $key = \App\Services\StudentFamily::key('0000000000000002');
        $make = fn ($name, $family) => AdminRecord::create(['section' => 'students', 'status' => 'active',
            'title' => $name, 'kk_key' => $family, 'payload' => ['group' => 'U-10']]);
        $student = $make('Satu', $key);
        $sibling = $make('Dua', $key);
        $other = $make('Tiga', null);
        AdminStudentAccount::issueFor($student);
        $account = $student->account()->sole();
        $this->actingAs($account, 'student')->getJson($url)->assertForbidden();
        $account->update(['must_change_password' => false]);
        $this->actingAs($account, 'student')->get('/portal')->assertOk()
            ->assertSee(\Illuminate\Support\Js::from($url)->toHtml(), false);
        $version = fn () => $this->getJson($url)->assertOk()->assertJsonCount(1)->json('version');
        $initial = $version();
        $bill = fn ($owner) => AdminRecord::create(['section' => 'dues', 'student_id' => $owner->id,
            'billing_month' => '2026-11-01', 'amount' => 50000, 'title' => 'SPP', 'status' => 'unpaid']);
        $bill($other);
        $attendance = ['section' => 'attendances', 'date' => '2026-11-02', 'title' => 'Sesi pagi', 'status' => 'present'];
        AdminRecord::create($attendance + ['student_id' => $sibling->id]);
        $this->assertSame($initial, $version());
        $due = $bill($sibling);
        $this->assertNotSame($initial, $pending = $version());
        $due->update(['status' => 'paid']);
        $this->assertNotSame($pending, $paid = $version());
        $mark = AdminRecord::create($attendance + ['student_id' => $student->id]);
        $this->assertNotSame($paid, $present = $version());
        $mark->update(['status' => 'sick']);
        $this->assertNotSame($present, $version());
    }

    public function test_public_schedule_shows_admin_slot_and_holiday(): void
    {
        $schedule = AdminRecord::create([
            'section' => 'schedules', 'title' => 'Latihan U12', 'status' => 'active', 'date' => now('Asia/Jayapura')->addDay()->toDateString(),
            'payload' => ['group' => 'U-12', 'start_time' => '15:00', 'end_time' => '17:00', 'location' => 'Lapangan Kie Raha'],
        ]);
        $schedule->scheduleHolidays()->create(['session_date' => now('Asia/Jayapura')->addDays(2)->toDateString(), 'reason' => 'Lapangan dipakai upacara']);

        $this->get('/')->assertOk()
            ->assertSee('15.00–17.00 WIT')
            ->assertSee('Lapangan Kie Raha')
            ->assertSee('Lapangan dipakai upacara')
            ->assertDontSee('Lihat Profil Lengkap');
        $this->get('/pelatih/1')->assertNotFound();
    }

    public function test_registration_confirms_submission_and_asks_applicant_to_wait(): void
    {
        Storage::fake('local');
        $form = [
            'nama_siswa' => 'Raka Pratama', 'tanggal_lahir' => '2015-05-10', 'program_usia' => 'U-12',
            'nama_wali' => 'Ibu Sari', 'no_whatsapp' => '081234567890',
        ];

        $this->post('/pendaftaran', $form)->assertSessionHasErrors([
            'nik', 'nomor_kk', 'nama_ayah', 'nama_ibu', 'asal_sekolah', 'dokumen_kk', 'dokumen_akta',
        ]);
        $response = $this->post('/pendaftaran', $form + $this->registrationIdentity())->assertRedirect(route('public.registrations.create'));
        $this->followRedirects($response)->assertOk()
            ->assertSee('Informasi selanjutnya akan dikirim ke nomor WhatsApp yang didaftarkan.')
            ->assertDontSee('LANJUT VIA WHATSAPP')->assertDontSee('Salin pesan')
            ->assertDontSee('REG-');
        $this->post('/pendaftaran', [...$form, 'no_whatsapp' => '0812----'] + $this->registrationIdentity())
            ->assertSessionHasErrors('no_whatsapp')->assertSessionMissing('_old_input.nik')->assertSessionMissing('_old_input.nomor_kk');

        $this->assertSame('6281234567890', \App\Services\WhatsAppClickToChat::normalize('+62 812-3456-7890'));
        $this->assertSame('6281234567890', \App\Services\WhatsAppClickToChat::normalize('81234567890'));
        $this->assertSame('819012345678', \App\Services\WhatsAppClickToChat::normalize('+81 90 1234 5678'));
        $this->assertSame('6281234567890', \App\Services\WhatsAppClickToChat::normalize('0062 812 3456 7890'));
        $this->assertNull(\App\Services\WhatsAppClickToChat::normalize('12345'));
    }

    public function test_registration_lives_on_its_own_page_and_home_links_to_it(): void
    {
        $formUrl = route('public.registrations.create');
        $classes = \App\Models\AdminStudentClass::activeOptions();
        $this->assertArrayHasKey('U-12', $classes);

        // Beranda tidak lagi memuat form, tetapi tombol dan footer mengarah ke halaman pendaftaran.
        $this->get('/')->assertOk()
            ->assertDontSee('id="registrationForm"', false)
            ->assertDontSee(route('public.registrations.store'), false)
            ->assertDontSee('daftar-siswa.html')
            ->assertDontSee('preview-token')
            ->assertSee('href="'.$formUrl.'"', false)
            ->assertSee('href="'.route('login').'"', false);

        // Halaman pendaftaran memakai form asli: CSRF, unggah dokumen, dan kelas dari admin.
        $page = $this->get($formUrl)->assertOk()
            ->assertSee('action="'.route('public.registrations.store').'"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('preview-token')
            ->assertDontSee('Mode pratinjau')
            ->assertSee('data-live="program-options"', false)
            ->assertSee(\Illuminate\Support\Js::from(route('public.live-version'))->toHtml(), false);
        foreach (['nama_siswa', 'tanggal_lahir', 'program_usia', 'nama_wali', 'no_whatsapp', 'nik', 'nomor_kk', 'tempat_lahir',
            'asal_sekolah', 'nama_ayah', 'nama_ibu', 'hubungan_wali', 'alamat', 'dokumen_kk', 'dokumen_akta', 'dokumen_ijazah', 'catatan'] as $field) {
            $page->assertSee('name="'.$field.'"', false);
        }
        foreach ($classes as $code => $label) {
            $page->assertSee('<option value="'.$code.'"', false);
        }

        // Kelas yang diarsipkan admin tidak bisa dipilih lagi.
        \App\Models\AdminStudentClass::whereNull('archived_at')->get()
            ->first(fn ($class) => $class->code() === 'U-12')->update(['archived_at' => now()]);
        $this->get($formUrl)->assertOk()->assertDontSee('<option value="U-12"', false);

        // ?kelas=U-12 memilih kelas itu lebih dulu; nilai asing diabaikan.
        $other = array_key_first(\App\Models\AdminStudentClass::activeOptions());
        $this->get(route('public.registrations.create', ['kelas' => $other]))
            ->assertSee('<option value="'.$other.'" selected', false);
        $this->get(route('public.registrations.create', ['kelas' => '<script>']))->assertOk()
            ->assertDontSee('selected>Kelas', false);

        // Tautan lama dari desain statis tetap sampai ke halaman yang benar.
        $this->get('/daftar-siswa.html')->assertRedirect('/daftar-siswa');
    }

    public function test_registration_errors_return_to_registration_page_without_sensitive_input(): void
    {
        Storage::fake('local');
        $formUrl = route('public.registrations.create');
        $this->get($formUrl);

        $response = $this->from($formUrl)->post('/pendaftaran', [
            'nama_siswa' => 'Anak Uji', 'tanggal_lahir' => '2015-05-10', 'program_usia' => 'U-12',
            'nama_wali' => 'Wali Uji', 'no_whatsapp' => '081234567890', 'nik' => '123',
        ])->assertRedirect($formUrl)->assertSessionHasErrors(['nik', 'dokumen_kk']);

        $this->followRedirects($response)->assertOk()
            ->assertSee('Periksa kembali data pendaftaran Anda')
            ->assertSee('Isi tempat lahir.')
            ->assertSee('Pilih hubungan kontak WhatsApp dengan siswa.')
            ->assertDontSee('field is required')
            ->assertSee('value="Anak Uji"', false)
            ->assertDontSee('value="123"', false);

        // Pesan untuk isian yang terlalu panjang atau pilihan asing juga berbahasa Indonesia.
        $this->from($formUrl)->post('/pendaftaran', [
            'nama_siswa' => str_repeat('a', 300), 'hubungan_wali' => 'Tetangga', 'program_usia' => 'U-99',
        ])->assertSessionHasErrors([
            'nama_siswa' => 'Nama lengkap siswa terlalu panjang (maksimal 255 karakter).',
            'hubungan_wali' => 'Pilih hubungan kontak WhatsApp dengan siswa yang tersedia.',
            'program_usia' => 'Pilih kelas usia yang tersedia.',
        ]);
        $this->assertSame(0, AdminRecord::where('section', 'registrations')->count());
    }

    public function test_live_version_changes_when_admin_data_changes(): void
    {
        $version = fn () => $this->getJson('/live/version')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('version');

        $first = $version();
        $this->assertSame($first, $version());
        AdminRecord::create(['section' => 'registrations', 'title' => 'Pendaftar privat', 'status' => 'waiting_payment']);
        $this->assertSame($first, $version());

        $schedule = AdminRecord::create(['section' => 'schedules', 'title' => 'Latihan U12', 'status' => 'active', 'payload' => ['group' => 'U-12']]);
        $afterCreate = $version();
        $this->assertNotSame($first, $afterCreate);

        $schedule->scheduleHolidays()->create(['session_date' => now('Asia/Jayapura')->addDay()->toDateString(), 'reason' => 'Hujan']);
        $afterHoliday = $version();
        $this->assertNotSame($afterCreate, $afterHoliday);

        $schedule->scheduleHolidays()->delete();
        $this->assertNotSame($afterHoliday, $version());

        $this->get('/')->assertOk()
            ->assertSee('data-live="jadwal-latihan"', false)
            ->assertSee(\Illuminate\Support\Js::from(route('public.live-version'))->toHtml(), false);
    }

    public function test_public_media_endpoint_only_serves_published_covers(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post('/admin/tournaments', [
            'title' => 'Turnamen Terbit',
            'status' => 'published',
            'content' => ['categories' => ['U-10'], 'entry_fee' => '250000'],
            'cover' => UploadedFile::fake()->image('event.jpg'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/admin/tournaments', [
            'title' => 'Turnamen Draf',
            'status' => 'archived',
            'content' => ['categories' => ['U-10'], 'entry_fee' => '250000'],
            'cover' => UploadedFile::fake()->image('draft.jpg'),
        ])->assertSessionHasNoErrors();

        auth('web')->logout();

        $published = AdminRecord::where('title', 'Turnamen Terbit')->sole();
        $draft = AdminRecord::where('title', 'Turnamen Draf')->sole();

        $url = "/media/tournaments/{$published->id}";
        $image = $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('ETag')->assertHeaderMissing('Set-Cookie');
        $headers = ['If-None-Match' => $image->headers->get('ETag')];
        $this->get($url, $headers)->assertStatus(304);
        $published->update(['payload' => [...$published->payload, 'cover' => $draft->payload['cover']]]);
        $this->get($url, $headers)->assertOk();
        $published->update(['status' => 'archived']);
        $this->get($url, $headers)->assertNotFound();
        $this->get("/media/tournaments/{$draft->id}")->assertNotFound();
    }

    public function test_student_portal_login_isolation_and_password_update(): void
    {
        $this->get('/portal')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('placeholder="Username atau email"', false)
            ->assertDontSee('Masuk sebagai Administrator')->assertDontSee('Kembali ke');

        $student = AdminRecord::create([
            'section' => 'students',
            'title' => 'Rafi Portal',
            'status' => 'active',
            'payload' => ['group' => 'U-12', 'whatsapp' => '+628123456789'],
        ]);
        $otherStudent = AdminRecord::create([
            'section' => 'students',
            'title' => 'Siswa Lain',
            'status' => 'active',
        ]);

        AdminRecord::create([
            'section' => 'dues',
            'student_id' => $student->id,
            'billing_month' => '2026-12-01',
            'title' => 'Rafi Portal',
            'status' => 'unpaid',
            'amount' => 150000,
        ]);
        AdminRecord::create([
            'section' => 'dues',
            'student_id' => $otherStudent->id,
            'billing_month' => '2026-12-01',
            'title' => 'Siswa Lain',
            'status' => 'unpaid',
            'amount' => 999000,
        ]);

        $issued = AdminStudentAccount::issueFor($student);

        $this->post('/login', [
            'login' => $issued['username'],
            'password' => $issued['password'],
        ])->assertRedirect('/portal/password');
        $this->get('/portal/password')->assertOk()
            ->assertSee('Buat kata sandi baru')->assertDontSee('Pembayaran Bulanan');
        foreach (['/portal', '/portal?tab=pembayaran', '/portal/photo', '/portal/dues/1/receipt'] as $path) {
            $this->get($path)->assertRedirect('/portal/password');
        }
        $this->post('/portal/profile')->assertRedirect('/portal/password');
        $this->postJson('/portal/dues/1/receipt')->assertForbidden();
        $this->from('/portal/password')->post('/portal/password', [
            'password' => $issued['password'],
            'password_confirmation' => $issued['password'],
        ])->assertSessionHasErrors('password');
        $this->post('/portal/password', [
            'password' => 'NewStudentPass123!',
            'password_confirmation' => 'NewStudentPass123!',
        ])->assertRedirect('/portal');

        $this->get('/portal')
            ->assertOk()
            ->assertSee('Rafi Portal')
            ->assertSee($issued['username'])
            ->assertSee('150.000')
            ->assertDontSee('KANAL RESMI')
            ->assertDontSee('999.000');

        // Student session must not grant admin access.
        $this->get('/admin')->assertForbidden();

        // Logged-in student can update password directly without re-entering the old password,
        // but reusing the exact same password is still rejected.
        $this->post('/portal/password', [
            'password' => 'NewStudentPass123!',
            'password_confirmation' => 'NewStudentPass123!',
        ])->assertSessionHasErrors('password');

        $this->post('/portal/password', [
            'password' => 'SecondStudentPass123!',
            'password_confirmation' => 'SecondStudentPass123!',
        ])->assertRedirect(route('portal.index', ['tab' => 'profil']))->assertSessionHasNoErrors();

        $account = AdminStudentAccount::where('student_id', $student->id)->sole();
        $this->assertFalse($account->must_change_password);
        $this->assertTrue(Hash::check('SecondStudentPass123!', $account->password));
        $this->get('/portal')->assertOk();

        // Inactive student cannot access portal.
        $student->update(['status' => 'inactive']);
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_public_tournament_detail_and_team_registration(): void
    {
        $draft = AdminRecord::create(['section' => 'tournaments', 'title' => 'Turnamen Draf', 'status' => 'archived']);
        $this->get("/turnamen/{$draft->id}")->assertNotFound();

        $tournament = AdminRecord::create([
            'section' => 'tournaments',
            'title' => 'Timore Youth Championship 2026',
            'subtitle' => 'Stadion Gelora Timore Mas',
            'status' => 'published',
            'date' => now('Asia/Jayapura')->addDays(20)->toDateString(),
            'payload' => [
                'content' => [
                    'summary' => 'Kompetisi usia muda resmi Timore Soccer School.',
                    'opens_on' => now('Asia/Jayapura')->subDay()->toDateString(),
                    'closes_on' => now('Asia/Jayapura')->addDays(10)->toDateString(),
                    'categories' => 'U-10, U-12',
                    'entry_fee' => '250000',
                    'event_status' => 'ongoing',
                ],
            ],
        ]);

        $upcoming = AdminRecord::create([
            'section' => 'tournaments', 'title' => 'Turnamen Akan Datang', 'status' => 'published',
            'date' => now('Asia/Jayapura')->addDays(30)->toDateString(),
            'payload' => ['content' => ['categories' => 'U-10', 'entry_fee' => '250000', 'event_status' => 'upcoming']],
        ]);
        $this->get("/turnamen/{$upcoming->id}")->assertOk()->assertSee('AKAN DATANG')
            ->assertDontSee('DAFTAR TURNAMEN')->assertDontSee('id="daftar-tim"', false);
        $this->post("/turnamen/{$upcoming->id}/daftar", ['club' => 'SSB X', 'team' => 'X', 'category' => 'U-10', 'contact_name' => 'PIC', 'whatsapp' => '081234567890'])
            ->assertSessionHasErrors('tournament');

        $tournament->teamEntries()->create([
            'section' => 'team-registrations',
            'team_entry_key' => $tournament->teamEntryKey('SSB Garuda', 'Garuda A', 'U-12'),
            'title' => 'Garuda A',
            'subtitle' => 'SSB Garuda',
            'status' => 'active',
            'payload' => ['category' => 'U-12', 'contact_name' => 'Rahasia PIC', 'whatsapp' => '+628111111111'],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Daftar Jadi Siswa')
            ->assertSee('href="'.route('public.tournaments.show', $tournament).'#daftar-tim"', false)
            ->assertSee('href="'.route('public.tournaments.show', $upcoming).'"', false)
            ->assertDontSee(route('public.tournaments.show', $upcoming).'#daftar-tim');

        $this->get("/turnamen/{$tournament->id}")
            ->assertOk()
            ->assertSee('Timore Youth')
            ->assertSee('Championship 2026')
            ->assertSee('Tentang turnamen')
            ->assertDontSee('IKUTI TURNAMEN BERSAMA TIMORE')->assertDontSee('Lihat poster')
            ->assertSee('BERLANGSUNG')
            ->assertDontSee('DAFTAR TURNAMEN')->assertSee('id="daftar-tim"', false)
            ->assertSee('&#64;timoresoccerschool', false)
            ->assertDontSee('JADWAL & AGENDA TURNAMEN')
            ->assertDontSee('Rahasia PIC')
            ->assertDontSee('+628111111111');

        $payload = [
            'club' => 'SSB Nusantara',
            'team' => 'Nusantara U-10',
            'category' => 'U-10',
            'contact_name' => 'Budi PIC',
            'whatsapp' => '081234567890',
        ];

        $this->post("/turnamen/{$tournament->id}/daftar", $payload)
            ->assertRedirect(route('public.tournaments.show', $tournament).'#daftar-tim')
            ->assertSessionHas('success');

        $this->post("/turnamen/{$tournament->id}/daftar", $payload)
            ->assertSessionHasErrors('team');

        $this->assertDatabaseHas('records', [
            'section' => 'team-registrations',
            'tournament_id' => $tournament->id,
            'title' => 'Nusantara U-10',
            'subtitle' => 'SSB Nusantara',
            'status' => 'new',
        ]);
    }

    public function test_student_portal_features_age_schedules_profile_receipts_and_attendance(): void
    {
        Storage::fake('local');

        $student = AdminRecord::create([
            'section' => 'students',
            'title' => 'Arka Portal Uji',
            'subtitle' => 'U-10 ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â· Penyerang',
            'status' => 'active',
            'payload' => ['whatsapp' => '+628123456789'],
        ]);
        $otherStudent = AdminRecord::create([
            'section' => 'students',
            'title' => 'Siswa Lain',
            'subtitle' => 'U-14 ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â· Gelandang',
            'status' => 'active',
        ]);

        $coach = AdminRecord::create(['section' => 'coaches', 'status' => 'active', 'title' => 'Pelatih Portal QA']);
        AdminRecord::create(['section' => 'schedules', 'coach_id' => $coach->id, 'title' => 'Latihan Dasar U-10', 'subtitle' => 'Sabtu 08.00 ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â· Lapangan A', 'status' => 'active'])
            ->scheduleHolidays()->create(['session_date' => now('Asia/Jayapura')->addDays(3)->toDateString(), 'reason' => 'Lapangan basah setelah hujan']);
        AdminRecord::create(['section' => 'schedules', 'title' => 'Latihan Taktik U-14', 'subtitle' => 'Minggu 10.00 ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â· Lapangan B', 'status' => 'active']);

        $myDue = AdminRecord::create([
            'section' => 'dues',
            'student_id' => $student->id,
            'billing_month' => '2026-12-01',
            'title' => 'Arka Portal Uji',
            'status' => 'unpaid',
            'amount' => 150000,
        ]);
        $otherDue = AdminRecord::create([
            'section' => 'dues',
            'student_id' => $otherStudent->id,
            'billing_month' => '2026-12-01',
            'title' => 'Siswa Lain',
            'status' => 'unpaid',
            'amount' => 250000,
            'payload' => ['payment_receipt' => 'payment-receipts/private-other-student.pdf'],
        ]);
        Storage::disk('local')->put('payment-receipts/private-other-student.pdf', 'Private receipt fixture');

        AdminRecord::create([
            'section' => 'attendances',
            'student_id' => $student->id,
            'title' => 'Sesi Pagi U-10',
            'status' => 'present',
            'date' => '2026-12-01',
        ]);
        AdminRecord::create([
            'section' => 'attendances',
            'student_id' => $otherStudent->id,
            'title' => 'Sesi Khusus Siswa Lain',
            'status' => 'absent',
            'date' => '2026-12-01',
        ]);

        $issued = AdminStudentAccount::issueFor($student);

        $this->post('/login', [
            'login' => $issued['username'],
            'password' => $issued['password'],
        ])->assertRedirect('/portal/password');
        $this->post('/portal/password', [
            'password' => 'ProfileStudentPass123!',
            'password_confirmation' => 'ProfileStudentPass123!',
        ])->assertRedirect('/portal');

        $this->get('/portal')
            ->assertOk()
            ->assertSee('Beranda')
            ->assertSee('Profil Siswa')
            ->assertSee('Jadwal Latihan')
            ->assertSee('Pembayaran SPP')
            ->assertSee('Presensi latihan')
            ->assertDontSee('data-tab-panel="sertifikat"', false)
            ->assertDontSee('data-tab-link="turnamen"', false)
            ->assertDontSee('data-tab-panel="turnamen"', false)
            ->assertSee('Lapangan basah setelah hujan')
            ->assertSee('Latihan Dasar U-10')
            ->assertSee('Pelatih Portal QA')
            ->assertDontSee('Info Detail Turnamen')
            ->assertDontSee('PRESTASI AKADEMI')
            ->assertDontSee('Latihan Taktik U-14')
            ->assertDontSee('Jadwal kelompok usia lainnya')
            ->assertDontSee('data-tab-panel="pengumuman"', false)
            ->assertDontSee('PENGAJUAN IZIN LATIHAN')
            ->assertSee('Sesi Pagi U-10')
            ->assertDontSee('Sesi Khusus Siswa Lain');

        // Profile update + photo upload
        $this->post('/portal/profile', [
            'birth_date' => '2016-04-12',
            'address' => 'Jl. Merdeka No. 10 Tidore',
            'whatsapp' => '+6281234567890',
            'photo' => UploadedFile::fake()->image('arka.jpg'),
        ])->assertRedirect('/portal?tab=profil')->assertSessionHas('success');

        $photoPath = $student->refresh()->payload['photo'];
        Storage::disk('local')->assertExists($photoPath);
        $this->assertSame('Jl. Merdeka No. 10 Tidore', $student->payload['address']);
        $this->get('/portal/photo')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        // Monthly dues receipt upload (own due succeeds, other student's due returns 404)
        $this->get("/portal/dues/{$otherDue->id}/receipt")->assertNotFound();
        $this->post("/portal/dues/{$otherDue->id}/receipt", [
            'payment_method' => 'Transfer Bank BRI',
            'receipt' => UploadedFile::fake()->image('proof.jpg'),
        ])->assertNotFound();

        $this->post("/portal/dues/{$myDue->id}/receipt", [
            'payment_method' => 'Transfer Bank BRI',
            'transfer_note' => 'Orang Tua Arka',
            'receipt' => UploadedFile::fake()->image('proof.jpg'),
        ])->assertRedirect('/portal?tab=pembayaran')->assertSessionHas('success');

        $myDue->refresh();
        $this->assertSame('unpaid', $myDue->status);
        Storage::disk('local')->assertExists($myDue->payload['payment_receipt']);
        $firstReceipt = $myDue->payload['payment_receipt'];
        $this->post("/portal/dues/{$myDue->id}/receipt", [
            'payment_method' => 'Transfer Bank BRI', 'receipt' => UploadedFile::fake()->image('replacement.jpg'),
        ])->assertSessionHasNoErrors();
        $currentReceipt = $myDue->refresh()->payload['payment_receipt'];
        Storage::disk('local')->assertMissing($firstReceipt)->assertExists($currentReceipt);
        $this->get("/portal/dues/{$myDue->id}/receipt")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        // Admin can view dues receipt & attendances section
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get("/admin/dues/{$myDue->id}/receipt")->assertOk();
        $this->actingAs($admin)->get('/admin/attendances?class=U-10&date=2026-12-01')->assertOk()->assertSee('Sesi Pagi U-10');
        $this->post("/admin/dues/{$myDue->id}/pay", [
            'paid_on' => now('Asia/Jayapura')->toDateString(),
            'receipt_version' => hash('sha256', $myDue->refresh()->payload['payment_receipt']),
        ])->assertSessionHasNoErrors();
        $this->assertSame($admin->id, $myDue->refresh()->payload['verified_by']);
        $this->post("/portal/dues/{$myDue->id}/receipt", [
            'payment_method' => 'Transfer Bank BRI', 'receipt' => UploadedFile::fake()->image('late.jpg'),
        ])->assertSessionHasErrors('receipt');
        $this->assertSame($currentReceipt, $myDue->refresh()->payload['payment_receipt']);
        $this->assertArrayHasKey('paid_on', $myDue->payload);
    }
}
