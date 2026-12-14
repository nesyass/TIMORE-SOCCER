<?php

namespace Database\Seeders;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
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
            $student = AdminRecord::firstOrCreate(
                ['section' => 'students', 'subtitle' => 'DEMO-PORTAL-SISWA'],
                ['title' => 'Siswa Simulasi Portal', 'status' => 'active', 'date' => '2026-11-01']
            );

            $payload = $student->payload ?? [];
            $previousAge = StudentClassHistory::classAge($payload['group'] ?? null, $student->subtitle);
            $payload['group'] = 'U-10';
            $payload['birth_date'] ??= '2016-05-14';
            $payload['whatsapp'] ??= '+1 202 555 0199';
            $student->update(['payload' => $payload]);
            StudentClassHistory::sync($student, $previousAge, $student->status === 'active');
            if (!$student->account()->exists()) {
                AdminStudentAccount::issueFor($student);
            }

            return $student;
        }, 3);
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

    }
}
