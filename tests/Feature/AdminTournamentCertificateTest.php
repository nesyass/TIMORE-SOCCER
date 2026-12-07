<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTournamentCertificateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_preview_and_publish_student_and_external_team_pdfs(): void
    {
        $tournament = AdminRecord::create(['section' => 'tournaments', 'title' => 'Piala Timore', 'status' => 'published']);
        $team = $tournament->teamEntries()->create([
            'section' => 'team-registrations', 'title' => 'Bintang Muda', 'subtitle' => 'SSB Bintang',
            'status' => 'active', 'payload' => ['whatsapp' => '0812-3456-7890', 'category' => 'U-12'],
        ]);
        $otherTournament = AdminRecord::create(['section' => 'tournaments', 'title' => 'Piala Lain', 'status' => 'published']);
        $otherTeam = $otherTournament->teamEntries()->create([
            'section' => 'team-registrations', 'title' => 'Tim Lain', 'status' => 'active',
        ]);
        $student = AdminRecord::create(['section' => 'students', 'title' => 'Siswa Timore', 'status' => 'active', 'payload' => ['group' => 'U-12']]);
        $otherStudent = AdminRecord::create(['section' => 'students', 'title' => 'Siswa Lain', 'status' => 'active', 'payload' => ['group' => 'U-10']]);
        $base = "/admin/tournaments/{$tournament->id}/certificates";
        $selection = ['award' => 'Juara 2', 'student_ids' => [$student->id], 'team_ids' => [$team->id]];
        $this->get($base)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/certificates')->assertOk()
            ->assertSee('Kelola sertifikat Piala Timore')
            ->assertSee(route('admin.tournaments.certificates.index', $tournament));
        $this->get($base.'?class=U-12')->assertOk()->assertSee('Siswa Timore')->assertDontSee('Siswa Lain')->assertSee('SSB Bintang')
            ->assertDontSee('<datalist', false);
        $this->post($base.'/preview', ['team_ids' => [$otherTeam->id]] + $selection)->assertSessionHasErrors('recipients');
        $this->post($base.'/preview', ['award' => 'Penjaga Gawang Terbaik', 'student_ids' => [$student->id]])
            ->assertOk()->assertSee('Siswa Timore')->assertSee('Penjaga Gawang Terbaik');
        $this->post($base.'/preview', ['award' => 'Peserta', 'team_ids' => [$team->id]])->assertOk()->assertSee('Bintang Muda');
        $this->post($base.'/preview', $selection)->assertOk()->assertSee('Pratinjau Sertifikat')->assertSee('Bintang Muda');
        $this->assertDatabaseMissing('records', ['section' => 'certificates']);
        $this->post($base, $selection)->assertRedirect($base);
        $this->post($base, ['award' => 'JUARA  2'] + $selection)->assertRedirect($base);
        $issued = AdminRecord::where('section', 'certificates')->get();
        $this->assertCount(2, $issued);
        $studentCertificate = $issued->firstWhere('student_id', $student->id);
        $teamCertificate = $issued->firstWhere('student_id', null);
        $this->get($base)->assertOk()->assertSee('Salin pesan')->assertSee('https://wa.me/6281234567890?text=');
        $pdf = $this->get($base."/{$teamCertificate->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->put("/admin/certificates/{$studentCertificate->id}", ['student_id' => $otherStudent->id])->assertForbidden();

        AdminStudentAccount::issueFor($student);
        AdminStudentAccount::issueFor($otherStudent);
        $this->actingAs($otherStudent->account()->sole(), 'student')->get("/portal/certificates/{$studentCertificate->id}/pdf")->assertNotFound();
        $this->actingAs($student->account()->sole(), 'student');
        $this->get('/portal?tab=sertifikat')->assertOk()->assertSee('Juara 2')->assertSee('Unduh PDF')->assertDontSee('Bintang Muda');
        $this->get("/portal/certificates/{$teamCertificate->id}/pdf")->assertNotFound();
        $this->get("/portal/certificates/{$studentCertificate->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
