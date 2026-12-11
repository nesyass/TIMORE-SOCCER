<?php

namespace Database\Seeders;

use App\Models\AdminRecord;
use App\Services\StudentClassHistory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdminStudentPortalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) {
            return;
        }

        $student = DB::transaction(function () {
            $student = AdminRecord::where('section', 'students')->lockForUpdate()->find(1);
            if (!$student) return null;

            $payload = $student->payload ?? [];
            $previousAge = StudentClassHistory::classAge($payload['group'] ?? null, $student->subtitle);
            $payload['group'] = 'U-10';
            $payload['birth_date'] ??= '2016-05-14';
            $payload['address'] ??= 'Jl. Kemakmuran No. 18, Kel. Indonesiana, Tidore';
            $payload['whatsapp'] ??= '0812-4012-8899';
            $student->update(['payload' => $payload]);
            StudentClassHistory::sync($student, $previousAge, $student->status === 'active');

            return $student;
        }, 3);
        if (!$student) return;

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

        if ($account = $student->account) {
            $account->forceFill([
                'password' => 'SiswaTimore2026!',
                'must_change_password' => false,
            ])->save();
        }
    }
}
