<?php
namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_filters_return_only_the_same_admin_content(): void
    {
        $this->freezeTime();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['students', 'registrations', 'schedules', 'tournaments', 'dues'] as $section) {
            $url = '/admin/'.$section;
            $full = $this->get($url)->assertOk()->assertSee('class="sidebar"', false);
            $fragment = $this->get($url, ['X-Admin-Filter' => '1'])->assertOk()
                ->assertSee('data-admin-content')->assertDontSee('class="sidebar"', false);
            $this->assertStringContainsString(trim($fragment->getContent()), $full->getContent());
        }
    }

    public function test_student_directory_uses_the_private_profile_photo(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $path = \Illuminate\Http\UploadedFile::fake()->image('profile.jpg')->store('student-photos', 'local');
        $student = AdminRecord::create(['section' => 'students', 'title' => 'Dian Putri', 'status' => 'active',
            'payload' => ['group' => 'U-10', 'photo' => $path]]);
        $url = route('admin.students.photo', $student);
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin/students')->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $disk->delete($path);
        $this->get($url)->assertNotFound();
    }


    public function test_students_and_coaches_are_alphabetical_within_each_group(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['students', 'coaches'] as $section) {
            foreach (['Zidan', 'Alya', 'Maya'] as $title) {
                AdminRecord::create(['section' => $section, 'title' => $title, 'status' => 'active', 'payload' => ['group' => 'U-10']]);
            }
            $this->get('/admin/'.$section)->assertOk()
                ->assertViewHas('records', fn ($items) => $items->pluck('title')->all() === ['Alya', 'Maya', 'Zidan']);
        }
    }


    public function test_opening_a_dues_notice_remembers_it_for_that_administrator(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        \Illuminate\Support\Facades\DB::table('dues_notices')->insert([
            'billing_month' => '2026-12-01', 'message' => 'Tagihan baru untuk Desember.', 'published_at' => now(),
        ]);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Tagihan baru untuk Desember.');
        for ($click = 0; $click < 2; $click++) {
            $this->post(route('admin.dues.notices.read'), ['month' => '2026-12'])
                ->assertRedirect(route('admin.dues', ['month' => '2026-12']));
        }
        $this->assertDatabaseCount('dues_notice_reads', 1);
        $this->get('/admin')->assertDontSee('Tagihan baru untuk Desember.');
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin')->assertSee('Tagihan baru untuk Desember.');
    }

    public function test_action_list_shows_oldest_registrations_first_with_total(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        foreach (range(1, 7) as $day) {
            $registration = AdminRecord::create(['section' => 'registrations', 'title' => "Pendaftar ".(8 - $day), 'status' => 'new']);
            $registration->forceFill(['created_at' => now()->subHours(10 - $day)])->saveQuietly();
        }
        AdminRecord::create(['section' => 'registrations', 'title' => 'Pendaftar Selesai', 'status' => 'active']);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('7 pendaftaran dalam proses');
        $this->get('/admin/registrations?status=attention')->assertOk()
            ->assertViewHas('records', fn ($items) => $items->pluck('title')->all() === array_map(fn ($i) => "Pendaftar $i", range(1, 7)));
    }

    public function test_search_treats_like_wildcards_and_quotes_as_literal_characters(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        foreach (["O'Brian 100%_!", "O'Brian 100ABC!", 'Pendaftar lain'] as $name) {
            AdminRecord::create(['section' => 'registrations', 'title' => $name, 'status' => 'new']);
        }

        $this->actingAs($admin)->get(route('admin.index', [
            'section' => 'registrations', 'q' => "O'Brian 100%_!", 'status' => 'new',
        ]))->assertOk()
            ->assertViewHas('records', fn ($records) => $records->pluck('title')->all() === ["O'Brian 100%_!"]);
    }

    public function test_staff_login_is_unlisted_and_dashboard_requires_authentication(): void
    {
        $this->get('/')->assertOk()->assertDontSee(route('admin.login'))
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/admin/login')->assertRedirect('/login');
        $this->get('/admin')->assertForbidden();
        $this->getJson('/admin')->assertUnauthorized();
    }
    public function test_admin_login_keeps_public_login_redirect_separate(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->withSession(['url.intended' => url('/portal')])
            ->get('/admin/registrations?status=pending')
            ->assertForbidden();

        $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('url.intended', url('/portal'));

        $this->post(route('admin.logout'))->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_user_mass_assignment_cannot_grant_admin_access(): void
    {
        $user = new User(['is_admin' => true]);

        $this->assertNull($user->is_admin);
    }

    public function test_admin_login_limits_attempts_for_the_same_email_across_clients(): void
    {
        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => "192.0.2.$attempt"])
                ->post('/login', ['login' => 'qa@example.test', 'password' => 'Invalid-Password'])
                ->assertSessionHasErrors('login');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.21'])
            ->post('/login', ['login' => 'QA@example.test', 'password' => 'Invalid-Password'])
            ->assertTooManyRequests();
    }

    public function test_changing_the_admin_password_revokes_the_existing_session(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->post('/login', ['login' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/admin');
        $this->get('/admin')->assertOk();

        $admin->update(['password' => 'New-Admin-Password']);
        $this->app['auth']->forgetGuards();

        $this->get('/admin')->assertRedirect('/login');
        $this->assertGuest('web');
    }

    public function test_non_admin_cannot_access_dashboard(): void
    {
        $user=User::factory()->create(['is_admin'=>false]);
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
    public function test_admin_can_access_dashboard_and_create_record(): void
    {
        $user=User::factory()->create(['is_admin'=>true]);
        $this->actingAs($user)->get('/admin')->assertOk();
        $this->actingAs($user)->post('/admin/coaches',['title'=>'Coach Example','status'=>'active'])->assertRedirect();
        $this->assertDatabaseHas('records',['section'=>'coaches','title'=>'Coach Example']);
    }
    public function test_registration_verification_is_idempotent(): void
    {
        $user=User::factory()->create(['is_admin'=>true]);
        $r=AdminRecord::create(['section'=>'registrations','title'=>'Calon Siswa','status'=>'waiting_payment','amount'=>250000,'payload'=>['group'=>'U-12']]);
        $this->actingAs($user)->post("/admin/registrations/{$r->id}/verify", [
            'paid_at' => now('Asia/Jayapura')->format('Y-m-d\TH:i'), 'amount' => '250000', 'confirmed' => '1',
        ])->assertRedirect("/admin/registrations/{$r->id}/access");
        $this->actingAs($user)->post("/admin/registrations/{$r->id}/verify")->assertRedirect();
        $this->assertSame(1,AdminRecord::where('section','students')->where('subtitle','REG-'.$r->id)->count());
        $this->assertSame(1,AdminRecord::where('section','cashbook')->where('subtitle','REG-'.$r->id)->count());
        $this->assertDatabaseCount('student_accounts', 1);
    }

    public function test_overview_and_filtered_lists_count_the_same_registrations(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-23 12:00:00', 'UTC'));
        $admin = User::factory()->create(['is_admin' => true]);
        $base = [
            'tanggal_lahir' => '2015-05-10', 'program_usia' => 'U-12', 'nama_wali' => 'Wali QA',
            'no_whatsapp' => '081234567890', 'catatan' => '', 'nomor_kk' => '1234567890123456',
            'nama_ayah' => 'Ayah QA', 'nama_ibu' => 'Ibu QA', 'tempat_lahir' => 'Tidore',
            'alamat' => 'Jl. QA', 'hubungan_wali' => 'Ayah', 'asal_sekolah' => 'SD QA',
            'dokumen_kk' => \Illuminate\Http\UploadedFile::fake()->image('kk.png'),
            'dokumen_akta' => \Illuminate\Http\UploadedFile::fake()->image('akta.png'),
            'receipt' => \Illuminate\Http\UploadedFile::fake()->image('bukti.png'),
        ];
        $this->actingAs($admin)->post('/admin/registrations', ['nama_siswa' => 'Pendaftar baru', 'nik' => '2234567890123451'] + $base)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/registrations', [
            'nama_siswa' => 'Pendaftar kedua', 'status' => 'active', 'nik' => '2234567890123452',
            'dokumen_kk' => \Illuminate\Http\UploadedFile::fake()->image('kk2.png'),
            'dokumen_akta' => \Illuminate\Http\UploadedFile::fake()->image('akta2.png'),
            'receipt' => \Illuminate\Http\UploadedFile::fake()->image('bukti2.png'),
        ] + $base)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('records', ['title' => 'Pendaftar kedua', 'status' => 'new']);
        AdminRecord::create(['section' => 'registrations', 'title' => 'Sudah aktif', 'status' => 'active']);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertViewHas('pending', 2);
        $this->get('/admin/registrations?status=attention&period=current')
            ->assertViewHas('records', fn ($records) => $records->total() === 2);
        $this->get('/admin/registrations?status=attention&period=previous')
            ->assertViewHas('records', fn ($records) => $records->total() === 0);
    }
}
