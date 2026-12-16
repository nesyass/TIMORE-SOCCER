<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_cover_survives_replacement_and_deletion_until_last_reference(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $shared = UploadedFile::fake()->image('shared.jpg')->store('record-covers', 'local');
        $original = Storage::disk('local')->checksum($shared);
        $records = [];
        foreach (['achievements', 'achievements', 'schedules'] as $section) {
            $records[] = AdminRecord::create([
                'section' => $section, 'title' => 'Foto bersama', 'payload' => ['cover' => $shared],
                'status' => $section === 'schedules' ? 'active' : 'published',
            ]);
        }
        [$first, $second, $schedule] = $records;
        $this->put("/admin/achievements/{$first->id}", [
            'title' => 'Foto baru', 'cover' => UploadedFile::fake()->image('shared.jpg', 200, 150),
        ])->assertSessionHasNoErrors();
        $this->assertNotSame($shared, $first->refresh()->payload['cover']);
        $this->assertNotSame($original, Storage::disk('local')->checksum($first->payload['cover']));
        foreach ([$second, $schedule] as $unchanged) {
            $this->assertSame($shared, $unchanged->refresh()->payload['cover']);
            $this->assertSame($original, Storage::disk('local')->checksum($unchanged->payload['cover']));
        }
        Storage::disk('local')->assertExists($shared);
        $this->delete("/admin/achievements/{$second->id}")->assertSessionHasNoErrors();
        $this->assertSame($original, Storage::disk('local')->checksum($schedule->refresh()->payload['cover']));
        Storage::disk('local')->assertExists($shared);
        $this->delete("/admin/schedules/{$schedule->id}")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($shared)->assertExists($first->payload['cover']);
    }

    public function test_admin_can_prepare_and_preview_structured_content(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $date = now('Asia/Jayapura')->addDays(10)->toDateString();
        $tournament = ['title' => 'Piala TSS', 'subtitle' => 'Lapangan A', 'status' => 'published', 'date' => $date];
        $this->post('/admin/tournaments', $tournament + ['content' => ['summary' => 'Tanpa kategori dan biaya.']])
            ->assertSessionHasErrors(['content.categories', 'content.entry_fee']);
        $this->post('/admin/tournaments', $tournament + ['content' => [
            'summary' => 'Turnamen sepak bola kelompok usia.', 'categories' => ['U-10', 'U-12'], 'entry_fee' => '250000',
        ]])->assertSessionHasNoErrors();
        $this->post('/admin/coaches', ['title' => 'Pelatih QA', 'status' => 'active', 'content' => [
            'visibility' => 'published', 'career' => [['role' => 'Asisten pelatih', 'organization' => 'Klub QA', 'period' => '2026']],
        ]])->assertSessionHasNoErrors();
        $this->post('/admin/achievements', [
            'title' => 'Prestasi QA', 'subtitle' => 'Kompetisi QA', 'date' => $date,
            'group' => 'U-12', 'notes' => 'Penghargaan sportivitas.',
        ])->assertSessionHasNoErrors();
        $this->get('/admin/coaches')->assertOk()->assertSee('records-table')->assertDontSee('content-card-coaches');
        $this->get('/admin/achievements?view=table')->assertOk()->assertSee('records-table')->assertDontSee('content-card-achievements')
            ->assertSee('Kompetisi QA')->assertSee('Penghargaan sportivitas.')->assertSee('U12')
            ->assertDontSee('Daftar Prestasi')->assertDontSee('Tampilan daftar')->assertDontSee('Peringkat atau penghargaan');
        $this->post('/admin/tournaments', ['title' => 'Turnamen QA', 'status' => 'archived', 'date' => $date,
            'content' => ['opens_on' => $date, 'closes_on' => '2000-01-01', 'categories' => ['U-10'], 'entry_fee' => '250000']])->assertSessionHasErrors('content.closes_on');
        $this->get('/admin/tournaments')->assertOk()->assertSee('records-table')->assertDontSee('content-card-grid')
            ->assertSee('name="content[categories][]"', false)->assertSee('value="U-10"', false)
            ->assertSee('Tim terdaftar')->assertSee('Rp 250.000')->assertSee('Kelola tim')->assertSee('Turnamen sepak bola kelompok usia.')
            ->assertSee('Tanggal turnamen')->assertDontSee('Jam mulai')->assertDontSee('Tanggal selesai');
        $this->get('/admin/tournaments?view=table')->assertOk()->assertSee('Piala TSS');
        $this->get('/admin/settings')->assertOk()->assertSee('Pelatih dan pengurus')->assertSee('Prestasi sekolah');
    }

    public function test_removed_content_routes_return_not_found(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['events', 'articles', 'gallery', 'site-content', 'certificates'] as $section) {
            $this->get("/admin/{$section}")->assertNotFound();
            $this->post("/admin/{$section}")->assertNotFound();
            $this->put("/admin/{$section}/1")->assertNotFound();
            $this->delete("/admin/{$section}/1")->assertNotFound();
            $this->get("/admin/{$section}/1/cover")->assertNotFound();
        }
        $this->get('/admin/tournaments/1/certificates')->assertNotFound();
        $this->put('/admin/tournaments/1/certificates/signer')->assertNotFound();
        $this->post('/admin/tournaments/1/certificates/preview')->assertNotFound();
        $this->post('/admin/tournaments/1/certificates')->assertNotFound();
        $this->get('/admin/tournaments/1/certificates/1/pdf')->assertNotFound();
        $this->get('/portal/certificates/1/pdf')->assertNotFound();
    }

    public function test_coach_poster_supports_multiple_experiences_and_safe_social_links(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $fields = ['title' => 'Mentor QA', 'subtitle' => 'Pelatih teknik', 'status' => 'active'];
        $details = [
            'summary' => 'Fokus teknik dasar untuk pemain muda.',
            'career' => [['role' => 'Asisten pelatih', 'organization' => 'Klub QA'], ['role' => 'Pelatih teknik']],
            'social_links' => [['platform' => 'instagram', 'handle' => '@mentorqa', 'url' => 'https://example.com/ig'],
                ['platform' => 'youtube', 'url' => 'https://example.com/video']],
        ];
        $this->post('/admin/coaches', $fields + ['content' => [
            'social_links' => [['platform' => 'instagram', 'url' => 'javascript:alert(1)']],
        ]])->assertSessionHasErrors('content.social_links.0.url');
        $this->post('/admin/coaches', $fields + ['content' => $details])->assertSessionHasNoErrors();
        $coach = AdminRecord::where('section', 'coaches')->sole();
        $this->get('/admin/coaches')->assertOk()->assertSee('Tambah pengalaman')->assertSee('Tambah akun')
            ->assertSee('Klub QA')->assertSee('https://example.com/ig')->assertSee('@mentorqa')->assertDontSee('Biografi lengkap');
        $this->assertCount(2, $coach->payload['content']['career']);
        $this->assertCount(2, $coach->payload['content']['social_links']);
        $this->put("/admin/coaches/{$coach->id}", $fields + ['content' => ['career' => null, 'social_links' => null]])->assertSessionHasNoErrors();
        $this->assertSame([], $coach->refresh()->payload['content']['career']);
        $this->assertSame([], $coach->payload['content']['social_links']);

        $experience = [
            'visibility' => 'published',
            'playing_experience' => [['role' => 'Penjaga gawang', 'organization' => 'Klub Bermain QA']],
            'teaching_experience' => [['role' => 'Pelatih kiper', 'organization' => 'Akademi Mengajar QA']],
        ];
        $this->put("/admin/coaches/{$coach->id}", $fields + ['content' => $experience])->assertSessionHasNoErrors();
        $this->get('/admin/coaches?view=table')->assertOk()->assertDontSee('data-label="Nominal"', false)
            ->assertSee('Tambah pengalaman bermain')->assertSee('Tambah pengalaman mengajar');
        $this->get('/')->assertOk()->assertSeeInOrder([
            'Pengalaman bermain', 'Penjaga gawang', 'Pengalaman mengajar', 'Pelatih kiper',
        ]);
        $this->put("/admin/coaches/{$coach->id}", $fields + ['content' => ['playing_experience' => null]])->assertSessionHasNoErrors();
        $this->assertSame([], $coach->refresh()->payload['content']['playing_experience']);
        $this->assertSame($experience['teaching_experience'][0]['role'], $coach->payload['content']['teaching_experience'][0]['role']);
    }

    public function test_admin_can_upload_replace_and_delete_an_event_cover(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $fields = ['title' => 'Timore QA Cup', 'status' => 'published', 'date' => '2026-12-20',
            'content' => ['categories' => ['U-12'], 'entry_fee' => '250000']];

        $this->actingAs($admin)->post('/admin/tournaments', $fields + ['cover' => UploadedFile::fake()->image('cover.jpg')])
            ->assertSessionHasNoErrors();
        $event = AdminRecord::where('title', $fields['title'])->firstOrFail();
        $first = $event->payload['cover'];
        Storage::disk('local')->assertExists($first);
        $this->get("/admin/tournaments/{$event->id}/cover")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get("/admin/achievements/{$event->id}/cover")->assertNotFound();
        $this->put("/admin/tournaments/{$event->id}", $fields + ['cover' => UploadedFile::fake()->create('invalid.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('cover');
        Storage::disk('local')->assertExists($first);
        $this->put("/admin/tournaments/{$event->id}", $fields + ['cover' => UploadedFile::fake()->image('new.png')])
            ->assertSessionHasNoErrors();
        $second = $event->refresh()->payload['cover'];
        Storage::disk('local')->assertMissing($first)->assertExists($second);
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get("/admin/tournaments/{$event->id}/cover")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/tournaments/{$event->id}")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($second);
    }

    public function test_monthly_dues_are_unique_and_payment_posts_to_the_ledger_once(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $active = AdminRecord::create(['section' => 'students', 'title' => 'Siswa QA', 'status' => 'active', 'payload' => ['group' => 'U-12']]);
        AdminRecord::create(['section' => 'students', 'title' => 'Siswa tidak aktif', 'status' => 'inactive']);

        $request = ['month' => '2026-11', 'amount' => '150000.50'];
        $this->post('/admin/dues/generate', $request)->assertRedirect('/admin/dues?month=2026-11');
        $this->post('/admin/dues/generate', ['amount' => '999000'] + $request)->assertRedirect('/admin/dues?month=2026-11');
        $due = AdminRecord::where('section', 'dues')->sole();
        $this->assertSame($active->id, $due->student_id);
        $this->assertSame('150000.50', $due->amount);
        $this->get('/admin/dues?month=2026-11&status=unpaid&q=Siswa')->assertOk()->assertSee('Siswa QA');
        $this->get('/admin/dues?month=2026-11&class=U-12')->assertOk()->assertSee('Siswa QA')->assertSee('U12');
        $this->get('/admin/dues?month=2026-11&class=U-10')->assertOk()->assertDontSee('Siswa QA')->assertSee('Tidak ada siswa yang cocok');

        Storage::fake('local');
        $url = "/admin/dues/{$due->id}/pay";
        $this->post($url, [])->assertSessionHasErrors('amount_received');
        $this->post($url, ['amount_received' => '150000', 'receipt' => UploadedFile::fake()->image('bukti.png')])
            ->assertSessionHasErrors('amount_received');
        $this->assertSame([], Storage::disk('local')->files('payment-receipts'));

        $payment = ['amount_received' => '150000.50', 'payment_method' => 'E-Wallet', 'class' => 'U-12'];
        $this->post($url, $payment + ['receipt' => UploadedFile::fake()->image('bukti.png')])
            ->assertRedirect(route('admin.dues', ['month' => '2026-11', 'class' => 'U-12']))->assertSessionHasNoErrors();
        $this->post($url, $payment + ['receipt' => UploadedFile::fake()->image('duplikat.png')])->assertSessionHasNoErrors();
        $receipt = $due->refresh()->payload['payment_receipt'];
        $this->assertSame('E-Wallet', $due->payload['payment_method']);
        $this->assertSame([$receipt], Storage::disk('local')->files('payment-receipts'));
        $this->get(route('admin.dues.receipt', ['id' => $due->id, 'preview' => 1]))->assertOk();
        $ledger = AdminRecord::where('section', 'cashbook')->sole();
        $this->assertSame('paid', $due->refresh()->status);
        $this->assertSame('150000.50', $ledger->amount);
        $this->assertSame($due->id, $ledger->payload['dues_id']);
        $this->put("/admin/cashbook/{$ledger->id}", ['status' => 'expense'])->assertForbidden();
        $this->delete("/admin/students/{$active->id}")->assertSessionHasErrors('student');
        $this->assertModelExists($active);
        \App\Models\AdminStudentAccount::issueFor($active);
        $account = $active->account()->sole();
        $account->update(['must_change_password' => false]);
        $this->actingAs($account, 'student')->get('/portal?tab=pembayaran')->assertOk()
            ->assertSee(route('portal.dues.receipt.show', $due));
        $this->get(route('portal.dues.receipt.show', $due))->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_dues_generation_handles_more_than_one_batch_without_rewriting_existing_bills(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $now = now();
        AdminRecord::insert(array_map(fn ($number) => [
            'section' => 'students', 'title' => 'Siswa Batch '.$number, 'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ], range(1, 201)));

        $this->post('/admin/dues/generate', ['month' => '2026-11', 'amount' => '150000'])->assertSessionHas('success', '201 tagihan iuran berhasil dibuat.');
        $this->post('/admin/dues/generate', ['month' => '2026-11', 'amount' => '200000'])->assertSessionHasNoErrors();
        $this->assertSame(201, AdminRecord::where('section', 'dues')->where('amount', 150000)->count());
        $this->assertSame(201, AdminRecord::where('section', 'dues')->count());
    }

    public function test_invalid_statuses_and_missing_cash_values_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/tournaments', ['title' => 'Invalid', 'status' => 'paid'])->assertSessionHasErrors('status');
        $this->post('/admin/cashbook', ['title' => 'Invalid', 'status' => 'income'])->assertForbidden();
        $this->get('/admin/tournaments?q[]=foo&status[]=foo')->assertOk();
        $this->get('/admin/dues?month[]=foo')->assertOk();
        $this->get('/admin/tournaments/not-a-number/cover')->assertNotFound();
    }
}
