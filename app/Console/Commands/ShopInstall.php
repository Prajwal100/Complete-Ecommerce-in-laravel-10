<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\SettingTableSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * One command to set up a new shop:
 *
 *   php artisan shop:install            (asks for the admin email and password)
 *   php artisan shop:install --demo     (also loads demo products and posts)
 *
 * Non-interactive (CI, Docker): set ADMIN_EMAIL and ADMIN_PASSWORD in the
 * environment, or pass --email and --password, and add --no-interaction.
 */
class ShopInstall extends Command
{
    protected $signature = 'shop:install
        {--email= : Admin email (default: ADMIN_EMAIL)}
        {--password= : Admin password (default: ADMIN_PASSWORD; asked for when missing)}
        {--name=Admin : Admin display name}
        {--demo : Load demo products, categories, banners, posts and coupons}
        {--force : Run migrations in production without asking}';

    protected $description = 'Migrate the database, create the first admin account and optionally load demo data';

    public function handle(): int
    {
        if (blank(config('app.key'))) {
            $this->call('key:generate', ['--force' => true]);
        }

        $this->call('migrate', ['--force' => $this->option('force') || ! app()->isProduction()]);

        if (! DB::table('settings')->exists()) {
            $this->call('db:seed', ['--class' => SettingTableSeeder::class, '--force' => true]);
        }

        $email = $this->option('email') ?: env('ADMIN_EMAIL');
        $plain = $this->option('password') ?: env('ADMIN_PASSWORD');

        if (blank($email) && $this->input->isInteractive()) {
            $email = text('Admin email', required: true);
        }
        if (blank($plain) && $this->input->isInteractive()) {
            $plain = password('Admin password (at least 12 characters)', required: true);
        }

        $validator = Validator::make(
            ['email' => $email, 'password' => $plain],
            ['email' => 'required|email', 'password' => ['required', Password::min(12)]]
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $admin = User::firstOrNew(['email' => strtolower($email)]);
        $admin->name = $admin->exists ? $admin->name : $this->option('name');
        $admin->password = Hash::make($plain);
        $admin->forceFill(['role' => 'admin', 'status' => 'active'])->save();
        $this->info("Admin account ready: {$admin->email}");

        $demo = $this->option('demo')
            || ($this->input->isInteractive() && confirm('Load demo products and posts?', default: false));
        if ($demo) {
            $this->call('db:seed', ['--class' => DemoDataSeeder::class, '--force' => true]);
        }

        if (! file_exists(public_path('storage'))) {
            $this->call('storage:link');
        }

        $this->newLine();
        $this->info('Done. Sign in at '.rtrim(config('app.url'), '/').'/login');

        return self::SUCCESS;
    }
}
