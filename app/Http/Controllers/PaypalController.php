<?php

namespace App\Http\Controllers;

use Srmklive\PayPal\Services\PayPal;
use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Coupon;
use App\Models\Shipping;
use App\Support\CartTotals;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * PayPal Orders API v2 checkout.
 *
 * Safety rules:
 * - an order is only ever paid by the PayPal order created for it (we save
 *   PayPal's order id on our order and look the order up by it on return);
 * - before capturing we check PayPal's order: reference id, currency and
 *   amount must match ours exactly; after capturing we check the capture;
 * - the return URL is idempotent: coming back twice never double-processes.
 */
class PaypalController extends Controller
{
    public function payment(Request $request)
    {
        $order = $this->pendingOrder($request);
        if (! $order) {
            return redirect()->route('checkout')->with('error', 'Order not found. Please try again.');
        }

        // Re-price from the database: the cart may have changed since the order was saved.
        $totals = new CartTotals(
            CartTotals::openCartFor($order->user_id),
            $order->shipping_id ? Shipping::find($order->shipping_id) : null,
            $order->coupon_id ? Coupon::find($order->coupon_id) : null
        );

        if ($totals->items->isEmpty()) {
            return redirect()->route('checkout')->with('error', 'Your cart is empty.');
        }

        $order->sub_total = $totals->subTotal;
        $order->quantity = $totals->quantity;
        $order->shipping_charge = $totals->shipping;
        $order->coupon = $totals->discount ?: null;
        $order->total_amount = $totals->total;
        $order->save();

        $currency = $this->currency();

        try {
            $provider = $this->provider();
            $response = $provider->createOrder($this->orderPayload($order, $totals, $currency));
        } catch (\Throwable $e) {
            Log::error('PayPal createOrder failed: '.$e->getMessage());
            $response = null;
        }

        $approve = collect($response['links'] ?? [])->firstWhere('rel', 'approve')
            ?? collect($response['links'] ?? [])->firstWhere('rel', 'payer-action');

        if (empty($response['id']) || ! $approve) {
            Log::error('PayPal Error: '.json_encode($response));
            $this->cancelUnpaid($order);

            return redirect()->route('checkout')
                ->with('error', 'PayPal payment initialization failed. Your cart items are still available. Please try again.');
        }

        $order->paypal_order_id = $response['id'];
        $order->save();

        return redirect()->away($approve['href']);
    }

    /**
     * Build the PayPal order. PayPal requires amount = item_total + shipping
     * - discount, with an item_total breakdown whenever items are sent
     * (missing item_total caused the errors in issues #109, #112 and #123).
     */
    private function orderPayload(Order $order, CartTotals $totals, string $currency): array
    {
        $money = fn ($v) => ['currency_code' => $currency, 'value' => number_format((float) $v, 2, '.', '')];

        $items = [];
        $itemTotal = 0.0;
        foreach ($totals->items as $item) {
            $unit = $item->product->finalPrice();
            $itemTotal += round($unit * $item->quantity, 2);
            $name = $item->product->title.($item->size ? ' ('.$item->size.')' : '');
            $items[] = [
                'name' => mb_substr($name, 0, 127),
                'quantity' => (string) (int) $item->quantity,
                'unit_amount' => $money($unit),
                'category' => 'PHYSICAL_GOODS',
            ];
        }

        $breakdown = [
            'item_total' => $money($itemTotal),
            'shipping' => $money($totals->shipping),
        ];
        if ($totals->discount > 0) {
            $breakdown['discount'] = $money($totals->discount);
        }

        return [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $order->order_number,
                'invoice_id' => $order->order_number,
                'custom_id' => (string) $order->id,
                'description' => "Order #{$order->order_number}",
                'amount' => $money($totals->total) + ['breakdown' => $breakdown],
                'items' => $items,
            ]],
            'application_context' => [
                'return_url' => route('payment.success'),
                'cancel_url' => route('payment.cancel'),
                'brand_name' => mb_substr((string) config('app.name'), 0, 127),
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW',
            ],
        ];
    }

    /**
     * Handle PayPal payment cancellation
     */
    public function cancel(Request $request)
    {
        $order = null;
        if ($token = $request->query('token')) {
            $order = Order::where('paypal_order_id', $token)->where('user_id', $request->user()->id)->first();
        }
        $order = $order ?: $this->pendingOrder($request);

        if ($order) {
            $this->cancelUnpaid($order);
        }
        session()->forget('paypal_order_id');

        // Cart items remain available since they weren't linked to the order
        return redirect()->route('checkout')
            ->with('error', 'Payment was canceled. Your cart items are still available.');
    }

    /**
     * Handle the return from PayPal: verify, capture, verify again.
     */
    public function success(Request $request)
    {
        $token = (string) $request->query('token', '');
        if ($token === '') {
            return redirect()->route('checkout')->with('error', 'Payment verification failed. Please contact support.');
        }

        // The order must be the one this PayPal order was created for, and belong to this customer.
        $order = Order::where('paypal_order_id', $token)->where('user_id', $request->user()->id)->first();
        if (! $order) {
            Log::warning('PayPal return with unknown token', ['token' => $token, 'user' => $request->user()->id]);
            return redirect()->route('checkout')->with('error', 'Order not found. Please contact support.');
        }

        // Idempotent: a second visit to the return URL changes nothing.
        if ($order->payment_status === 'paid') {
            session()->forget(['paypal_order_id', 'coupon', 'cart']);
            return redirect()->route('user.order.show', $order->id)->with('success', 'Payment successful! Thank you for your order.');
        }

        if ($order->status === 'cancel') {
            return redirect()->route('checkout')->with('error', 'This order was canceled. Please check out again.');
        }

        $currency = $this->currency();
        $expected = number_format((float) $order->total_amount, 2, '.', '');

        try {
            $provider = $this->provider();

            // 1. Check what the customer approved before taking the money.
            $details = $provider->showOrderDetails($token);
            if (! $this->unitMatches($details['purchase_units'][0] ?? [], $order, $currency, $expected)) {
                Log::error('PayPal order does not match our order before capture', ['order' => $order->id, 'details' => $details]);
                $this->cancelUnpaid($order);
                return redirect()->route('checkout')->with('error', 'Payment verification failed. You have not been charged. Please try again.');
            }

            // 2. Capture.
            $capture = $provider->capturePaymentOrder($token);
        } catch (\Throwable $e) {
            Log::error('PayPal capture failed: '.$e->getMessage());
            return redirect()->route('checkout')
                ->with('error', 'Something went wrong. Please contact support if payment was deducted.');
        }

        $unit = $capture['purchase_units'][0] ?? [];
        $captureRow = $unit['payments']['captures'][0] ?? [];

        $ok = strtoupper($capture['status'] ?? '') === 'COMPLETED'
            && strtoupper($captureRow['status'] ?? '') === 'COMPLETED'
            && ($unit['reference_id'] ?? null) === $order->order_number
            && ($captureRow['amount']['currency_code'] ?? null) === $currency
            && number_format((float) ($captureRow['amount']['value'] ?? -1), 2, '.', '') === $expected;

        if (! $ok) {
            Log::error('PayPal capture does not match the order', ['order' => $order->id, 'capture' => $capture]);
            return redirect()->route('checkout')
                ->with('error', 'Payment processing failed. Please contact support with your order number '.$order->order_number.'.');
        }

        DB::transaction(function () use ($order, $captureRow) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($locked->payment_status === 'paid') {
                return;
            }
            $locked->payment_status = 'paid';
            $locked->paypal_capture_id = $captureRow['id'] ?? null;
            $locked->save();

            $totals = new CartTotals(CartTotals::openCartFor($locked->user_id));
            OrderController::attachCartToOrder($locked, $totals);
        });

        OrderController::notifyAdmin($order->fresh());
        session()->forget(['cart', 'coupon', 'paypal_order_id']);

        return redirect()->route('user.order.show', $order->id)->with('success', 'Payment successful! Thank you for your order.');
    }

    private function unitMatches(array $unit, Order $order, string $currency, string $expected): bool
    {
        return ($unit['reference_id'] ?? null) === $order->order_number
            && ($unit['amount']['currency_code'] ?? null) === $currency
            && number_format((float) ($unit['amount']['value'] ?? -1), 2, '.', '') === $expected;
    }

    private function pendingOrder(Request $request): ?Order
    {
        $id = $request->session()->get('paypal_order_id');
        if (! $id) {
            return null;
        }

        return Order::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->where('payment_method', 'paypal')
            ->where('payment_status', 'unpaid')
            ->where('status', 'new')
            ->first();
    }

    private function cancelUnpaid(Order $order): void
    {
        if ($order->payment_status === 'unpaid') {
            $order->status = 'cancel';
            $order->save();
        }
        session()->forget('paypal_order_id');
    }

    private function currency(): string
    {
        return strtoupper((string) config('paypal.currency', 'USD'));
    }

    /**
     * Resolved from the container so tests can swap in a fake.
     */
    private function provider(): PayPal
    {
        $provider = app(PayPal::class);
        $provider->setApiCredentials(config('paypal'));
        $provider->getAccessToken();

        return $provider;
    }
}
