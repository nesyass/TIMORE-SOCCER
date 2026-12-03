<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_classes', function (Blueprint $table): void {
            $table->unsignedSmallInteger('age')->primary();
            $table->timestamp('archived_at')->nullable();
        });

        DB::table('student_classes')->insert([['age' => 10], ['age' => 12], ['age' => 15]]);
    }

    public function down(): void
    {
        Schema::dropIfExists('student_classes');
    }
};
