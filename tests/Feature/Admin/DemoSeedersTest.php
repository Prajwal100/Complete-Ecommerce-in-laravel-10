<?php

namespace Tests\Feature\Admin;

use Database\Seeders\DemoActivitySeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeders_fill_the_shop_and_the_admin_pages_render(): void
    {
        $this->settings();
        $admin = $this->admin();

        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoActivitySeeder::class);

        $this->assertDatabaseCount('products', 23);
        $this->assertGreaterThan(30, \App\Models\Order::count());
        $this->assertSame(0, \App\Models\User::where('email', 'like', '%@example.com')->whereKeyNot($admin->id)->where('role', 'admin')->count());

        $this->get('/')->assertOk()->assertSee('Navy Unstructured Blazer');
        $this->get('/product-detail/red-gingham-oxford-shirt')->assertOk();

        foreach (['/admin', '/admin/order', '/admin/product', '/admin/review', '/admin/message', '/admin/users', '/admin/post'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        // Running it again does not duplicate anything.
        $this->seed(DemoActivitySeeder::class);
        $this->assertSame(14, \App\Models\User::where('email', 'like', '%@example.com')->whereKeyNot($admin->id)->count());
    }
}
