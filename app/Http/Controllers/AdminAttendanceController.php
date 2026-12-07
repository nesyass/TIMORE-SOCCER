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
        $students = $selected ? $this->roster($selected, $date)->orderBy('title')->orderBy('id')->get() : collect();
        $saved = $selected ? $this->daily($date)->whereIn('student_id', $students->modelKeys())->get()->keyBy('student_id') : collect();
        $legacy = $selected ? AdminRecord::where('section', 'attendances')->whereNull('daily_attendance_student_id')
            ->where('date', $date)->whereHas('student', fn ($student) => $this->matchClass($student, $selected))
            ->with('student')->orderBy('id')->get() : collect();

        return view('admin.attendances', compact('classes', 'selected', 'date', 'day', 'statuses', 'students', 'saved', 'legacy'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class' => ['required', 'string', 'regex:/^U-[1-9]\d{0,4}$/'],
            'date' => $this->dateRules(),
            'statuses' => ['required', 'array'],
            'statuses.*' => ['nullable', Rule::in(array_keys(self::STATUSES))],
        ]);
        $marks = array_filter($data['statuses'], fn ($status) => $status !== null);
        if (!$marks) throw ValidationException::withMessages(['statuses' => 'Pilih status untuk setidaknya satu siswa.']);
        foreach (array_keys($marks) as $studentId) {
            if (!is_int($studentId) || $studentId < 1) {
                throw ValidationException::withMessages(['statuses' => 'Daftar siswa tidak valid.']);
            }
        }

        DB::transaction(function () use ($data, $marks, $request): void {
            $class = AdminStudentClass::lockForUpdate()->find((int) substr($data['class'], 2));
            if (!$class) throw ValidationException::withMessages(['class' => 'Kelas tidak tersedia.']);
            $students = $this->roster($class, $data['date'])->whereKey(array_keys($marks))->orderBy('id')->lockForUpdate()->get();
            if ($students->count() !== count($marks)) {
                throw ValidationException::withMessages(['statuses' => 'Daftar siswa berubah. Muat ulang kelas sebelum menyimpan.']);
            }
            $existing = $this->daily($data['date'])->whereIn('student_id', $students->modelKeys())->lockForUpdate()->get()->keyBy('student_id');

            foreach ($students as $student) {
                $record = $existing->get($student->id) ?? new AdminRecord([
                    'section' => 'attendances', 'student_id' => $student->id, 'date' => $data['date'],
                    'title' => 'Latihan '.$class->label(), 'payload' => ['daily' => true, 'group' => $class->code()],
                ]);
                $status = $marks[$student->id];
                if ($record->exists && $record->status === $status) continue;
                $record->fill([
                    'status' => $status,
                    'payload' => [...$record->payload, 'recorded_by' => $request->user('web')->id],
                ])->save();
            }
        }, 3);

        return redirect()->route('admin.attendances.index', ['class' => $data['class'], 'date' => $data['date']])
            ->with('success', 'Presensi berhasil disimpan.');
    }

    private function dateRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01',
            'before_or_equal:'.today('Asia/Jayapura')->toDateString()];
    }

    private function daily(string $date): Builder
    {
        return AdminRecord::where('section', 'attendances')->where('date', $date)->whereNotNull('daily_attendance_student_id');
    }

    private function roster(AdminStudentClass $class, string $date): Builder
    {
        $codes = [$class->code(), $class->label()];
        $recorded = $this->daily($date)->whereIn('payload->group', $codes)->select('student_id');

        $recordedElsewhere = $this->daily($date)->whereNotIn('payload->group', $codes)->select('student_id');
        return AdminRecord::where('section', 'students')->where(function ($query) use ($class, $codes, $recorded, $recordedElsewhere) {
            $query->whereIn('id', $recorded);
            if (!$class->archived_at) {
                $query->orWhere(fn ($active) => $this->matchClass($active->where('status', 'active'), $class)->whereNotIn('id', $recordedElsewhere));
            }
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
