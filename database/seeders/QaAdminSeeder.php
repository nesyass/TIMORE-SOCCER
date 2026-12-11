<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun admin khusus QA/testing tim.
 * Jalankan: php artisan db:seed --class=QaAdminSeeder
 * Email: qa@timore.local — Password: password
 * Tidak berjalan di production.
 */
class QaAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            $this->command?->warn('QaAdminSeeder hanya berjalan di local atau testing.');

            return;
        }

        $user = User::firstOrNew(['email' => 'qa@timore.local']);
        $user->forceFill([
            'name' => 'Admin QA',
            'password' => 'password',
            'is_admin' => true,
        ])->save();

        $this->command?->info('Admin QA siap: qa@timore.local / password');
    }
}
