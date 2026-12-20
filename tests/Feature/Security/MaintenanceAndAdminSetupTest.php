<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** High 10 (default admin password) and High 11 (public cache-clear / storage-link). */
class MaintenanceAndAdminSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_cache_clear_and_storage_link_are_not_public(): void
    {
        $this->get('/cache-clear')->assertNotFound();
        $this->get('/storage-link')->assertNotFound();
        $this->get('/admin/cache-clear')->assertStatus(405);
        $this->post('/admin/cache-clear')->assertRedirect();
        $this->actingAs($this->customer())->post('/admin/cache-clear')->assertRedirect(route('user'));
        $this->actingAs($this->customer())->post('/admin/storage-link')->assertRedirect(route('user'));
    }

    public function test_admin_can_clear_cache(): void
    {
        $this->actingAs($this->admin())->from('/admin')->post('/admin/cache-clear')->assertRedirect('/admin');
    }

    public function test_seeding_creates_no_admin_without_a_password_from_env(): void
    {
        $this->seed();

        $this->assertSame(0, User::where('role', 'admin')->count());
        $this->assertFalse(User::all()->contains(fn ($u) => Hash::check('1111', $u->password)));
    }

    public function test_install_command_creates_admin_with_the_given_password(): void
    {
        $this->artisan('shop:install', ['--email' => 'owner@example.com', '--password' => 'a-long-admin-password', '--no-interaction' => true])
            ->assertSuccessful();

        $admin = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('a-long-admin-password', $admin->password));
    }

    public function test_install_command_refuses_a_short_password(): void
    {
        $this->artisan('shop:install', ['--email' => 'owner@example.com', '--password' => '1111', '--no-interaction' => true])
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_demo_data_seeder_loads_catalog_without_people(): void
    {
        $this->artisan('shop:install', ['--email' => 'owner@example.com', '--password' => 'a-long-admin-password', '--demo' => true, '--no-interaction' => true])
            ->assertSuccessful();

        $this->assertSame(23, \App\Models\Product::count());
        $this->assertSame(1, User::count());
        $this->get('/')->assertOk();
        $this->get('/product-detail/navy-unstructured-blazer')->assertOk()->assertSee('name="size"', false);
    }
}
