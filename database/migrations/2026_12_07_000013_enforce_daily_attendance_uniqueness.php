<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('records', function (Blueprint $table): void {
            $table->unsignedBigInteger('daily_attendance_student_id')->nullable()->virtualAs(
                "CASE WHEN section = 'attendances' AND JSON_UNQUOTE(JSON_EXTRACT(payload, '$.daily')) = 'true' THEN student_id END"
            );
            $table->unique(['daily_attendance_student_id', 'date'], 'records_daily_attendance_unique');
            $table->index(['section', 'date', 'student_id'], 'records_attendance_day_index');
        });
    }

    public function down(): void
    {
        Schema::table('records', function (Blueprint $table): void {
            $table->dropUnique('records_daily_attendance_unique');
            $table->dropIndex('records_attendance_day_index');
            $table->dropColumn('daily_attendance_student_id');
        });
    }
};
