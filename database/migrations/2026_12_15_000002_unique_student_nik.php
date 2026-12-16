<?php

use App\Services\StudentEnrollment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $owners = [];
        foreach (DB::table('records')->whereIn('section', ['registrations', 'students'])
            ->whereNotNull('payload->identity_details')->orderBy('id')->lazyById() as $row) {
            $payload = json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR);
            if (empty($payload['identity_details'])) continue;
            $nik = Crypt::decrypt($payload['identity_details'])['nik'] ?? null;
            if (!$nik) continue;
            $owner = $row->section === 'students' ? ($payload['registration_id'] ?? $row->id) : $row->id;
            $key = StudentEnrollment::nikKey($nik);
            if (isset($owners[$key]) && $owners[$key] != $owner) {
                throw new RuntimeException("NIK ganda pada data {$owners[$key]} dan {$owner}. Periksa keduanya sebelum migrasi.");
            }
            $owners[$key] = $owner;
        }
        Schema::table('records', fn (Blueprint $table) => $table->char('nik_key', 64)->nullable()->unique());
        foreach ($owners as $key => $id) {
            DB::table('records')->where('id', $id)->update(['nik_key' => $key]);
        }
    }

    public function down(): void
    {
        Schema::table('records', fn (Blueprint $table) => $table->dropColumn('nik_key'));
    }
};
