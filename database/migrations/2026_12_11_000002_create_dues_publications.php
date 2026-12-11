<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dues_publications', function (Blueprint $table) {
            $table->date('billing_month')->primary();
            $table->decimal('amount', 14, 2);
            $table->date('publish_on')->index();
            $table->timestamp('published_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dues_publications');
    }
};
