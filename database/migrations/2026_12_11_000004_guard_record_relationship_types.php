<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const TARGETS = [
        ['records', 'student_id', 'students', false],
        ['records', 'tournament_id', 'tournaments', false],
        ['student_accounts', 'student_id', 'students', false],
        ['student_class_assignments', 'student_id', 'students', true],
        ['schedule_holidays', 'schedule_id', 'schedules', true],
    ];

    public function up(): void
    {
        // Existing single-column foreign keys check existence. These also check the type of record.
        Schema::table('records', fn (Blueprint $table) => $table->unique(['id', 'section'], 'records_typed_id_unique'));
        foreach (self::TARGETS as [$table, $id, $section, $cascade]) {
            $scope = $id.'_section';
            $key = $table.'_'.$id.'_type';
            Schema::table($table, function (Blueprint $blueprint) use ($scope, $section, $id, $key, $cascade) {
                $blueprint->string($scope, 50)->default($section);
                $foreign = $blueprint->foreign([$id, $scope], $key)->references(['id', 'section'])->on('records');
                $cascade ? $foreign->cascadeOnDelete() : $foreign->restrictOnDelete();
            });
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$key}_check CHECK ({$scope} = '{$section}')");
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TARGETS) as [$table, $id]) {
            $key = $table.'_'.$id.'_type';
            DB::statement("ALTER TABLE {$table} DROP CHECK {$key}_check");
            Schema::table($table, function (Blueprint $blueprint) use ($id, $key) {
                $blueprint->dropForeign($key);
                $blueprint->dropColumn($id.'_section');
            });
        }
        Schema::table('records', fn (Blueprint $table) => $table->dropUnique('records_typed_id_unique'));
    }
};
