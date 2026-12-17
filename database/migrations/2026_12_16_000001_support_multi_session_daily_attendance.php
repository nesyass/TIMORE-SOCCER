<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('records', function (Blueprint $table): void {
            $table->unsignedBigInteger('daily_attendance_schedule_id')->nullable()->virtualAs(
                "CASE WHEN section = 'attendances' AND JSON_UNQUOTE(JSON_EXTRACT(payload, '$.daily')) = 'true'
                    THEN CASE WHEN JSON_TYPE(JSON_EXTRACT(payload, '$.schedule_id')) IN ('INTEGER', 'UNSIGNED INTEGER')
                        THEN CAST(JSON_EXTRACT(payload, '$.schedule_id') AS UNSIGNED)
                        ELSE 0
                    END
                END"
            );
            $table->dropUnique('records_daily_attendance_unique');
            $table->unique(
                ['daily_attendance_student_id', 'date', 'daily_attendance_schedule_id'],
                'records_daily_attendance_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('records', function (Blueprint $table): void {
            $table->dropUnique('records_daily_attendance_unique');
            $table->unique(['daily_attendance_student_id', 'date'], 'records_daily_attendance_unique');
            $table->dropColumn('daily_attendance_schedule_id');
        });
    }
};
