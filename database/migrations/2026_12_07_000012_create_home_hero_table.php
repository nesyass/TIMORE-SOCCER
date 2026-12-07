<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_hero', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('title', 180)->nullable();
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();
        });

        DB::table('home_hero')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('home_hero');
    }
};
