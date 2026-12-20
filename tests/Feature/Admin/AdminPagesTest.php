<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every admin page renders with the new layout, and lists can be searched and filtered.
 */
class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_real_figures(): void
    {
        $this->settings();
        $customer = $this->customer();
        $product = $this->product(['title' => 'Linen Shirt', 'price' => 50, 'stock' => 2]);
        $this->order($customer, ['status' => 'delivered', 'total_amount' => 120]);
        $this->order($customer, ['status' => 'new', 'total_amount' => 80]);

        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertSee('$120.00')          // only delivered/paid orders count as sales
            ->assertSee('1 new, waiting for you')
            ->assertSee('Linen Shirt')      // low stock list
            ->assertDontSee('sb-admin-2', false);
    }

    public function test_product_list_search_and_filters(): void
    {
        $this->settings();
        $this->product(['title' => 'Blue Denim Jacket', 'stock' => 20]);
        $this->product(['title' => 'Red Scarf', 'stock' => 1]);
        $this->product(['title' => 'Hidden Hat', 'status' => 'inactive', 'stock' => 9]);
        $admin = $this->admin();

        $titles = fn (string $query) => collect($this->actingAs($admin)->get('/admin/product'.$query)->assertOk()->viewData('products')->items())
            ->pluck('title')->sort()->values()->all();

        $this->assertSame(['Blue Denim Jacket', 'Hidden Hat', 'Red Scarf'], $titles(''));
        $this->assertSame(['Blue Denim Jacket'], $titles('?search=denim'));
        $this->assertSame(['Red Scarf'], $titles('?stock=low'));
        $this->assertSame(['Hidden Hat'], $titles('?status=inactive'));
    }

    public function test_product_forms_render(): void
    {
        $this->settings();
        $product = $this->product(['title' => 'Wool Coat', 'size' => 'M,L']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/product/create')->assertOk()
            ->assertSee('name="title"', false)->assertSee('<trix-editor', false)->assertSee('name="size[]"', false);

        $this->actingAs($admin)->get("/admin/product/{$product->id}/edit")->assertOk()
            ->assertSee('value="Wool Coat"', false)
            ->assertSee('value="M" class="peer sr-only" checked', false);
    }

    public function test_settings_password_and_media_pages_render(): void
    {
        $this->settings();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/settings')->assertOk()
            ->assertSee('name="short_des"', false)->assertSee('name="show_powered_by"', false)->assertSee('name="logo"', false);
        $this->actingAs($admin)->get('/admin/change-password')->assertOk()->assertSee('name="new_confirm_password"', false);
        $this->actingAs($admin)->get('/admin/file-manager')->assertOk()->assertSee('/laravel-filemanager?type=image', false);
    }

    public function test_admin_password_needs_twelve_characters(): void
    {
        $admin = $this->admin(['password' => bcrypt('old-password-1')]);

        $this->actingAs($admin)->post('/admin/change-password', [
            'current_password' => 'old-password-1', 'new_password' => 'elevenchars', 'new_confirm_password' => 'elevenchars',
        ])->assertSessionHasErrors('new_password');
    }
}
