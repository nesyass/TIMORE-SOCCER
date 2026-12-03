<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $registrations = DB::table('records')->where('section', 'registrations');
            (clone $registrations)->whereIn('status', ['pending', 'payment_review'])
                ->update(['status' => 'waiting_payment']);
            (clone $registrations)->where('status', 'waiting_payment')->where('created_at', '<=', now()->subDay())
                ->update(['status' => 'expired']);
            $registrations->where('status', 'cancelled')->update(['status' => 'expired']);
        });
    }

    public function down(): void
    {
        // The previous application supports the merged statuses. The old distinctions cannot be recovered.
    }
};
