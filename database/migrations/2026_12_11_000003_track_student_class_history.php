<?php

use App\Services\StudentClassHistory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_class_assignments', function (Blueprint $table) {
            $table->foreignId('student_id')->constrained('records')->cascadeOnDelete();
            $table->unsignedSmallInteger('class_age');
            $table->foreign('class_age')->references('age')->on('student_classes')->restrictOnDelete();
            $table->date('effective_on');
            $table->boolean('active');
            $table->primary(['student_id', 'effective_on']);
        });
        Schema::table('records', function (Blueprint $table) {
            $table->unsignedSmallInteger('attendance_class_age')->nullable();
            $table->foreign('attendance_class_age')->references('age')->on('student_classes')->restrictOnDelete();
        });
        DB::statement("ALTER TABLE records ADD CONSTRAINT records_daily_attendance_required CHECK (
            section <> 'attendances' OR COALESCE(JSON_UNQUOTE(JSON_EXTRACT(payload, '$.daily')), '') <> 'true'
            OR (student_id IS NOT NULL AND date IS NOT NULL)
        )");

        $classes = DB::table('student_classes')->pluck('age')->flip();
        DB::table('records')->where('section', 'students')->select('id', 'date', 'status', 'subtitle', 'payload')
            ->chunkById(200, function ($students) use ($classes) {
                $rows = [];
                foreach ($students as $student) {
                    $group = data_get(json_decode($student->payload ?? '[]', true), 'group');
                    $age = StudentClassHistory::classAge($group, $student->subtitle);
                    if ($classes->has($age)) {
                        $rows[] = [
                            'student_id' => $student->id, 'class_age' => $age,
                            'effective_on' => $student->date ?? StudentClassHistory::LEGACY_START,
                            'active' => $student->status === 'active',
                        ];
                    }
                }
                if ($rows) DB::table('student_class_assignments')->insert($rows);
            });

        foreach ($classes->keys() as $age) {
            DB::table('records')->where('section', 'attendances')->whereIn('payload->group', ['U-'.$age, 'U'.$age])
                ->update(['attendance_class_age' => $age]);
        }
        foreach ($classes->keys() as $age) {
            StudentClassHistory::moveTodayAttendance(
                DB::table('student_class_assignments')->where('class_age', $age)->where('active', true)->select('student_id'),
                $age
            );
        }
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE records DROP CHECK records_daily_attendance_required');
        Schema::table('records', function (Blueprint $table) {
            $table->dropForeign(['attendance_class_age']);
            $table->dropColumn('attendance_class_age');
        });
        Schema::dropIfExists('student_class_assignments');
    }
};
