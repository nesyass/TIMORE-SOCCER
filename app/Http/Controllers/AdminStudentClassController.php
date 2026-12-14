<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\AdminStudentClass;
use App\Services\StudentClassHistory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminStudentClassController extends Controller
{
    public function index()
    {
        $classes = AdminStudentClass::orderBy('age')->get();

        return view('admin.student-classes', compact('classes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['age' => ['required', 'integer', 'between:1,65535', Rule::unique('student_classes', 'age')]]);
        try {
            $class = AdminStudentClass::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['age' => 'Kelas usia ini sudah tersedia.']);
        }

        return back()->with('success', "Kelas {$class->label()} ditambahkan.");
    }

    public function archive(int $age)
    {
        AdminRecord::expireRegistrations();
        $class = DB::transaction(function () use ($age) {
            $class = AdminStudentClass::lockForUpdate()->findOrFail($age);
            $inUse = AdminRecord::whereIn('payload->group', [$class->code(), $class->label()])
                ->where(fn ($query) => $query->where('section', 'students')
                    ->orWhere(fn ($registrations) => $registrations->where('section', 'registrations')->whereIn('status', AdminRecord::OPEN_REGISTRATION_STATUSES))
                    ->orWhere(fn ($schedules) => $schedules->where('section', 'schedules')->where('status', 'active')))
                ->exists();
            if ($inUse) {
                throw ValidationException::withMessages(['class' => 'Pindahkan siswa, selesaikan pendaftaran yang masih menunggu, dan alihkan jadwal aktif yang masih memakai kelas ini sebelum mengarsipkannya.']);
            }
            if (!$class->archived_at) $class->update(['archived_at' => now()]);

            return $class;
        });

        return back()->with('success', "Kelas {$class->label()} diarsipkan.");
    }

    public function restore(int $age)
    {
        abort_unless(AdminStudentClass::whereKey($age)->update(['archived_at' => null])
            || AdminStudentClass::whereKey($age)->exists(), 404);

        return back()->with('success', "Kelas U{$age} diaktifkan kembali.");
    }

    public function move(Request $request, int $id)
    {
        $data = $request->validate([
            'age' => ['required', 'integer', 'between:1,65535'],
            'from_group' => ['nullable', 'string'],
        ]);
        $class = DB::transaction(function () use ($data, $id) {
            $class = AdminStudentClass::whereNull('archived_at')->lockForUpdate()->find($data['age']);
            if (!$class) throw ValidationException::withMessages(['age' => 'Pilih kelas yang masih aktif.']);
            $student = AdminRecord::where('section', 'students')->lockForUpdate()->findOrFail($id);
            $payload = $student->payload ?? [];
            $current = ($payload['group'] ?? null) ?: null;
            if (in_array($current, [$class->code(), $class->label()], true)) return $class;
            if ($current !== ($data['from_group'] ?? null)) {
                throw ValidationException::withMessages(['age' => 'Kelas siswa sudah berubah. Periksa kelas saat ini sebelum memindahkan siswa.']);
            }
            $previousAge = StudentClassHistory::classAge($current, $student->subtitle);
            $student->update(['payload' => [...$payload, 'group' => $class->code()]]);
            StudentClassHistory::sync($student, $previousAge, $student->status === 'active');

            return $class;
        }, 3);

        return redirect()->route('admin.index', ['section' => 'students', 'class' => $class->code()])
            ->with('success', "Kelas siswa sekarang {$class->label()}.");
    }
}
