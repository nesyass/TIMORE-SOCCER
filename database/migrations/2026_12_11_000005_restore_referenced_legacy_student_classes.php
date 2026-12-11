<?php

use App\Services\StudentClassHistory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function () {
            $classes = DB::table('student_classes')->pluck('age')->flip();
            $missing = [];
            DB::table('records')->whereIn('section', ['students', 'attendances', 'registrations', 'schedules'])
                ->select('id', 'section', 'status', 'subtitle', 'payload')
                ->chunkById(200, function ($records) use ($classes, &$missing) {
                    foreach ($records as $record) {
                        $group = data_get(json_decode($record->payload ?? '[]', true), 'group');
                        $age = StudentClassHistory::classAge($group, $record->section === 'students' ? $record->subtitle : null);
                        if (!$age || $classes->has($age)) continue;
                        $inUse = match ($record->section) {
                            'students', 'schedules' => $record->status === 'active',
                            'registrations' => in_array($record->status, ['new', 'waiting_payment'], true),
                            default => false,
                        };
                        $missing[$age] = ($missing[$age] ?? false) || $inUse;
                    }
                });

            foreach ($missing as $age => $inUse) {
                DB::table('student_classes')->insert(['age' => $age, 'archived_at' => $inUse ? null : now()]);
            }

            DB::table('records as student')->where('student.section', 'students')
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('student_class_assignments')->whereColumn('student_id', 'student.id'))
                ->select('student.id', 'student.status', 'student.date', 'student.subtitle', 'student.payload')
                ->chunkById(200, function ($students) use ($missing) {
                    foreach ($students as $student) {
                        $age = StudentClassHistory::classAge(data_get(json_decode($student->payload ?? '[]', true), 'group'), $student->subtitle);
                        if (!isset($missing[$age])) continue;
                        DB::table('student_class_assignments')->insert([
                            'student_id' => $student->id,
                            'class_age' => $age,
                            'effective_on' => $student->date ?? StudentClassHistory::LEGACY_START,
                            'active' => $student->status === 'active',
                        ]);
                    }
                }, 'student.id', 'id');

            foreach (array_keys($missing) as $age) {
                DB::table('records')->where('section', 'attendances')->whereNull('attendance_class_age')
                    ->whereIn('payload->group', ['U-'.$age, 'U'.$age])->update(['attendance_class_age' => $age]);
                StudentClassHistory::moveTodayAttendance(
                    DB::table('student_class_assignments')->where('class_age', $age)->where('active', true)->select('student_id'),
                    $age
                );
            }
        }, 3);
    }

    public function down(): void
    {
        // Keep recovered class identities and attendance history on rollback.
    }
};
