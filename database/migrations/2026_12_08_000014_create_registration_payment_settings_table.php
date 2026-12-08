<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('registration_payment_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('cash', 240)->nullable();
            $table->string('bank', 240)->nullable();
            $table->string('wallet', 240)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_payment_settings');
    }
};
