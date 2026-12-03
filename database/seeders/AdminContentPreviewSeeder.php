<?php

namespace Database\Seeders;

use App\Models\AdminRecord;
use Illuminate\Database\Seeder;

class AdminContentPreviewSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) return;

        $today = today('Asia/Jayapura');
        $examples = [
            ['coaches', 'Ari Samudranta', 'Pelatih teknik usia dini', 'active', -14, [
                'summary' => 'Mendampingi pengembangan teknik dasar dan koordinasi pemain muda.',
                'groups' => 'U-8, U-10', 'visibility' => 'published',
                'experiences' => "2023–2025 · Akademi Nusantara (fiktif) · Asisten pelatih\n2026 · Timore Soccer School (simulasi) · Pelatih teknik",
            ]],
            ['achievements', 'Penghargaan Tim Paling Sportif', 'Festival Bola Pesisir (fiktif)', 'published', -2, [
                'category' => 'U-12',
            ]],
        ];
        foreach ($examples as [$section, $title, $subtitle, $status, $offset, $content]) {
            AdminRecord::firstOrCreate(['section' => $section, 'title' => $title], [
                'subtitle' => $subtitle, 'status' => $status, 'date' => $today->copy()->addDays($offset)->toDateString(),
                'payload' => [
                    'notes' => $section === 'achievements' ? 'Apresiasi atas sportivitas, kerja sama, dan disiplin tim selama festival.' : 'Data fiktif untuk presentasi.',
                    'content' => $content,
                ],
            ]);
        }
    }
}
