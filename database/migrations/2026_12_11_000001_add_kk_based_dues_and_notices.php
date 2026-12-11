<?php

use App\Services\StudentDuesBilling;
use App\Services\StudentFamily;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->char('kk_key', 64)->nullable()->index();
        });
        Schema::create('dues_notices', function (Blueprint $table) {
            $table->date('billing_month')->primary();
            $table->string('message', 500);
            $table->timestamp('published_at');
        });

        DB::table('records as students')
            ->join('records as registrations', 'students.student_registration_source', '=', 'registrations.id')
            ->where('students.section', 'students')->where('registrations.section', 'registrations')
            ->select('students.id', 'registrations.payload')
            ->chunkById(200, function ($students) {
                foreach ($students as $student) {
                    $encrypted = data_get(json_decode($student->payload, true), 'identity_details');
                    if ($key = StudentFamily::fromRegistration($encrypted)) {
                        DB::table('records')->where('id', $student->id)->update(['kk_key' => $key]);
                    }
                }
            }, 'students.id', 'id');

        DB::table('records')->whereNotNull('kk_key')->distinct()->pluck('kk_key')->each(
            fn ($key) => DB::transaction(fn () => StudentDuesBilling::reconcileFamily($key), 3)
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('dues_notices');
        Schema::table('records', function (Blueprint $table) {
            $table->dropIndex(['kk_key']);
            $table->dropColumn('kk_key');
        });
    }
};
