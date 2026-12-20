<?php

namespace Tests\Feature\Checkout;

use App\Models\Brand;
use App\Models\Coupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The redesigned shop pages: search, filters, product page and cart totals. */
class ShopPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_works_with_get_and_hides_inactive_products(): void
    {
        $this->product(['title' => 'Linen Shirt']);
        $this->product(['title' => 'Linen Hidden Shirt', 'status' => 'inactive']);
        $this->product(['title' => 'Wool Coat']);

        $response = $this->get('/product/search?search=linen')->assertOk();
        $titles = collect($response->viewData('products')->items())->pluck('title');

        $this->assertSame(['Linen Shirt'], $titles->all());
    }

    public function test_brand_price_and_sort_filters(): void
    {
        $brand = Brand::create(['title' => 'Acme', 'slug' => 'acme', 'status' => 'active']);
        $this->product(['title' => 'Cheap Acme', 'price' => 10, 'brand_id' => $brand->id]);
        $this->product(['title' => 'Dear Acme', 'price' => 90, 'brand_id' => $brand->id]);
        $this->product(['title' => 'Other', 'price' => 50]);

        $titles = fn ($url) => collect($this->get($url)->assertOk()->viewData('products')->items())->pluck('title')->all();

        $this->assertSame(['Dear Acme', 'Cheap Acme'], $titles('/product-grids?brand[]=acme&sortBy=price_desc'));
        $this->assertSame(['Cheap Acme', 'Dear Acme'], $titles('/product-grids?brand=acme&sortBy=price_asc'));
        $this->assertSame(['Other', 'Dear Acme'], $titles('/product-grids?min_price=20&sortBy=price_asc'));
        $this->assertSame(['Cheap Acme', 'Other'], $titles('/product-grids?price=0-60&sortBy=price'));
    }

    public function test_product_page_404s_for_unknown_or_inactive_products(): void
    {
        $active = $this->product(['title' => 'Shown']);
        $hidden = $this->product(['title' => 'Hidden', 'status' => 'inactive']);

        $this->get("/product-detail/{$active->slug}")->assertOk()->assertSee('Shown');
        $this->get("/product-detail/{$hidden->slug}")->assertNotFound();
        $this->get('/product-detail/nope')->assertNotFound();
    }

    public function test_cart_page_shows_server_side_totals_with_coupon(): void
    {
        $user = $this->customer();
        $product = $this->product(['price' => 100, 'discount' => 0]);
        $this->cartRow($user, $product, 2, ['price' => 1, 'amount' => 2]); // stale stored price
        $coupon = Coupon::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'status' => 'active']);

        $this->actingAs($user)->withSession(['coupon' => ['id' => $coupon->id, 'code' => 'TEN', 'value' => 20]])
            ->get('/cart')->assertOk()
            ->assertSee('$200.00')   // subtotal from the product price, not the stale row
            ->assertSee('$20.00')    // 10% coupon
            ->assertSee('$180.00');  // total before shipping
    }

    public function test_guest_sees_empty_header_counts_and_sign_in_link(): void
    {
        $this->settings();
        $this->get('/')->assertOk()->assertSee('Cart, 0 items')->assertSee(route('login.form'), false);
    }
}
