<?php

namespace Database\Seeders;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\User;
use App\Services\AdminManualPayment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AdminShowcaseSeeder extends Seeder
{
    private const NOTE = 'Data fiktif untuk presentasi.';

    public function run(): void
    {
        if (!app()->environment('local')) {
            $this->command?->warn('Data presentasi hanya tersedia di lingkungan lokal.');
            return;
        }

        $adminId = User::where('is_admin', true)->orderBy('id')->value('id');
        if ($adminId === null) {
            throw new RuntimeException('Jalankan AdminSeeder untuk menyiapkan admin lokal.');
        }

        $receipt = $this->demoReceipt();

        DB::transaction(function () use ($adminId, $receipt): void {
            $now = now('Asia/Jayapura');
            $month = $now->copy()->startOfMonth()->toDateString();
            $this->removeRedundantExpiredExamples();

            $this->registration('Nadia Arunika', 'U-10', 'waiting_payment', $now->copy()->subHour(), 101);
            $this->registration('Bagas Nawasena', 'U-14', 'expired', $now->copy()->subHours(30), 102);

            foreach ([
                ['Reno Kinasih', 'U-8', 'active', 1, 'paid'],
                ['Tania Pranala', 'U-12', 'active', 2, 'unpaid'],
                ['Miko Sembada', 'U-14', 'active', 3, null],
                ['Laras Amartya', 'U-16', 'inactive', 4, null],
            ] as $index => [$name, $group, $status, $monthsAgo, $dueStatus]) {
                $submitted = $now->copy()->startOfMonth()->subMonths($monthsAgo)->addDays(9)->setTime(10, 0);
                $registration = $this->registration($name, $group, 'active', $submitted, 110 + $index);
                $this->postPayment($registration, $submitted->copy()->addHour(), $adminId, $receipt);

                $student = AdminRecord::firstOrCreate(
                    ['section' => 'students', 'subtitle' => 'REG-'.$registration->id],
                    [
                        'title' => $name, 'status' => $status, 'date' => $submitted->toDateString(),
                        'payload' => [
                            'notes' => self::NOTE, 'registration_id' => $registration->id,
                            'group' => $group, 'whatsapp' => $registration->payload['whatsapp'],
                        ],
                    ],
                );
                if (!$student->account()->exists()) {
                    AdminStudentAccount::issueFor($student);
                }
                if ($dueStatus !== null) {
                    $this->addDue($student, $month, $dueStatus);
                    $this->addDue($student, $now->copy()->startOfMonth()->subMonth()->toDateString(), 'paid');
                }
            }

            $this->seedActivities($now, $adminId, $receipt);
            $this->seedContent();
        });
    }

    private function removeRedundantExpiredExamples(): void
    {
        AdminRecord::where('section', 'registrations')
            ->whereIn('title', ['Aksa Mandala', 'Galih Samudra'])
            ->where('status', 'expired')
            ->where('payload->notes', self::NOTE)
            ->whereNull('payload->payment_receipt')
            ->whereNull('payload->paid_at')
            ->delete();
    }

    private function registration(string $name, string $group, string $status, Carbon $submitted, int $phone): AdminRecord
    {
        $record = $this->fixture('registrations', $name);
        // Keep a registration which was verified during an earlier demo.
        if ($record->exists && $record->status === 'active') {
            return $record;
        }

        $record->fill([
            'subtitle' => $group.' · Pendaftaran demo', 'status' => $status,
            'amount' => 250000, 'date' => $submitted->toDateString(),
            'payload' => ['notes' => self::NOTE, 'group' => $group, 'whatsapp' => sprintf('+1 202 555 %04d', $phone)],
        ]);
        $record->created_at = $submitted->copy()->utc();
        $record->save();

        return $record;
    }

    private function postPayment(AdminRecord $source, Carbon $paidAt, int $adminId, string $receipt): void
    {
        $payment = [
            'amount' => $source->amount, 'date' => $paidAt->toDateString(),
            'payload' => [
                ...$source->payload, 'paid_at' => $paidAt->copy()->utc()->toIso8601String(),
                'verified_at' => $paidAt->copy()->utc()->toIso8601String(),
                'verified_by' => $adminId, 'payment_receipt' => $receipt,
            ],
        ];
        if (!data_get($source->payload, 'paid_at')) {
            $source->update(['payload' => $payment['payload']]);
        }
        AdminManualPayment::postIncome($source, $payment);
    }

    private function addDue(AdminRecord $student, string $month, string $status): void
    {
        $due = AdminRecord::firstOrCreate(
            ['section' => 'dues', 'student_id' => $student->id, 'billing_month' => $month],
            [
                'title' => $student->title, 'status' => $status, 'amount' => 150000, 'date' => $month,
                'payload' => ['notes' => self::NOTE, 'paid_on' => $status === 'paid' ? $month : null],
            ],
        );

        if ($due->status === 'paid') {
            AdminRecord::firstOrCreate(['section' => 'cashbook', 'subtitle' => 'IURAN-'.$due->id], [
                'title' => 'Iuran '.$student->title, 'status' => 'income', 'amount' => $due->amount,
                'date' => $due->payload['paid_on'], 'payload' => ['dues_id' => $due->id, 'notes' => self::NOTE],
            ]);
        }
    }

    private function seedActivities(Carbon $now, int $adminId, string $receipt): void
    {
        $saturday = $now->copy()->next('Saturday');
        $this->saveFixture('schedules', 'Latihan teknik U-12', 'Sabtu 10.00–11.30 WIT · Lapangan A', 'active',
            notes: 'Jadwal mingguan tetap untuk kelompok U-12.');
        $this->saveFixture('schedule-changes', 'Pemindahan latihan U-12', 'Sabtu 10.00–11.30 WIT · Lapangan B', 'scheduled',
            $saturday->toDateString(), notes: 'Lapangan A sedang dirawat. Sesi berikutnya kembali ke jadwal rutin.');
        $this->saveFixture('schedule-changes', 'Latihan U-8 dibatalkan', 'Lapangan B', 'cancelled',
            $now->copy()->subDays(4)->toDateString(), notes: 'Pembatalan satu sesi karena hujan lebat.');
        $this->saveFixture('schedule-changes', 'Sesi pengganti U-10 selesai', 'Lapangan A', 'completed',
            $now->copy()->subDays(6)->toDateString(), notes: 'Sesi pengganti telah dilaksanakan.');

        $this->saveFixture('events', 'Klinik Teknik Dasar', 'Lapangan A', 'published', $now->copy()->addDays(4)->toDateString(), [
            'event_type' => 'workshop', 'event_status' => 'upcoming', 'start_time' => '08:00',
            'organizer' => 'Timore Soccer School', 'summary' => 'Klinik pengenalan kontrol bola dan koordinasi pemain usia dini.',
        ]);
        $this->saveFixture('tournaments', 'Timore Festival Bola U-10', 'Lapangan B', 'draft',
            $now->copy()->addDays(45)->toDateString(), [
                'event_status' => 'upcoming', 'categories' => 'U-10', 'organizer' => 'Timore Soccer School',
            ]);

        $tournament = $this->saveFixture('tournaments', 'Piala Tunas Timore', 'Lapangan A', 'published',
            $now->copy()->addDays(15)->toDateString(), [
                'summary' => 'Turnamen antarsekolah sepak bola kategori U-10 dan U-12.',
                'event_status' => 'upcoming', 'start_time' => '08:00', 'organizer' => 'Timore Soccer School',
                'opens_on' => $now->copy()->subDays(5)->toDateString(), 'closes_on' => $now->copy()->addDays(9)->toDateString(),
                'categories' => 'U-10, U-12', 'entry_fee' => 250000, 'registration_open' => true,
                'rules' => 'Satu pendaftaran untuk setiap tim dan kategori. Pembayaran dikonfirmasi panitia.',
            ]);

        foreach ([
            ['Garuda Muda A', 'SSB Garuda Muda', 'U-12', 'payment_review', 45],
            ['Ombak Timur U-10', 'SSB Ombak Timur', 'U-10', 'waiting_payment', 90],
            ['Garuda Muda B', 'SSB Garuda Muda', 'U-12', 'active', 360],
            ['Tunas Bukit U-10', 'SSB Tunas Bukit', 'U-10', 'expired', 1800],
            ['Arunika U-12', 'SSB Arunika', 'U-12', 'cancelled', 2400],
        ] as $index => [$team, $club, $category, $status, $minutes]) {
            $submitted = $now->copy()->subMinutes($minutes);
            $key = $tournament->teamEntryKey($club, $team, $category);
            $entry = $tournament->teamEntries()->firstOrNew(['section' => 'team-registrations', 'team_entry_key' => $key]);
            if (!$entry->exists || ($entry->status !== 'active' && data_get($entry->payload, 'notes') === self::NOTE)) {
                $entry->fill([
                    'title' => $team, 'subtitle' => $club, 'status' => $status, 'amount' => 250000,
                    'date' => $submitted->toDateString(),
                    'payload' => [
                        'notes' => self::NOTE, 'category' => $category, 'contact_name' => 'Perwakilan '.$club,
                        'whatsapp' => sprintf('+1 202 555 %04d', 160 + $index),
                    ],
                ]);
                $entry->created_at = $submitted->copy()->utc();
                $tournament->teamEntries()->save($entry);
            }
            if ($status === 'active' && $entry->status === 'active' && data_get($entry->payload, 'notes') === self::NOTE) {
                $this->postPayment($entry, $entry->created_at->copy()->timezone('Asia/Jayapura')->addHour(), $adminId, $receipt);
                if (!data_get($entry->payload, 'payment_receipt')) {
                    $entry->update(['payload' => [...$entry->payload, 'payment_receipt' => $receipt]]);
                }
            }
        }

        $expense = $this->saveFixture('cashbook', 'Sewa Lapangan B', 'Latihan akhir pekan', 'expense', $now->toDateString());
        $expense->update(['amount' => 300000]);
    }

    private function seedContent(): void
    {
        $this->saveFixture('coaches', 'Ari Samudranta', 'Pelatih teknik usia dini', 'active', content: [
            'summary' => 'Mendampingi latihan teknik dasar dan koordinasi pemain muda.',
            'specialties' => 'Kontrol bola dan koordinasi', 'groups' => 'U-8, U-10', 'visibility' => 'published',
            'career' => [['role' => 'Asisten pelatih', 'organization' => 'Akademi Nusantara (fiktif)', 'period' => '2023–2025']],
            'social_links' => [['platform' => 'website', 'handle' => 'Profil demo', 'url' => 'https://example.com/ari']],
            'licenses' => 'Lisensi pelatih tingkat dasar (contoh data)',
        ]);
        $this->saveFixture('achievements', 'Penghargaan Tim Paling Sportif', 'Festival Bola Pesisir', 'published', content: [
            'ranking' => 'Fair Play', 'category' => 'U-12', 'location' => 'Lapangan Pesisir',
            'coach' => 'Ari Samudranta', 'summary' => 'Apresiasi untuk sportivitas dan kerja sama tim selama festival.',
        ]);
        $this->saveFixture('articles', 'Pendaftaran Piala Tunas Timore', 'Informasi untuk SSB eksternal', 'published', content: [
            'summary' => 'Informasi kategori dan proses pendaftaran tim untuk Piala Tunas Timore.',
            'category' => 'turnamen', 'author' => 'Tim Publikasi TSS',
        ], notes: 'Perwakilan SSB dapat mendaftarkan tim U-10 dan U-12. Panitia memeriksa pembayaran sebelum mengaktifkan pendaftaran.');
        $this->saveFixture('articles', 'Liputan klinik teknik dasar', 'Bahan publikasi tim media', 'draft', content: [
            'summary' => 'Catatan persiapan liputan kegiatan kelompok usia dini.', 'category' => 'kegiatan',
        ]);
        $this->saveFixture('gallery', 'Latihan teknik kelompok U-10', 'Dokumentasi latihan rutin', 'published', content: [
            'summary' => 'Album contoh sesi kontrol bola dan koordinasi.', 'photographer' => 'Tim Media TSS',
        ]);
        $this->saveFixture('site-content', 'Program latihan kelompok usia', 'Beranda', 'published', content: [
            'page' => 'home', 'summary' => 'Latihan mingguan untuk kelompok U-8 hingga U-16.',
            'link_label' => 'Lihat jadwal latihan', 'link_url' => '/jadwal',
        ]);
        $this->saveFixture('certificates', 'Laras Amartya', 'Penyelesaian program U-16 · TSS-DEMO-101', 'published');
        $this->saveFixture('certificates', 'Tania Pranala', 'Partisipasi klinik U-12 · TSS-DEMO-102', 'draft');
    }

    private function fixture(string $section, string $title): AdminRecord
    {
        return AdminRecord::where('section', $section)->where('title', $title)
            ->where('payload->notes', 'like', self::NOTE.'%')->first()
            ?? new AdminRecord(['section' => $section, 'title' => $title]);
    }

    private function saveFixture(
        string $section, string $title, string $subtitle, string $status,
        ?string $date = null, array $content = [], string $notes = '',
    ): AdminRecord {
        $record = $this->fixture($section, $title);
        $payload = [...($record->payload ?? []), 'notes' => trim(self::NOTE.' '.$notes)];
        if ($content !== []) {
            $payload['content'] = [...($payload['content'] ?? []), ...$content];
        }
        $record->fill(['subtitle' => $subtitle, 'status' => $status, 'date' => $date ?? $record->date, 'payload' => $payload]);
        $record->save();

        return $record;
    }

    private function demoReceipt(): string
    {
        $path = 'payment-receipts/timore-demo.png';
        $disk = Storage::disk('local');
        if (!$disk->exists($path)) {
            $image = imagecreatetruecolor(520, 110);
            imagefill($image, 0, 0, imagecolorallocate($image, 244, 245, 247));
            $ink = imagecolorallocate($image, 17, 24, 39);
            imagestring($image, 5, 24, 22, 'TIMORE SOCCER SCHOOL - SIMULASI', $ink);
            imagestring($image, 4, 24, 62, 'Dokumen fiktif. Tidak berlaku sebagai bukti bayar.', $ink);
            ob_start();
            imagepng($image);
            $png = ob_get_clean();
            if (!$disk->put($path, $png)) {
                throw new RuntimeException('Bukti bayar simulasi gagal disimpan.');
            }
        }

        return $path;
    }
}
