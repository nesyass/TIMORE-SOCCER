<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\AdminStudentClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminAttendanceController extends Controller
{
    private const STATUSES = ['present' => 'Hadir', 'excused' => 'Izin', 'sick' => 'Sakit', 'absent' => 'Alpa'];

    public function index(Request $request)
    {
        $classes = AdminStudentClass::orderBy('age')->get()->keyBy(fn ($class) => $class->code());
        $class = $request->query('class', $classes->first(fn ($item) => !$item->archived_at)?->code());
        $selected = is_string($class) ? $classes->get($class) : null;
        $filter = Validator::make($request->query(), ['date' => $this->dateRules(false)]);
        if ($filter->fails()) {
            return redirect()->route('admin.attendances.index', ['class' => $selected?->code()])->withErrors($filter);
        }
        $date = $filter->validated()['date'] ?? today('Asia/Jayapura')->toDateString();
        $day = Carbon::parse($date, 'Asia/Jayapura')->locale('id')->translatedFormat('l, d F Y');
        $statuses = self::STATUSES;
        $sessionDay = Carbon::parse($date, 'Asia/Jayapura')->locale('id');
        $weeklyDates = [];
        $today = today('Asia/Jayapura');
        // Show recent 8 weeks by default; selecting an older week recenters the window.
        for ($week = 4; $week >= -8; $week--) {
            $candidate = $sessionDay->copy()->addWeeks($week);
            if ($candidate->gt($today) || $candidate->year < 1000) continue;
            $weeklyDates[$candidate->toDateString()] = $candidate->translatedFormat('l, d M Y');
        }
        $activeSessions = $selected ? $this->activeSessions($selected, $date) : collect();
        $hasTraining = $activeSessions->isNotEmpty();
        $requestedSchedule = $request->query('schedule');
        $selectedSchedule = $hasTraining
            ? ($activeSessions->firstWhere('id', is_scalar($requestedSchedule) && ctype_digit((string) $requestedSchedule) ? (int) $requestedSchedule : 0) ?? $activeSessions->first())
            : null;
        $allowLegacyFallback = $selectedSchedule && $selectedSchedule->is($activeSessions->first());
        $students = $selected ? $this->roster($selected, $date)->with('account:id,student_id,username')->orderByRaw('LOWER(TRIM(records.title))')->orderBy('id')->get() : collect();
        $saved = $selectedSchedule ? $this->marks($date, $students->modelKeys(), $selectedSchedule->id, $allowLegacyFallback)->get()->unique('student_id')->keyBy('student_id') : collect();
        $submitted = $saved->contains(fn ($mark) => $mark->daily_attendance_student_id && !data_get($mark->payload, 'history_only'));
        $editing = $submitted && $request->boolean('edit');
        $legacy = $selected ? AdminRecord::where('section', 'attendances')
            ->when($hasTraining, fn ($query) => $query->whereNull('daily_attendance_student_id'))
            ->where(fn ($q) => $q->whereNull('payload->history_only')->orWhere('payload->history_only', false))
            ->where('date', $date)->whereNotIn('id', $saved->pluck('id')->all())->where(function ($query) use ($selected, $students) {
                $query->where('attendance_class_age', $selected->age)
                    ->orWhere(fn ($unclassified) => $unclassified->whereNull('attendance_class_age')->whereIn('student_id', $students->modelKeys()));
            })
            ->with('student')->orderBy('id')->get() : collect();

        return view('admin.attendances', compact('weeklyDates', 'submitted', 'editing', 'classes', 'selected', 'date', 'day', 'statuses', 'students', 'saved', 'legacy', 'hasTraining', 'activeSessions', 'selectedSchedule'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class' => ['required', 'string', 'regex:/^U-[1-9]\d{0,4}$/'],
            'date' => $this->dateRules(),
            'schedule' => ['nullable', 'integer', 'min:1'],
            'statuses' => ['required', 'array'],
            'statuses.*' => ['nullable', Rule::in(array_keys(self::STATUSES))],
        ]);
        $marks = array_filter($data['statuses'], fn ($status) => $status !== null);
        if (!$marks) throw ValidationException::withMessages(['statuses' => 'Pilih status untuk setidaknya satu siswa.']);
        foreach (array_keys($marks) as $studentId) {
            if (!ctype_digit((string) $studentId) || (int) $studentId < 1) {
                throw ValidationException::withMessages(['statuses' => 'Daftar siswa tidak valid.']);
            }
        }

        $scheduleId = DB::transaction(function () use ($data, $marks, $request): int {
            $class = AdminStudentClass::lockForUpdate()->find((int) substr($data['class'], 2));
            if (!$class) throw ValidationException::withMessages(['class' => 'Kelas tidak tersedia.']);
            $activeSessions = $this->activeSessions($class, $data['date'], lock: true);
            if ($activeSessions->isEmpty()) {
                throw ValidationException::withMessages(['date' => 'Tidak ada sesi latihan aktif untuk kelas ini pada tanggal yang dipilih.']);
            }
            $schedule = isset($data['schedule'])
                ? $activeSessions->firstWhere('id', (int) $data['schedule'])
                : $activeSessions->first();
            if (!$schedule) {
                throw ValidationException::withMessages(['schedule' => 'Sesi latihan tidak tersedia pada tanggal yang dipilih.']);
            }
            $allowLegacyFallback = $schedule->is($activeSessions->first());
            $students = $this->roster($class, $data['date'])->whereKey(array_keys($marks))->orderBy('id')->lockForUpdate()->get();
            if ($students->count() !== count($marks)) {
                throw ValidationException::withMessages(['statuses' => 'Daftar siswa berubah. Muat ulang kelas sebelum menyimpan.']);
            }
            $existing = $this->marks($data['date'], $students->modelKeys(), $schedule->id, $allowLegacyFallback)->lockForUpdate()->get()->unique('student_id')->keyBy('student_id');
            $sessionTitle = trim((string) $schedule->title) !== '' ? trim((string) $schedule->title) : 'Latihan '.$class->label();
            $sessionTime = $schedule->scheduleSlot()['time'];

            foreach ($students as $student) {
                $record = $existing->get($student->id) ?? new AdminRecord([
                    'section' => 'attendances', 'student_id' => $student->id, 'date' => $data['date'],
                    'title' => $sessionTitle, 'subtitle' => $sessionTime,
                    'attendance_class_age' => $class->age, 'payload' => ['daily' => true, 'schedule_id' => $schedule->id, 'group' => $class->code()],
                ]);
                $status = $marks[$student->id];
                if ($record->exists && !data_get($record->payload, 'history_only') && $record->daily_attendance_student_id
                    && (int) $record->daily_attendance_schedule_id === (int) $schedule->id
                    && $record->status === $status && (int) $record->attendance_class_age === $class->age
                    && $record->title === $sessionTitle && $record->subtitle === $sessionTime) continue;
                $record->fill([
                    'attendance_class_age' => $class->age,
                    'status' => $status,
                    'title' => $sessionTitle,
                    'subtitle' => $sessionTime,
                    'payload' => [...($record->payload ?? []), 'daily' => true, 'schedule_id' => $schedule->id, 'history_only' => false, 'group' => $class->code(), 'recorded_by' => $request->user('web')->id],
                ])->save();
            }

            return (int) $schedule->id;
        }, 3);

        return redirect()->route('admin.attendances.index', ['class' => $data['class'], 'date' => $data['date'], 'schedule' => $scheduleId])
            ->with('success', 'Presensi berhasil disimpan.');
    }

    private function dateRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01',
            'before_or_equal:'.today('Asia/Jayapura')->toDateString()];
    }

    private function activeSessions(AdminStudentClass $class, string $date, bool $lock = false): \Illuminate\Support\Collection
    {
        $session = Carbon::parse($date, 'Asia/Jayapura');
        $schedules = AdminRecord::where('section', 'schedules')->where('status', 'active')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->orderBy('id')
            ->get();

        $active = collect();
        foreach ($schedules as $schedule) {
            if (!in_array($schedule->scheduleGroup(), [$class->code(), $class->label()], true)
                || !$schedule->runsOn($session)) {
                continue;
            }

            $holiday = $schedule->scheduleHolidays()->where('session_date', $date)
                ->when($lock, fn ($query) => $query->lockForUpdate())->first(['id']);
            if (!$holiday) $active->push($schedule);
        }

        return $active->sortBy(fn (AdminRecord $schedule) => [
            $schedule->scheduleFormValues()['start_time'] ?? '99:99',
            $schedule->id,
        ])->values();
    }

    private function marks(string $date, array $students, int $scheduleId, bool $allowLegacyFallback = true): Builder
    {
        return AdminRecord::where('section', 'attendances')->where('date', $date)->whereIn('student_id', $students)
            ->where(function (Builder $query) use ($scheduleId, $allowLegacyFallback): void {
                $query->where('daily_attendance_schedule_id', $scheduleId);
                if ($allowLegacyFallback) {
                    $query->orWhere('daily_attendance_schedule_id', 0)
                        ->orWhereNull('daily_attendance_student_id');
                }
            })
            ->orderByRaw('daily_attendance_schedule_id = ? DESC', [$scheduleId])
            ->orderByRaw('daily_attendance_student_id IS NOT NULL DESC')
            ->orderByDesc('id');
    }

    private function daily(string $date): Builder
    {
        return AdminRecord::where('section', 'attendances')->where('date', $date)->whereNotNull('daily_attendance_student_id')
            ->where(fn ($q) => $q->whereNull('payload->history_only')->orWhere('payload->history_only', false));
    }

    private function roster(AdminStudentClass $class, string $date): Builder
    {
        $today = $date === today('Asia/Jayapura')->toDateString();
        $recorded = $this->daily($date)->where(function ($query) use ($class) {
            $query->where('attendance_class_age', $class->age)->orWhere(fn ($legacy) => $legacy
                ->whereNull('attendance_class_age')->whereIn('payload->group', [$class->code(), $class->label()]));
        })->select('student_id');
        $knownAttendance = $this->daily($date)->where(function ($query) {
            $query->whereNotNull('attendance_class_age')->orWhereNotNull('payload->group');
        })->select('student_id');

        // Resolve membership as of the requested day, even if a stale mark names another class.
        $activeAge = DB::table('student_class_assignments as assignment')
            ->selectRaw('IF(assignment.active, assignment.class_age, NULL)')
            ->whereColumn('assignment.student_id', 'records.id')
            ->where('assignment.effective_on', '<=', $date)
            ->orderByDesc('assignment.effective_on')->limit(1);

        return AdminRecord::where('section', 'students')->where(function (Builder $query) use ($class, $date, $today, $recorded, $knownAttendance, $activeAge) {
            // Retain recorded attendance for inactive students or records predating the class history.
            $query->where(fn ($saved) => $saved->whereIn('id', $recorded)
                ->whereRaw('('.$activeAge->toSql().') IS NULL', $activeAge->getBindings())
                ->when($today, fn ($row) => $row->where('status', '!=', 'active')));

            if ($today && $class->archived_at) return;

            $query->orWhere(function (Builder $eligible) use ($class, $date, $today, $knownAttendance, $activeAge) {
                if ($today) $eligible->where('status', 'active');
                $eligible->where(function (Builder $membership) use ($class, $date, $today, $knownAttendance, $activeAge) {
                    $membership->where($activeAge, '=', $class->age);
                    $membership->orWhere(fn (Builder $legacy) => $this->matchClass($legacy, $class)->where('status', 'active')
                        ->when(!$today, fn ($row) => $row->whereNotIn('id', $knownAttendance))
                        ->where(fn ($enrolled) => $enrolled->whereNull('records.date')->orWhere('records.date', '<=', $date))
                        ->whereNotExists(fn ($history) => $history->selectRaw('1')->from('student_class_assignments')
                            ->whereColumn('student_class_assignments.student_id', 'records.id')));
                });
            });
        });
    }

    private function matchClass(Builder $students, AdminStudentClass $class): Builder
    {
        return $students->where(function ($groups) use ($class) {
            $groups->whereIn('payload->group', [$class->code(), $class->label()])
                ->orWhere(fn ($legacy) => $legacy->where(fn ($missing) => $missing->whereNull('payload->group')->orWhere('payload->group', ''))
                    ->whereRaw('subtitle REGEXP ?', ['^U-?'.$class->age.'([^[:alnum:]-]|$)']));
        });
    }
}
