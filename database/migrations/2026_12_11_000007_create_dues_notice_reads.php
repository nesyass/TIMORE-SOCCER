<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dues_notice_reads', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('billing_month');
            $table->foreign('billing_month')->references('billing_month')->on('dues_notices')->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->primary(['user_id', 'billing_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dues_notice_reads');
    }
};
