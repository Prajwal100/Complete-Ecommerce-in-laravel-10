<?php

namespace Tests\Feature\Checkout;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Srmklive\PayPal\Services\PayPal;
use Tests\TestCase;

/**
 * Critical 4: the PayPal return wasn't tied to the order (token, amount,
 * currency, reference), so a cheap payment could mark an expensive order paid.
 * Also #109/#112/#123: the PayPal order needs an item_total breakdown.
 */
class PaypalPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->customer();
        $product = $this->product(['price' => 50, 'discount' => 10]); // 45.00 each
        $this->cartRow($this->user, $product, 2); // 90.00
        $this->order = $this->order($this->user, [
            'payment_method' => 'paypal', 'sub_total' => 90, 'total_amount' => 90,
            'quantity' => 2, 'paypal_order_id' => 'PAYPAL-TOKEN-1',
        ]);
    }

    private function fakePaypal(array $details, ?array $capture = null): Mockery\MockInterface
    {
        $mock = Mockery::mock(PayPal::class);
        $mock->shouldReceive('setApiCredentials')->andReturnNull();
        $mock->shouldReceive('getAccessToken')->andReturn(['access_token' => 'x']);
        $mock->shouldReceive('showOrderDetails')->andReturn($details);
        if ($capture === null) {
            $mock->shouldNotReceive('capturePaymentOrder');
        } else {
            $mock->shouldReceive('capturePaymentOrder')->once()->andReturn($capture);
        }
        $this->app->instance(PayPal::class, $mock);

        return $mock;
    }

    private function unit(string $value, string $currency = 'USD', ?string $reference = null): array
    {
        return ['reference_id' => $reference ?? $this->order->order_number, 'amount' => ['currency_code' => $currency, 'value' => $value]];
    }

    private function capture(string $value, string $currency = 'USD'): array
    {
        return [
            'status' => 'COMPLETED',
            'purchase_units' => [[
                'reference_id' => $this->order->order_number,
                'payments' => ['captures' => [['id' => 'CAPTURE-1', 'status' => 'COMPLETED', 'amount' => ['currency_code' => $currency, 'value' => $value]]]],
            ]],
        ];
    }

    public function test_matching_payment_marks_order_paid_and_moves_cart_into_it(): void
    {
        $this->fakePaypal(['purchase_units' => [$this->unit('90.00')]], $this->capture('90.00'));

        $this->actingAs($this->user)->get('/payment/success?token=PAYPAL-TOKEN-1')->assertRedirect(route('user.order.show', $this->order->id));

        $order = $this->order->fresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('CAPTURE-1', $order->paypal_capture_id);
        $this->assertSame(1, Cart::where('order_id', $order->id)->count());
    }

    public function test_return_url_is_idempotent(): void
    {
        $this->fakePaypal(['purchase_units' => [$this->unit('90.00')]], $this->capture('90.00'));
        $this->actingAs($this->user)->get('/payment/success?token=PAYPAL-TOKEN-1');

        // Second visit: PayPal must not be called again (capture expected once).
        $this->actingAs($this->user)->get('/payment/success?token=PAYPAL-TOKEN-1')->assertRedirect(route('user.order.show', $this->order->id));
        $this->assertSame('paid', $this->order->fresh()->payment_status);
    }

    public function test_lower_amount_is_rejected_before_capture(): void
    {
        $this->fakePaypal(['purchase_units' => [$this->unit('1.00')]]);

        $this->actingAs($this->user)->get('/payment/success?token=PAYPAL-TOKEN-1')->assertRedirect(route('checkout'));

        $this->assertSame('unpaid', $this->order->fresh()->payment_status);
        $this->assertSame(0, Cart::whereNotNull('order_id')->count());
    }

    public function test_wrong_currency_or_reference_is_rejected_before_capture(): void
    {
        $this->fakePaypal(['purchase_units' => [$this->unit('90.00', 'JPY')]]);
        $this->actingAs($this->user)->get('/payment/success?token=PAYPAL-TOKEN-1');
        $this->assertSame('unpaid', $this->order->fresh()->payment_status);

        $this->order->update(['status' => 'new']);
        $this->fakePaypal(['purchase_units' => [$this->unit('90.00', 'USD', 'ORD-SOMETHING-ELSE')]]);
        $this->actingAs($this->user)->get('/payment/success?token=PAYPAL-TOKEN-1');
        $this->assertSame('unpaid', $this->order->fresh()->payment_status);
    }

    public function test_capture_with_a_different_amount_does_not_mark_paid(): void
    {
        $this->fakePaypal(['purchase_units' => [$this->unit('90.00')]], $this->capture('10.00'));

        $this->actingAs($this->user)->get('/payment/success?token=PAYPAL-TOKEN-1');

        $this->assertSame('unpaid', $this->order->fresh()->payment_status);
    }

    public function test_token_from_another_order_or_user_cannot_pay_this_order(): void
    {
        // a token PayPal issued for a different (cheap) order
        $this->order($this->user, ['payment_method' => 'paypal', 'total_amount' => 1, 'paypal_order_id' => 'CHEAP-TOKEN']);
        $mock = Mockery::mock(PayPal::class);
        $mock->shouldNotReceive('capturePaymentOrder');
        $this->app->instance(PayPal::class, $mock);

        // someone else's token
        $this->actingAs($this->customer())->get('/payment/success?token=PAYPAL-TOKEN-1')->assertRedirect(route('checkout'));
        // unknown token
        $this->actingAs($this->user)->get('/payment/success?token=UNKNOWN')->assertRedirect(route('checkout'));

        $this->assertSame('unpaid', $this->order->fresh()->payment_status);
    }

    public function test_paypal_order_sends_item_total_breakdown_with_coupon_and_shipping(): void
    {
        $shippingId = \Illuminate\Support\Facades\DB::table('shippings')->insertGetId(['type' => 'City', 'price' => 10, 'status' => 'active']);
        $coupon = \App\Models\Coupon::create(['code' => 'TEN', 'type' => 'fixed', 'value' => 15, 'status' => 'active']);
        $this->order->forceFill(['paypal_order_id' => null, 'shipping_id' => $shippingId, 'coupon_id' => $coupon->id])->save();

        $sent = null;
        $mock = Mockery::mock(PayPal::class);
        $mock->shouldReceive('setApiCredentials');
        $mock->shouldReceive('getAccessToken');
        $mock->shouldReceive('createOrder')->once()->andReturnUsing(function ($payload) use (&$sent) {
            $sent = $payload;
            return ['id' => 'NEW-TOKEN', 'links' => [['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=NEW-TOKEN']]];
        });
        $this->app->instance(PayPal::class, $mock);

        $this->actingAs($this->user)->withSession(['paypal_order_id' => $this->order->id])
            ->get('/payment')->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=NEW-TOKEN');

        $unit = $sent['purchase_units'][0];
        $this->assertSame($this->order->order_number, $unit['reference_id']);
        $this->assertSame('90.00', $unit['amount']['breakdown']['item_total']['value']);
        $this->assertSame('10.00', $unit['amount']['breakdown']['shipping']['value']);
        $this->assertSame('15.00', $unit['amount']['breakdown']['discount']['value']);
        $this->assertSame('85.00', $unit['amount']['value']); // 90 - 15 + 10
        $this->assertSame('45.00', $unit['items'][0]['unit_amount']['value']);
        $this->assertSame('2', $unit['items'][0]['quantity']);
        $this->assertSame('NEW-TOKEN', $this->order->fresh()->paypal_order_id);
        $this->assertSame('85.00', (string) $this->order->fresh()->total_amount);
    }

    public function test_someone_elses_pending_order_cannot_be_sent_to_paypal(): void
    {
        $mock = Mockery::mock(PayPal::class);
        $mock->shouldNotReceive('createOrder');
        $this->app->instance(PayPal::class, $mock);

        $this->actingAs($this->customer())->withSession(['paypal_order_id' => $this->order->id])
            ->get('/payment')->assertRedirect(route('checkout'));
    }
}
