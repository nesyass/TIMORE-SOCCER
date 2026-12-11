<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTournamentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_flow_is_scoped_to_the_tournament_and_posts_cash_once_without_an_account(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-11-23 12:00:00', 'UTC'));
        $admin = User::factory()->create(['is_admin' => true]);
        $tournament = AdminRecord::create(['section' => 'tournaments', 'title' => 'Piala QA', 'status' => 'draft', 'date' => '2026-12-01',
            'payload' => ['content' => ['opens_on' => '2026-11-22', 'closes_on' => '2026-11-30', 'categories' => 'U-10, U-12', 'entry_fee' => '250000', 'event_status' => 'ongoing']]]);
        $other = AdminRecord::create(['section' => 'tournaments', 'title' => 'Turnamen lain', 'status' => 'draft']);
        $url = "/admin/tournaments/{$tournament->id}";
        $fields = ['club' => 'SSB QA', 'team' => 'Garuda A', 'category' => 'U-12', 'contact_name' => 'PIC QA', 'whatsapp' => '+1 202 555 0100'];
        // Draf = tertutup; terbit + Status kegiatan "Berlangsung" = terbuka.
        $this->actingAs($admin)->post($url.'/teams', $fields)->assertSessionHasErrors('tournament');
        $this->post($url.'/state', ['action' => 'open'])->assertSessionHasErrors('action');
        $this->post($url.'/state', ['action' => 'publish'])->assertSessionHasNoErrors();
        $this->assertSame('open', $tournament->refresh()->teamRegistrationState());
        $this->post($url.'/teams', $fields)->assertRedirect($url);
        $this->post($url.'/teams', ['team' => 'garuda   a'] + $fields)->assertSessionHasErrors('team');
        $this->post($url.'/teams', ['team' => 'Garuda B'] + $fields)->assertRedirect($url);
        $entry = $tournament->teamEntries()->where('title', 'Garuda A')->sole();
        $this->get($url)->assertOk()->assertSee('Garuda A')->assertSee('Garuda B');
        $this->get("/admin/tournaments/{$other->id}")->assertOk()->assertDontSee('Garuda A');
        $this->post($url."/teams/{$entry->id}/review")->assertNotFound();
        $this->assertSame('new', $entry->refresh()->status);
        $entryUrl = $url."/teams/{$entry->id}";
        $payment = ['paid_at' => '2026-11-23T21:00', 'amount' => '250000', 'confirmed' => '1'];
        $this->post($entryUrl.'/verify', $payment)->assertSessionHasErrors('status');
        $this->get($entryUrl.'/payment-instructions')->assertOk()
            ->assertSee('https://wa.me/12025550100?text=')->assertSee('Garuda A untuk Piala QA');
        $this->put('/admin/registrations/payment-settings', ['team' => $entry->id, 'bank' => 'Rekening Tim QA'])
            ->assertRedirect($entryUrl.'/payment-instructions');
        $this->get($entryUrl.'/payment-instructions')->assertSee('Rekening Tim QA');
        $this->post($entryUrl.'/instructions-sent')->assertSessionHasNoErrors();
        $this->assertSame('waiting_payment', $entry->refresh()->status);
        $tournament->refresh();
        $tournament->forceFill(['payload' => ['content' => ['event_status' => 'finished'] + $tournament->payload['content']]])->save();
        $this->assertSame('closed', $tournament->teamRegistrationState());
        $this->post($url.'/teams', ['team' => 'Garuda C'] + $fields)->assertSessionHasErrors('tournament');

        AdminRecord::create(['section' => 'cashbook', 'title' => 'Referensi manual', 'subtitle' => 'TEAM-'.$entry->id, 'status' => 'expense', 'amount' => '100']);
        $this->post("/admin/tournaments/{$other->id}/teams/{$entry->id}/verify", $payment)->assertNotFound();
        $this->post($url."/teams/{$entry->id}/verify", $payment + ['receipt' => UploadedFile::fake()->image('bukti.png')])->assertSessionHasNoErrors();
        $this->post($url."/teams/{$entry->id}/verify", ['amount' => '350000'] + $payment)->assertSessionHasNoErrors();
        $this->assertSame('active', $entry->refresh()->status);
        $this->get($url)->assertSee('Pembayaran berhasil')->assertSee('Unduh bukti')
            ->assertDontSee('Kirim konfirmasi WhatsApp')->assertDontSee('Kirim ulang instruksi')->assertDontSee('Kirim akses portal');
        $ledger = AdminRecord::where('section', 'cashbook')->where('payload->team_registration_id', $entry->id)->sole();
        $this->assertSame(2, AdminRecord::where('section', 'cashbook')->count());
        $this->assertSame('250000.00', $ledger->amount);
        $this->assertSame($entry->id, $ledger->payload['team_registration_id']);
        $this->assertDatabaseCount('student_accounts', 0);
        $this->assertDatabaseMissing('records', ['section' => 'students']);

        $download = $url."/teams/{$entry->id}/receipt";
        $this->get($download)->assertDownload("bukti-bayar-TEAM-{$entry->id}.png");
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get($download)->assertForbidden();
        $this->actingAs($admin)->post($url.'/state', ['action' => 'draft'])->assertSessionHasNoErrors();
        $this->assertSame('draft', $tournament->refresh()->status);
        $this->assertSame('closed', $tournament->teamRegistrationState());
        $this->assertSame(2, $tournament->teamEntries()->count());
    }

    public function test_tournament_registration_compares_complete_dates_and_includes_the_closing_day(): void
    {
        $this->travelTo(Carbon::parse('2015-10-01 10:00:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $data = ['title' => 'Piala Oktober QA', 'date' => '2015-10-31', 'status' => 'published',
            'content' => ['opens_on' => '2015-10-01', 'closes_on' => '2015-10-31', 'categories' => 'U-10', 'entry_fee' => 50000, 'event_status' => 'ongoing']];
        $this->post('/admin/tournaments', ['content' => ['categories' => 'Bebas'] + $data['content']] + $data)->assertSessionHasErrors('content.categories');
        $this->post('/admin/tournaments', ['content' => ['categories' => 'U33, U-33, u-10'] + $data['content']] + $data)->assertSessionHasNoErrors();
        $tournament = AdminRecord::where('section', 'tournaments')->sole();
        $this->assertSame(['U-33', 'U-10'], $tournament->tournamentCategories());
        $url = route('public.tournaments.show', $tournament);
        $this->get($url)->assertOk()->assertSee('value="U-33"', false)->assertDontSee('name="category" type="text"', false);
        $team = ['club' => 'Klub QA', 'team' => 'Tim QA', 'contact_name' => 'PIC QA', 'whatsapp' => '081234567890'];
        $this->post($url.'/daftar', $team + ['category' => 'U-12'])->assertSessionHasErrors('category');
        $this->post(route('admin.tournaments.teams.store', $tournament), $team + ['category' => 'U-12'])->assertSessionHasErrors('category');
        $this->post($url.'/daftar', $team + ['category' => 'U-33'])->assertSessionHasNoErrors();
        $this->assertSame('open', $tournament->teamRegistrationState());
        $this->put('/admin/tournaments/'.$tournament->id, ['content' => ['closes_on' => '2016-01-01']] + $data)
            ->assertSessionHasErrors('content.closes_on');
        $this->travelTo(Carbon::parse('2015-10-31 23:59:00', 'Asia/Jayapura'));
        $this->assertSame('open', $tournament->teamRegistrationState());
        $this->travelTo(Carbon::parse('2015-12-01 10:00:00', 'Asia/Jayapura'));
        $this->assertSame('closed', $tournament->teamRegistrationState());
        $this->travelTo(Carbon::parse('2016-10-01 10:00:00', 'Asia/Jayapura'));
        $this->assertSame('closed', $tournament->teamRegistrationState());
    }

    public function test_team_confirmation_expires_after_seven_days_even_if_payment_arrived_earlier(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 12:00:00', 'UTC'));
        $tournament = AdminRecord::create(['section' => 'tournaments', 'title' => 'Piala QA', 'status' => 'published']);
        $entry = $tournament->teamEntries()->create([
            'section' => 'team-registrations', 'title' => 'Tim QA', 'status' => 'waiting_payment', 'amount' => 250000,
        ]);
        $entry->forceFill(['created_at' => now()->subDays(7)])->save();
        $url = "/admin/tournaments/{$tournament->id}";
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post($url."/teams/{$entry->id}/verify", ['paid_at' => '2026-11-23T19:00', 'amount' => '250000', 'confirmed' => '1'])
            ->assertConflict();

        $this->assertSame('expired', $entry->refresh()->status);
        $this->assertDatabaseMissing('records', ['section' => 'cashbook']);
        $this->get($url.'?status=expired')->assertOk()->assertSee('Tim QA')->assertSee('Kedaluwarsa')
            ->assertDontSee('id="verify-'.$entry->id.'"', false)->assertDontSee('Perlu verifikasi');
    }
}
