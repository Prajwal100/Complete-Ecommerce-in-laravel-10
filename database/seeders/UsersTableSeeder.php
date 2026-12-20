<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the first admin from ADMIN_EMAIL / ADMIN_PASSWORD in .env.
 *
 * There is no built-in default password any more: the old
 * admin@gmail.com / 1111 login was public in the README, so every shop
 * that kept it could be taken over. Prefer `php artisan shop:install`,
 * which asks for these values.
 */
class UsersTableSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (blank($email) || blank($password)) {
            $this->command?->warn('No admin created: set ADMIN_EMAIL and ADMIN_PASSWORD in .env, or run `php artisan shop:install`.');
            return;
        }
        if (strlen($password) < 12 || in_array(strtolower($password), ['1111', 'password', 'admin', 'secret', 'changeme'], true)) {
            $this->command?->error('No admin created: ADMIN_PASSWORD must be at least 12 characters and not a common password.');
            return;
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = $admin->name ?: 'Admin';
        $admin->password = Hash::make($password);
        $admin->forceFill(['role' => 'admin', 'status' => 'active'])->save();
    }
}
