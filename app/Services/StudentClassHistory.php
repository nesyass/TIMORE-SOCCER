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

        // A transfer applies to the whole school week, but never before admission
        // or reactivation. New registrations and changes of status use their actual day.
        $transfer = $active && $wasActive && $previousAge && $previousAge !== $age;
        $effective = $today;
        if ($transfer) {
            $effective = max(
                today('Asia/Jayapura')->startOfWeek(1)->toDateString(),
                $student->date?->toDateString() ?? self::LEGACY_START,
                $latest?->effective_on ?? self::LEGACY_START
            );
        }

        if (!$latest && $previousAge && AdminStudentClass::whereKey($previousAge)->exists()) {
            $baseline = $student->date?->toDateString() ?? self::LEGACY_START;
            if ($baseline < $effective) {
                DB::table('student_class_assignments')->insert([
                    'student_id' => $student->id, 'class_age' => $previousAge, 'effective_on' => $baseline, 'active' => $wasActive,
                ]);
            }
        }
        if (!$latest || (int) $latest->class_age !== $age || (bool) $latest->active !== $active) {
            DB::table('student_class_assignments')->upsert([
                ['student_id' => $student->id, 'class_age' => $age, 'effective_on' => $effective, 'active' => $active],
            ], ['student_id', 'effective_on'], ['class_age', 'active']);
        }
        if ($transfer) {
            self::alignWeeklyMarks($student->id, $age, $effective, $today);
        }
    }

    private static function alignWeeklyMarks(int $studentId, int $age, string $from, string $today): void
    {
        $marks = AdminRecord::where('section', 'attendances')->where('student_id', $studentId)
            ->whereBetween('date', [$from, $today])->whereNotNull('daily_attendance_student_id')
            ->where(fn ($q) => $q->whereNull('attendance_class_age')->orWhere('attendance_class_age', '!=', $age)->orWhere('payload->history_only', true))
            ->lockForUpdate()->get();
        if ($marks->isEmpty()) return;

        $sessions = AdminRecord::where('section', 'schedules')->where('status', 'active')
            ->with(['scheduleHolidays' => fn ($query) => $query->whereBetween('session_date', [$from, $today])])
            ->orderBy('id')
            ->get()
            ->filter(fn ($schedule) => self::classAge($schedule->scheduleGroup()) === $age)
            ->sortBy(fn ($schedule) => [$schedule->scheduleFormValues()['start_time'] ?? '99:99', $schedule->id])
            ->values();
        $usedByDate = [];
        foreach ($marks as $mark) {
            $dayKey = $mark->date->toDateString();
            $daySessions = $sessions->filter(fn ($session) => $session->runsOn($mark->date)
                && !$session->scheduleHolidays->contains(fn ($holiday) => $holiday->session_date->isSameDay($mark->date)))
                ->values();
            $target = $daySessions->first(fn ($session) => !isset($usedByDate[$dayKey][$session->id]));
            // Never create attendance for a holiday or a day without training, and never collide on a target session.
            if (!$target) {
                $mark->update(['payload' => [...$mark->payload, 'history_only' => true]]);
                continue;
            }
            $usedByDate[$dayKey][$target->id] = true;
            $sessionTitle = trim((string) $target->title) !== '' ? trim((string) $target->title) : 'Latihan U'.$age;
            $mark->update([
                'attendance_class_age' => $age,
                'title' => $sessionTitle,
                'subtitle' => $target->scheduleSlot()['time'],
                'payload' => [...$mark->payload, 'schedule_id' => $target->id, 'group' => 'U-'.$age,
                    'history_only' => false, 'original_class_age' => $mark->payload['original_class_age'] ?? $mark->attendance_class_age],
            ]);
        }
    }

    // Used by legacy migrations only.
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
