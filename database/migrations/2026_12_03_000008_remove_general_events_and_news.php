<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $records = DB::table('records')->whereIn('section', ['events', 'articles']);
        $covers = (clone $records)->pluck('payload')->map(
            fn ($payload) => data_get(json_decode($payload ?? '{}', true), 'cover')
        )->filter(fn ($path) => is_string($path) && preg_match('#^record-covers/[\w.-]+$#D', $path))->unique();

        foreach ($covers as $path) {
            $shared = DB::table('records')->whereNotIn('section', ['events', 'articles'])
                ->where('payload->cover', $path)->exists();
            if (!$shared && !Storage::disk('local')->delete($path)) {
                throw new RuntimeException('Failed to remove obsolete content cover.');
            }
        }

        $records->delete();
    }

    public function down(): void
    {
        // Removed records and their covers cannot be restored by rolling back.
    }
};
