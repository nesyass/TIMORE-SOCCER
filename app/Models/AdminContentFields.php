<?php

namespace App\Models;

class AdminContentFields
{
    /** Field konten yang wajib diisi per bagian admin. */
    private const REQUIRED = [
        'tournaments' => ['categories', 'entry_fee'],
    ];

    private const COACH_EXPERIENCE_DETAILS = [
        'organization' => ['Klub atau organisasi', 'text', 150, false],
        'period' => ['Periode', 'text', 60, false],
        'detail' => ['Keterangan singkat', 'text', 280, false],
    ];

    public static function isRequired(string $section, string $key): bool
    {
        return in_array($key, self::REQUIRED[$section] ?? [], true);
    }

    public static function for(string $section): array
    {
        $event = [
            'summary' => ['Ringkasan untuk kartu', 'textarea', 180],
            'event_status' => ['Status kegiatan', 'select', ['upcoming' => 'Akan datang', 'ongoing' => 'Berlangsung', 'finished' => 'Selesai', 'cancelled' => 'Dibatalkan']],
            'address' => ['Alamat lengkap', 'textarea', 300],
            'maps_url' => ['Tautan peta', 'url', 500],
            'organizer' => ['Penyelenggara', 'text', 120],
        ];

        $fields = match ($section) {
            'tournaments' => [
                ...$event,
                'opens_on' => ['Pendaftaran tim dibuka', 'date'],
                'closes_on' => ['Pendaftaran tim ditutup', 'date'],
                'categories' => ['Kategori tim', 'text', 160, 'Pisahkan dengan koma. Contoh: U-10, U-12, U-14.'],
                'entry_fee' => ['Biaya pendaftaran per tim (Rp)', 'money'],
                'contact' => ['Kontak resmi panitia', 'text', 80],
                'rules' => ['Ketentuan pendaftaran tim', 'textarea', 2000],
            ],
            'coaches' => [
                'birth_place' => ['Tempat lahir', 'text', 120],
                'birth_date' => ['Tanggal lahir', 'date'],
                'summary' => ['Bio singkat untuk kartu', 'textarea', 180],
                'groups' => ['Kelompok usia binaan', 'text', 120],
                'playing_experience' => ['Pengalaman bermain', 'repeat', [
                    'role' => ['Posisi atau peran', 'text', 180, true],
                    ...self::COACH_EXPERIENCE_DETAILS,
                ], 'Tambah pengalaman bermain'],
                'teaching_experience' => ['Pengalaman mengajar', 'repeat', [
                    'role' => ['Jabatan atau peran', 'text', 180, true],
                    ...self::COACH_EXPERIENCE_DETAILS,
                ], 'Tambah pengalaman mengajar'],
                'social_links' => ['Media sosial', 'repeat', [
                    'platform' => ['Platform', 'select', ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'x' => 'X', 'website' => 'Website'], true],
                    'handle' => ['Nama akun', 'text', 100, false],
                    'url' => ['Tautan profil', 'url', 500, true],
                ], 'Tambah akun'],
                'visibility' => ['Publikasi profil', 'select', ['draft' => 'Draf', 'published' => 'Siap tampil', 'archived' => 'Arsip']],
            ],
            default => [],
        };

        if ($fields) $fields['image_alt'] = ['Deskripsi gambar', 'text', 160, 'Jelaskan isi foto untuk pembaca layar.'];
        return $fields;
    }

    public static function coachExperienceGroups(array $profile): array
    {
        $groups = ['playing_experience' => [], 'teaching_experience' => []];
        foreach (self::coachCareer($profile) as $entry) {
            $category = preg_match('/\b(pelatih|melatih|pengajar|mengajar|coach|coaching|trainer|instruktur)\b/iu', $entry['role'] ?? '')
                ? 'teaching_experience' : 'playing_experience';
            $groups[$category][] = $entry;
        }

        return array_replace($groups, array_intersect_key($profile, $groups));
    }

    private static function coachCareer(array $profile): array
    {
        if (array_key_exists('career', $profile)) return $profile['career'] ?? [];

        $lines = preg_split('/\R/u', trim((string) ($profile['experiences'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return array_map(function (string $line): array {
            $parts = explode(" \u{00B7} ", $line, 3);
            if (count($parts) !== 3) return ['role' => $line];
            return ['period' => $parts[0], 'organization' => $parts[1], 'role' => $parts[2]];
        }, $lines);
    }
}
