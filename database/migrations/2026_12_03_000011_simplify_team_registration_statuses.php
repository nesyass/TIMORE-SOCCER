<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $teams = DB::table('records')->where('section', 'team-registrations');
            (clone $teams)->whereIn('status', ['pending', 'payment_review'])
                ->update(['status' => 'waiting_payment']);
            (clone $teams)->where('status', 'waiting_payment')->where('created_at', '<=', now()->subDay())
                ->update(['status' => 'expired']);
            $teams->where('status', 'cancelled')->update(['status' => 'expired']);
        });
    }

    public function down(): void
    {
        // The original statuses cannot be recovered after merging.
    }
};
