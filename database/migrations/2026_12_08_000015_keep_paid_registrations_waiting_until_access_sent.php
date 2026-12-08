<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('records')->where('section', 'registrations')->where('status', 'access_pending')
            ->update(['status' => 'waiting_payment']);
    }

    public function down(): void
    {
        DB::table('records')->where('section', 'registrations')->where('status', 'waiting_payment')
            ->whereNotNull('payload->verified_at')->update(['status' => 'access_pending']);
    }
};
