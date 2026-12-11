<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->unsignedBigInteger('coach_id')->nullable();
            $table->string('coach_id_section', 50)->default('coaches');
            $table->foreign(['coach_id', 'coach_id_section'], 'records_coach_id_type')
                ->references(['id', 'section'])->on('records')->restrictOnDelete();
        });
        DB::statement("ALTER TABLE records ADD CONSTRAINT records_coach_id_type_check CHECK (
            coach_id_section = 'coaches' AND (coach_id IS NULL OR section = 'schedules')
        )");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE records DROP CHECK records_coach_id_type_check');
        Schema::table('records', function (Blueprint $table) {
            $table->dropForeign('records_coach_id_type');
            $table->dropColumn(['coach_id', 'coach_id_section']);
        });
    }
};
