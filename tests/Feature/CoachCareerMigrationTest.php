<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoachCareerMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_career_is_split_into_playing_and_teaching_experience(): void
    {
        $legacy = AdminRecord::create([
            'section' => 'coaches', 'title' => 'Coach Lama', 'subtitle' => 'Pelatih Teknik', 'status' => 'active',
            'payload' => ['notes' => 'Sumber data uji', 'cover' => 'record-covers/x.jpg', 'content' => [
                'visibility' => 'published', 'summary' => 'Bio tetap',
                'career' => [
                    ['role' => 'Persiter Junior'],
                    ['role' => 'Asisten pelatih', 'organization' => 'Akademi Uji', 'period' => '2020–2022'],
                    ['role' => 'Kapten', 'organization' => 'Persikota Tidore'],
                    ['role' => ' '],
                ],
            ]],
        ]);
        $modern = AdminRecord::create([
            'section' => 'coaches', 'title' => 'Coach Baru', 'status' => 'active',
            'payload' => ['content' => ['playing_experience' => [['role' => 'Bek', 'organization' => 'Klub A']]]],
        ]);
        $modernPayload = $modern->payload;

        (require database_path('migrations/2026_12_14_000001_split_legacy_coach_career.php'))->up();

        $content = $legacy->refresh()->payload['content'];
        $this->assertArrayNotHasKey('career', $content);
        $this->assertEquals([
            ['role' => 'Pemain', 'organization' => 'Persiter Junior'],
            ['role' => 'Kapten', 'organization' => 'Persikota Tidore'],
        ], $content['playing_experience']);
        $this->assertEquals([['role' => 'Asisten pelatih', 'organization' => 'Akademi Uji', 'period' => '2020–2022']], $content['teaching_experience']);
        $this->assertSame('Bio tetap', $content['summary']);
        $this->assertSame('record-covers/x.jpg', $legacy->payload['cover']);
        $this->assertSame('Sumber data uji', $legacy->payload['notes']);
        $this->assertEquals($modernPayload, $modern->refresh()->payload);

        // Beranda dan form admin memakai kolom yang benar: klub di "Klub atau organisasi".
        $this->get('/')->assertOk()->assertSeeInOrder(['Coach Lama', 'Pengalaman bermain', 'Pemain', 'Persiter Junior', 'Pengalaman mengajar', 'Asisten pelatih']);
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin/coaches')->assertOk()
            ->assertSee('name="content[playing_experience][0][organization]"', false)
            ->assertSee('value="Persiter Junior"', false)
            ->assertDontSee('name="content[career]', false);
    }
}
