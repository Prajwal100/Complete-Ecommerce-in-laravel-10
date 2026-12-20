<?php

namespace Tests\Feature\Checkout;

use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** High 9: coupons could push totals below zero and had no limits. */
class CouponTest extends TestCase
{
    use RefreshDatabase;

    private array $address = [
        'first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.com',
        'phone' => '9800000000', 'country' => 'NP', 'address1' => 'Street 1', 'payment_method' => 'cod',
    ];

    public function test_discount_never_exceeds_the_subtotal(): void
    {
        $this->assertSame(50.0, (new Coupon(['type' => 'fixed', 'value' => 300]))->discount(50));
        $this->assertSame(50.0, (new Coupon(['type' => 'percent', 'value' => 150]))->discount(50));
        $this->assertSame(0.0, (new Coupon(['type' => 'fixed', 'value' => -20]))->discount(50));
    }

    public function test_big_coupon_leaves_only_shipping_to_pay(): void
    {
        $user = $this->customer();
        $this->cartRow($user, $this->product(['price' => 50]), 1);
        $coupon = Coupon::create(['code' => 'BIG', 'type' => 'fixed', 'value' => 300, 'status' => 'active']);
        $shippingId = DB::table('shippings')->insertGetId(['type' => 'City', 'price' => 10, 'status' => 'active']);

        $this->actingAs($user)->post('/coupon-store', ['code' => 'BIG'])->assertSessionHas('coupon.value', 50.0);
        $this->actingAs($user)->post('/cart/order', ['shipping' => $shippingId] + $this->address);

        $order = Order::firstOrFail();
        $this->assertSame('50.00', (string) $order->coupon);
        $this->assertSame('10.00', (string) $order->total_amount);
        $this->assertSame(1, $coupon->fresh()->times_used);
    }

    public function test_tampered_session_coupon_value_is_ignored(): void
    {
        $user = $this->customer();
        $this->cartRow($user, $this->product(['price' => 100]), 1);
        $coupon = Coupon::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'status' => 'active']);

        $this->actingAs($user)->withSession(['coupon' => ['id' => $coupon->id, 'code' => 'TEN', 'value' => 99999]])
            ->post('/cart/order', $this->address);

        $this->assertSame('90.00', (string) Order::firstOrFail()->total_amount);
    }

    public function test_expired_used_up_and_inactive_coupons_are_refused(): void
    {
        $user = $this->customer();
        $this->cartRow($user, $this->product(), 1);
        Coupon::create(['code' => 'OLD', 'type' => 'fixed', 'value' => 5, 'status' => 'active', 'expires_at' => now()->subDay()]);
        Coupon::create(['code' => 'USED', 'type' => 'fixed', 'value' => 5, 'status' => 'active', 'max_uses' => 1])->forceFill(['times_used' => 1])->save();
        Coupon::create(['code' => 'OFF', 'type' => 'fixed', 'value' => 5, 'status' => 'inactive']);

        foreach (['OLD', 'USED', 'OFF', 'NOPE'] as $code) {
            $this->actingAs($user)->post('/coupon-store', ['code' => $code])->assertSessionHas('error');
        }
        $this->assertNull(session('coupon'));
    }

    public function test_coupon_that_expired_after_being_applied_is_not_used_at_checkout(): void
    {
        $user = $this->customer();
        $this->cartRow($user, $this->product(['price' => 100]), 1);
        $coupon = Coupon::create(['code' => 'SOON', 'type' => 'fixed', 'value' => 20, 'status' => 'active']);
        $this->actingAs($user)->post('/coupon-store', ['code' => 'SOON']);
        $coupon->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($user)->post('/cart/order', $this->address)->assertSessionHas('error');
        $this->assertSame(0, Order::count());
    }

    public function test_admin_cannot_create_a_percent_coupon_over_100(): void
    {
        $this->actingAs($this->admin())->post('/admin/coupon', ['code' => 'X', 'type' => 'percent', 'value' => 150, 'status' => 'active'])
            ->assertSessionHasErrors('value');
    }
}
