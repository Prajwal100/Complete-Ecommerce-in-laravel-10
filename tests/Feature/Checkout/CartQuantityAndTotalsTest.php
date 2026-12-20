<?php

namespace Tests\Feature\Checkout;

use App\Models\Cart;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** High 8: fractional quantities and client-side totals. Issue #75: sizes. */
class CartQuantityAndTotalsTest extends TestCase
{
    use RefreshDatabase;

    private array $address = [
        'first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.com',
        'phone' => '+977 980-000-0000', 'country' => 'NP', 'address1' => 'Street 1', 'payment_method' => 'cod',
    ];

    public function test_quantity_must_be_a_whole_number_of_at_least_one(): void
    {
        $user = $this->customer();
        $product = $this->product();

        foreach (['0.01', '0', '-1', '1.5', 'abc'] as $quantity) {
            $this->actingAs($user)->post('/add-to-cart', ['slug' => $product->slug, 'quant' => [1 => $quantity]])
                ->assertSessionHasErrors('quant.1');
        }
        $this->assertSame(0, Cart::count());

        $cart = $this->cartRow($user, $product, 1);
        $this->actingAs($user)->post('/cart-update', ['quant' => ['0.01'], 'qty_id' => [$cart->id]])->assertSessionHasErrors('quant.0');
        $this->assertSame(1, $cart->fresh()->quantity);
    }

    public function test_cart_uses_the_discounted_price_from_the_database(): void
    {
        $user = $this->customer();
        $product = $this->product(['price' => 200, 'discount' => 25]); // 150.00

        $this->actingAs($user)->post('/add-to-cart', ['slug' => $product->slug, 'quant' => [1 => 3], 'price' => 1]);

        $cart = Cart::firstOrFail();
        $this->assertSame(3, $cart->quantity);
        $this->assertSame('150.00', (string) $cart->price);
        $this->assertSame('450.00', (string) $cart->amount);
    }

    public function test_order_total_is_recalculated_from_products_not_from_tampered_cart_rows(): void
    {
        $user = $this->customer();
        $product = $this->product(['price' => 100]);
        $this->cartRow($user, $product, 2, ['price' => 0.01, 'amount' => 0.02]); // tampered row

        $response = $this->actingAs($user)->post('/cart/order', $this->address);
        $response->assertRedirect(route('user.order.show', \App\Models\Order::latest('id')->value('id')));

        $order = Order::firstOrFail();
        $this->assertSame('200.00', (string) $order->sub_total);
        $this->assertSame('200.00', (string) $order->total_amount);
        $this->assertSame(2, $order->quantity);
        $this->assertSame('100.00', (string) Cart::firstOrFail()->price);
    }

    public function test_order_is_refused_when_stock_is_not_enough(): void
    {
        $user = $this->customer();
        $product = $this->product(['stock' => 1]);
        $this->cartRow($user, $product, 3);

        $this->actingAs($user)->post('/cart/order', $this->address)->assertSessionHas('error');
        $this->assertSame(0, Order::count());
    }

    public function test_chosen_size_is_saved_on_the_cart_and_order(): void
    {
        $user = $this->customer();
        $product = $this->product(['size' => 'S,M,XL']);

        $this->actingAs($user)->post('/add-to-cart', ['slug' => $product->slug, 'quant' => [1 => 1]])->assertSessionHas('error');
        $this->actingAs($user)->post('/add-to-cart', ['slug' => $product->slug, 'quant' => [1 => 1], 'size' => 'XXL'])->assertSessionHas('error');
        $this->assertSame(0, Cart::count());

        $this->actingAs($user)->post('/add-to-cart', ['slug' => $product->slug, 'quant' => [1 => 1], 'size' => 'M']);
        $this->actingAs($user)->post('/add-to-cart', ['slug' => $product->slug, 'quant' => [1 => 2], 'size' => 'XL']);
        $this->actingAs($user)->post('/add-to-cart', ['slug' => $product->slug, 'quant' => [1 => 1], 'size' => 'M']);

        $this->assertSame(['M' => 2, 'XL' => 2], Cart::orderBy('size')->pluck('quantity', 'size')->all());

        $this->actingAs($user)->post('/cart/order', $this->address);
        $order = Order::with('cart_info')->firstOrFail();
        $this->assertEqualsCanonicalizing(['M', 'XL'], $order->cart_info->pluck('size')->all());
        $this->actingAs($this->admin())->get("/admin/order/{$order->id}")->assertOk()->assertSee('<td>XL</td>', false);
    }

    public function test_quick_add_of_a_multi_size_product_asks_for_a_size(): void
    {
        $user = $this->customer();
        $product = $this->product(['size' => 'S,M']);

        $this->actingAs($user)->get("/add-to-cart/{$product->slug}")->assertRedirect(route('product-detail', $product->slug));
        $this->assertSame(0, Cart::count());
    }

    public function test_phone_numbers_with_plus_and_spaces_are_accepted(): void
    {
        $user = $this->customer();
        $this->cartRow($user, $this->product(), 1);

        $this->actingAs($user)->post('/cart/order', ['phone' => '12'] + $this->address)->assertSessionHasErrors('phone');
        $this->actingAs($user)->post('/cart/order', $this->address)->assertSessionHasNoErrors();
        $this->assertSame('+977 980-000-0000', Order::firstOrFail()->phone);
    }

    public function test_paypal_is_refused_when_not_configured(): void
    {
        config(['paypal.sandbox.client_id' => '', 'paypal.sandbox.client_secret' => '']);
        $user = $this->customer();
        $this->cartRow($user, $this->product(), 1);

        $this->actingAs($user)->post('/cart/order', ['payment_method' => 'paypal'] + $this->address)->assertSessionHasErrors('payment_method');
    }
}
