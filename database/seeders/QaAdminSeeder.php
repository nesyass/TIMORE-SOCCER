<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun admin khusus QA/testing tim.
 * Jalankan: php artisan db:seed --class=QaAdminSeeder
 * Isi TIMORE_QA_ADMIN_PASSWORD dengan password unik khusus QA.
 */
class QaAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            $this->command?->warn('QaAdminSeeder hanya berjalan di local atau testing.');

            return;
        }

        $password = (string) env('TIMORE_QA_ADMIN_PASSWORD', '');
        if (strlen($password) < 16 || strlen($password) > 72) {
            throw new \RuntimeException('Isi TIMORE_QA_ADMIN_PASSWORD dengan password unik sepanjang 16–72 byte.');
        }

        $user = User::firstOrNew(['email' => 'qa@timore.local']);
        $user->forceFill([
            'name' => 'Admin QA',
            'password' => $password,
            'is_admin' => true,
        ])->save();

        $this->command?->info('Admin QA siap: qa@timore.local');
    }
}
