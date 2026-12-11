<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dues_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->decimal('amount', 14, 2);
            $table->date('start_month');
            $table->unsignedTinyInteger('interval_months');
            $table->unsignedTinyInteger('issue_day');
            $table->unsignedTinyInteger('due_day');
            $table->boolean('automatic')->default(false);
            $table->string('cash', 240)->nullable();
            $table->string('bank', 240)->nullable();
            $table->string('wallet', 240)->nullable();
        });
        Schema::create('billing_families', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_families');
        Schema::dropIfExists('dues_settings');
    }
};
