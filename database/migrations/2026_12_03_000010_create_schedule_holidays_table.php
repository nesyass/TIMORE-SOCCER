<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_holidays', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('schedule_id')->constrained('records')->cascadeOnDelete();
            $table->date('session_date')->index();
            $table->string('reason', 500);
            $table->timestamps();
            $table->unique(['schedule_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_holidays');
    }
};
