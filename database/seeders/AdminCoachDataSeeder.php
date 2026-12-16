<?php

namespace Database\Seeders;

use App\Models\AdminRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class AdminCoachDataSeeder extends Seeder
{
    public function run(): void
    {
        $dummyTitles = [
            'Damar Prasetya',
            'Laras Wening',
            'Bayu Cakrawala',
            'Satria Pelangi',
            'Reni Lazuardi',
            'Fikri Angkasa',
            'Vina Aditya',
            'Ari Samudranta',
        ];

        AdminRecord::where('section', 'coaches')
            ->whereIn('title', $dummyTitles)
            ->delete();

        $coaches = [
            [
                'title' => 'Achmad Ishak',
                'subtitle' => 'Pelatih Kepala',
                'cover' => 'coach-achmad-ishak.jpg',
                'visibility' => 'published',
                'birth_place' => 'Tidore',
                'birth_date' => '1987-10-26',
                'summary' => 'Pelatih Kepala Timore Soccer School dengan pengalaman bermain di Persiter Junior dan Persikota Tidore.',
                'playing_experience' => [
                    ['role' => 'Pemain', 'organization' => 'Persiter Junior'],
                    ['role' => 'Pemain', 'organization' => 'Persikota Tidore'],
                ],
                'order_offset' => 4,
            ],
            [
                'title' => 'Muhammad Hamzah',
                'subtitle' => 'Pelatih Teknik',
                'cover' => 'coach-muhammad-hamzah.jpg',
                'visibility' => 'published',
                'birth_place' => 'Tidore',
                'birth_date' => '1986-01-01',
                'summary' => 'Pelatih Teknik Timore Soccer School dengan rekam jejak bermain di berbagai klub nasional.',
                'playing_experience' => [
                    ['role' => 'Pemain', 'organization' => 'Persiter Ternate'],
                    ['role' => 'Pemain', 'organization' => 'Persibo Bojonegoro'],
                    ['role' => 'Pemain', 'organization' => 'Persebaya Surabaya'],
                    ['role' => 'Pemain', 'organization' => 'Persiwa Wamena'],
                    ['role' => 'Pemain', 'organization' => 'Sriwijaya FC Palembang'],
                ],
                'order_offset' => 3,
            ],
            [
                'title' => 'Yusuf Hamzah',
                'subtitle' => 'Pelatih Teknik',
                'cover' => 'coach-yusuf-hamzah.jpg',
                'visibility' => 'published',
                'birth_place' => 'Tidore',
                'birth_date' => '1988-07-11',
                'summary' => 'Pelatih Teknik Timore Soccer School dengan pengalaman bermain di Persikota Tidore.',
                'playing_experience' => [
                    ['role' => 'Pemain', 'organization' => 'Persikota Tidore'],
                ],
                'order_offset' => 2,
            ],
            [
                'title' => 'Hayatudin Ishak',
                'subtitle' => 'Pelatih Kiper',
                'cover' => 'coach-hayatudin-ishak.jpg',
                'visibility' => 'published',
                'birth_place' => 'Tidore',
                'birth_date' => '1992-11-19',
                'summary' => 'Pelatih Kiper Timore Soccer School yang berfokus pada pembinaan teknik dasar dan refleks penjaga gawang.',
                'playing_experience' => [],
                'order_offset' => 1,
            ],
            [
                'title' => 'A. Hamid Abd. Kader',
                'subtitle' => 'Pelatih Teknik',
                'cover' => null,
                'visibility' => 'archived',
                'birth_place' => 'Tidore',
                'birth_date' => '1990-12-22',
                'summary' => 'Pelatih Teknik Timore Soccer School dengan pengalaman bermain di Persikota Tidore dan Persiter Junior.',
                'playing_experience' => [
                    ['role' => 'Pemain', 'organization' => 'Persikota Tidore'],
                    ['role' => 'Pemain', 'organization' => 'Persiter Junior'],
                ],
                'order_offset' => 0,
            ],
        ];

        $baseTime = Carbon::now('UTC');

        foreach ($coaches as $item) {
            $coverPath = null;
            if ($item['cover']) {
                $relative = 'record-covers/'.$item['cover'];
                $source = database_path('seeders/assets/coaches/'.$item['cover']);
                if (File::exists($source)) {
                    Storage::disk('local')->put($relative, File::get($source));
                    $coverPath = $relative;
                } elseif (Storage::disk('local')->exists($relative)) {
                    $coverPath = $relative;
                }
            }

            $payload = [
                'notes' => 'Sumber data: DATA PELATIH TSS.pdf',
                'content' => [
                    'birth_place' => $item['birth_place'],
                    'birth_date' => $item['birth_date'],
                    'summary' => $item['summary'],
                    'playing_experience' => $item['playing_experience'],
                    'teaching_experience' => [],
                    'visibility' => $item['visibility'],
                    'image_alt' => 'Foto resmi '.$item['title'].' - '.$item['subtitle'].' Timore Soccer School',
                ],
            ];
            if ($coverPath) {
                $payload['cover'] = $coverPath;
            }

            $record = AdminRecord::firstOrNew([
                'section' => 'coaches',
                'title' => $item['title'],
            ]);
            $record->subtitle = $item['subtitle'];
            $record->status = 'active';
            $record->date = $item['birth_date'];
            $record->payload = $payload;
            $record->created_at = $record->created_at ?? $baseTime;
            $record->updated_at = $baseTime->copy()->addMinutes($item['order_offset']);
            $record->timestamps = false;
            $record->save();
        }
    }
}
