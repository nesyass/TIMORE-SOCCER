<?php

namespace App\Services;

use App\Models\AdminRecord;
use App\Models\AdminStudentClass;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StudentClassHistory
{
    public const LEGACY_START = '1000-01-01';

    public static function classAge(?string $group, ?string $subtitle = null): ?int
    {
        $group = trim((string) $group);
        if ($group !== '') {
            return preg_match('/^U-?([1-9][0-9]{0,4})$/iD', $group, $match) && (int) $match[1] <= 65535
                ? (int) $match[1] : null;
        }

        return preg_match('/^U-?([1-9][0-9]{0,4})(?:[^[:alnum:]-]|$)/i', (string) $subtitle, $match)
            && (int) $match[1] <= 65535 ? (int) $match[1] : null;
    }

    // The caller holds the student's row lock and saves the profile in the same transaction.
    public static function sync(AdminRecord $student, ?int $previousAge = null, bool $wasActive = false): void
    {
        $age = self::classAge(data_get($student->payload, 'group'), $student->subtitle);
        if (!$age || !AdminStudentClass::whereKey($age)->exists()) return;

        $active = $student->status === 'active';
        $today = today('Asia/Jayapura')->toDateString();
        $assignments = DB::table('student_class_assignments')->where('student_id', $student->id);
        $latest = (clone $assignments)->orderByDesc('effective_on')->first();

        if (!$latest && $previousAge && AdminStudentClass::whereKey($previousAge)->exists()) {
            $baseline = $student->date?->toDateString() ?? self::LEGACY_START;
            if ($baseline < $today) {
                DB::table('student_class_assignments')->insert([
                    'student_id' => $student->id, 'class_age' => $previousAge, 'effective_on' => $baseline, 'active' => $wasActive,
                ]);
            }
        }
        if (!$latest || (int) $latest->class_age !== $age || (bool) $latest->active !== $active) {
            DB::table('student_class_assignments')->upsert([
                ['student_id' => $student->id, 'class_age' => $age, 'effective_on' => $today, 'active' => $active],
            ], ['student_id', 'effective_on'], ['class_age', 'active']);
        }
        if ($active && $previousAge !== $age) {
            self::moveTodayAttendance([$student->id], $age);
        }
    }

    public static function moveTodayAttendance(array|Builder $students, int $age): void
    {
        DB::table('records')->where('section', 'attendances')->where('date', today('Asia/Jayapura')->toDateString())
            ->whereIn('student_id', $students)->whereNotNull('daily_attendance_student_id')
            ->where(fn ($query) => $query->whereNull('attendance_class_age')->orWhere('attendance_class_age', '!=', $age))
            ->update([
                'attendance_class_age' => $age,
                'title' => 'Latihan U'.$age,
                'payload->group' => 'U-'.$age,
                'updated_at' => now(),
            ]);
    }
}
