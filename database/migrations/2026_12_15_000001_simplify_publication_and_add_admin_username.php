<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('username', 50)->nullable()->unique());
        DB::table('records')->whereIn('section', ['tournaments', 'achievements'])
            ->where('status', 'draft')->update(['status' => 'archived']);
        DB::table('records')->where('section', 'coaches')
            ->where(fn ($q) => $q->where('payload->content->visibility', 'draft')->orWhereNull('payload->content->visibility'))
            ->update(['payload->content->visibility' => 'archived']);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('username'));
        // Keep merged archives private on rollback.
        DB::table('records')->where('section', 'achievements')->where('status', 'archived')->update(['status' => 'draft']);
    }
};
