<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Profil pelatih lama menyimpan riwayat di content.career, dan nama klub
 * ditulis di kolom "Posisi atau peran" (mis. role = "Persiter Junior").
 * Form sekarang memisahkan Pengalaman bermain / mengajar dengan kolom klub
 * tersendiri, jadi data lama dipindahkan ke bentuk itu:
 * - entri berisi kata pelatih/coach/mengajar → teaching_experience apa adanya;
 * - entri yang hanya berisi nama klub → playing_experience, role "Pemain",
 *   nama klub ke organization;
 * - entri lain → playing_experience apa adanya.
 */
return new class extends Migration
{
    private const TEACHING = '/\b(pelatih|melatih|pengajar|mengajar|coach|coaching|trainer|instruktur)\b/iu';

    public function up(): void
    {
        DB::table('records')->where('section', 'coaches')->orderBy('id')->each(function ($coach) {
            $payload = json_decode($coach->payload ?? '[]', true) ?: [];
            $content = $payload['content'] ?? [];
            if (!array_key_exists('career', $content)) return;

            $playing = $content['playing_experience'] ?? [];
            $teaching = $content['teaching_experience'] ?? [];
            foreach ((array) $content['career'] as $entry) {
                if (!is_array($entry) || trim((string) ($entry['role'] ?? '')) === '') continue;
                $role = trim($entry['role']);
                if (preg_match(self::TEACHING, $role)) {
                    $teaching[] = $entry;
                } elseif (empty($entry['organization']) && empty($entry['period']) && empty($entry['detail'])) {
                    $playing[] = ['role' => 'Pemain', 'organization' => $role];
                } else {
                    $playing[] = $entry;
                }
            }

            unset($content['career']);
            $content['playing_experience'] = array_values($playing);
            $content['teaching_experience'] = array_values($teaching);
            $payload['content'] = $content;

            DB::table('records')->where('id', $coach->id)->update([
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        });
    }

    public function down(): void
    {
        // Tidak dikembalikan: bentuk lama mencampur nama klub ke kolom peran.
    }
};
