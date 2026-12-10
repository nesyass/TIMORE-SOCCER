<?php

namespace Database\Seeders;

use App\Models\AdminRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdminDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) {
            $this->command?->warn('Data demo hanya dapat ditambahkan pada lingkungan lokal.');
            return;
        }

        $sections = [
            'students' => [
                ['Arka Pradipta', 'U-10 · sayap kanan', 'active', -42],
                ['Nara Maheswari', 'U-12 · gelandang', 'active', -35],
                ['Bima Adikara', 'U-12 · penjaga gawang', 'active', -28],
                ['Sena Wicaksana', 'U-14 · bek tengah', 'active', -22],
                ['Raka Baskara', 'U-10 · penyerang', 'inactive', -16],
            ],
            'coaches' => [
                ['Damar Prasetya', 'Pelatih kepala · U-12', 'active', -45],
                ['Laras Wening', 'Pelatih teknik · U-10', 'active', -38],
                ['Bayu Cakrawala', 'Pelatih penjaga gawang · U-14', 'active', -31],
            ],
            'schedules' => [
                ['Latihan dasar U-10', 'Sabtu 08.00–09.30 · Lapangan A', 'active'],
                ['Latihan teknik U-12', 'Sabtu 10.00–11.30 · Lapangan A', 'active'],
                ['Latihan taktik U-14', 'Minggu 08.00–10.00 · Lapangan B', 'active'],
            ],
            'tournaments' => [
                // Subtitle turnamen = nama lokasi/lapangan (sesuai form admin); deskripsi ada di $tournamentSummaries.
                ['Timore Junior Cup U-12', 'Lapangan A', 'published', 28],
                ['Timore Festival Bola U-10', 'Lapangan B', 'draft', 56],
                ['Timore Friendly Series U-14', 'Lapangan A', 'archived', -21],
            ],
            'team-registrations' => [
                ['SSB Garuda Muda U-12', 'Timore Junior Cup U-12 · tim eksternal', 'waiting_payment', -1],
                ['SSB Cakrawala U-12', 'Timore Junior Cup U-12 · tim eksternal', 'expired', -3],
                ['SSB Bintang Selatan U-12', 'Timore Junior Cup U-12 · tim eksternal', 'active', -5],
            ],
            'cashbook' => [
                ['Iuran latihan kelompok U-12', 'Penerimaan iuran bulanan', 'income', -10, 750000],
                ['Kontribusi kegiatan persahabatan', 'Penerimaan kegiatan U-14', 'income', -8, 450000],
                ['Sewa Lapangan B', 'Latihan akhir pekan', 'expense', -6, 300000],
                ['Pembelian rompi latihan', '12 rompi untuk kelompok U-10', 'expense', -3, 180000],
            ],
            'dues' => [
                ['Arka Pradipta · iuran bulan ini', 'U-10 · pembayaran tercatat', 'paid', -8, 150000],
                ['Nara Maheswari · iuran bulan ini', 'U-12 · menunggu pembayaran', 'unpaid', 5, 150000],
                ['Bima Adikara · iuran bulan ini', 'U-12 · pembayaran tercatat', 'paid', -4, 150000],
            ],
            'certificates' => [
                ['Bima Adikara', 'Partisipasi Timore Friendly Series · TSS-DEMO-001', 'published', -18],
                ['Sena Wicaksana', 'Partisipasi Timore Friendly Series · TSS-DEMO-002', 'draft', -17],
            ],
            'achievements' => [
                ['Juara II Festival Sepak Bola Usia Dini', 'Skuad U-12 · Festival Lapangan Merdeka', 'published', -28],
                ['Penghargaan Fair Play', 'Skuad U-14 · Timore Friendly Series', 'published', -21],
            ],
            'registrations' => [
                ['Aksa Mandala', 'U-10 · formulir masuk', 'waiting_payment', -6, 250000],
                ['Kirana Aulia', 'U-12 · menunggu konfirmasi pembayaran', 'waiting_payment', -4, 250000],
                ['Galih Samudra', 'U-14 · melewati batas konfirmasi', 'expired', -3, 250000],
                ['Tara Ambar', 'U-10 · menunggu pembayaran', 'waiting_payment', -2, 250000],
                ['Rafi Dananjaya', 'U-12 · siap untuk simulasi verifikasi', 'waiting_payment', 0, 250000, 'Simulasi presentasi. Konfirmasi pembayaran untuk menambahkan satu siswa dan satu transaksi pemasukan.'],
            ],
        ];

        $tournamentSummaries = [
            'Timore Junior Cup U-12' => 'Turnamen antarsekolah bola kategori U-12 yang diselenggarakan Timore Soccer School.',
            'Timore Festival Bola U-10' => 'Festival mini soccer kategori U-10 yang diselenggarakan Timore Soccer School.',
            'Timore Friendly Series U-14' => 'Turnamen persahabatan kategori U-14 yang diselenggarakan Timore Soccer School.',
        ];

        $today = today();
        $createdAt = now()->subMinutes(array_sum(array_map('count', $sections)));

        DB::transaction(function () use ($sections, $tournamentSummaries, $today, $createdAt): void {
            foreach ($sections as $section => $entries) {
                foreach ($entries as $entry) {
                    [$title, $subtitle, $status] = $entry;
                    $dateOffset = $entry[3] ?? null;
                    $timestamp = $createdAt->addMinute()->copy();
                    $student = $section === 'dues'
                        ? AdminRecord::where('section', 'students')->where('title', strstr($title, ' ·', true))->first()
                        : null;

                    AdminRecord::firstOrCreate(
                        ['section' => $section, 'title' => $title],
                        [
                            'subtitle' => $subtitle,
                            'status' => $status,
                            'date' => $dateOffset === null ? null : $today->copy()->addDays($dateOffset),
                            'amount' => $entry[4] ?? null,
                            'student_id' => $student?->id,
                            'billing_month' => $student ? $today->copy()->startOfMonth() : null,
                            'payload' => ['notes' => 'Data fiktif untuk presentasi. '.($entry[5] ?? '')]
                                + ($section === 'tournaments' ? ['content' => [
                                    'summary' => $tournamentSummaries[$title] ?? null,
                                    'organizer' => 'Timore Soccer School',
                                    'event_status' => ($dateOffset ?? 0) < 0 ? 'finished' : 'upcoming',
                                    // Kategori & biaya wajib untuk turnamen.
                                    'categories' => preg_match('/\bU-?\d+\b/i', $title, $age) ? strtoupper($age[0]) : 'U-10, U-12',
                                    'entry_fee' => '250000',
                                ]] : []),
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ]
                    );
                }
            }
        });
    }
}
