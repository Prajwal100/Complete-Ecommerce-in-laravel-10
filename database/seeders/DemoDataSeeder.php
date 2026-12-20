<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Demo catalog: brands, categories, products, banners, blog posts,
 * shipping methods and two sample coupons, plus the images they use.
 *
 * Replaces the old public.zip / storage.zip / e-shop.sql. Contains no
 * customer accounts, orders or personal data; for those (all made up) run
 * DemoActivitySeeder afterwards.
 *
 *   php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(File::get(database_path('seeders/demo/catalog.json')), true);
        $now = now();

        $adminId = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');

        foreach (['brands', 'categories', 'products', 'banners', 'post_categories', 'post_tags', 'posts', 'shippings'] as $table) {
            if (DB::table($table)->exists()) {
                $this->command?->warn("{$table} already has rows, skipping.");
                continue;
            }
            $rows = array_map(function ($row) use ($now, $table, $adminId) {
                $created = $now;
                if ($table === 'posts') {
                    $row['added_by'] = $adminId;
                    $created = $now->copy()->subDays($row['days_ago'] ?? 0);
                    unset($row['days_ago']);
                }
                return $row + ['created_at' => $created, 'updated_at' => $created];
            }, $data[$table]);

            // categories reference each other (parent_id): insert parents first
            if ($table === 'categories') {
                usort($rows, fn ($a, $b) => ($a['parent_id'] ? 1 : 0) <=> ($b['parent_id'] ? 1 : 0));
            }
            foreach (array_chunk($rows, 50) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }

        if (! DB::table('coupons')->exists()) {
            DB::table('coupons')->insert([
                ['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'SAVE5', 'type' => 'fixed', 'value' => 5, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // Copy demo images into storage/app/public (served at /storage via `php artisan storage:link`).
        $from = database_path('seeders/demo/images');
        $to = storage_path('app/public');
        foreach (File::allFiles($from) as $file) {
            $target = $to.'/'.$file->getRelativePathname();
            File::ensureDirectoryExists(dirname($target));
            if (! File::exists($target)) {
                File::copy($file->getPathname(), $target);
            }
        }
    }
}
