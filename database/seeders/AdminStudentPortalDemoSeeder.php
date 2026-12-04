<?php

namespace Database\Seeders;

use App\Models\AdminRecord;
use Illuminate\Database\Seeder;

class AdminStudentPortalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) {
            return;
        }

        $student = AdminRecord::where('section', 'students')->find(1);
        if (!$student) {
            return;
        }

        $payload = $student->payload ?? [];
        $payload['group'] = 'U-10';
        $payload['birth_date'] = $payload['birth_date'] ?? '2016-05-14';
        $payload['address'] = $payload['address'] ?? 'Jl. Kemakmuran No. 18, Kel. Indonesiana, Tidore';
        $payload['whatsapp'] = $payload['whatsapp'] ?? '0812-4012-8899';
        $student->update(['payload' => $payload]);

        AdminRecord::firstOrCreate(
            ['section' => 'dues', 'student_id' => $student->id, 'billing_month' => '2026-11-01'],
            [
                'title' => $student->title.' · iuran November',
                'status' => 'unpaid',
                'amount' => 150000,
                'date' => '2026-11-01',
                'payload' => ['notes' => 'Tagihan simulasi portal siswa.'],
            ]
        );

        $attendances = [
            ['Latihan Dasar U-10 (Sabtu Pagi)', 'Lapangan A · Pelatih Achmad Ishak', 'present', '2026-11-28'],
            ['Latihan Penyelesaian U-10', 'Lapangan B · Pelatih Muhammad Hamzah', 'present', '2026-11-21'],
            ['Latihan Dasar U-10 (Izin)', 'Izin keperluan keluarga', 'excused', '2026-11-14'],
        ];
        foreach ($attendances as [$title, $subtitle, $status, $date]) {
            AdminRecord::firstOrCreate(
                ['section' => 'attendances', 'student_id' => $student->id, 'title' => $title, 'date' => $date],
                ['subtitle' => $subtitle, 'status' => $status]
            );
        }

        AdminRecord::firstOrCreate(
            ['section' => 'certificates', 'status' => 'published', 'title' => $student->title],
            [
                'student_id' => $student->id,
                'subtitle' => 'Sertifikat Partisipasi Timore Grassroots Series U-10',
                'date' => '2026-11-20',
                'payload' => ['notes' => 'Diterbitkan resmi oleh Timore Soccer School.'],
            ]
        );

        if ($account = $student->account) {
            $account->forceFill([
                'password' => 'SiswaTimore2026!',
                'must_change_password' => false,
            ])->save();
        }
    }
}
