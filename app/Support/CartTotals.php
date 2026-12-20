<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Shipping;
use Illuminate\Support\Collection;

/**
 * Works out what a customer owes, from the database only.
 *
 * Prices come from the products table (never from the cart row, the form or
 * the session), the coupon is re-checked every time, and the discount can't
 * be more than the subtotal. The cart page, the order and PayPal all use
 * this, so the amount shown, saved and charged is always the same.
 */
class CartTotals
{
    /** @var Collection<int, Cart> */
    public Collection $items;

    public float $subTotal = 0.0;

    public int $quantity = 0;

    public float $shipping = 0.0;

    public float $discount = 0.0;

    public float $total = 0.0;

    public ?Coupon $coupon = null;

    public ?Shipping $shippingMethod = null;

    public function __construct(Collection $items, ?Shipping $shipping = null, ?Coupon $coupon = null)
    {
        $this->items = $items;
        $this->shippingMethod = $shipping;

        foreach ($items as $item) {
            $unit = $item->product ? $item->product->finalPrice() : 0.0;
            $this->subTotal += round($unit * (int) $item->quantity, 2);
            $this->quantity += (int) $item->quantity;
        }
        $this->subTotal = round($this->subTotal, 2);

        if ($shipping) {
            $this->shipping = round((float) $shipping->price, 2);
        }

        if ($coupon && $coupon->isUsable()) {
            $this->coupon = $coupon;
            $this->discount = $coupon->discount($this->subTotal);
        }

        $this->total = round(max($this->subTotal - $this->discount, 0) + $this->shipping, 2);
    }

    /**
     * Open (not yet ordered) cart rows of a user, with fresh prices.
     */
    public static function openCartFor(int $userId): Collection
    {
        return Cart::with('product')
            ->where('user_id', $userId)
            ->whereNull('order_id')
            ->get();
    }

    /**
     * Totals for the user's open cart, using the coupon kept in the session
     * (re-validated here) and an optional shipping method id.
     */
    public static function forUser(int $userId, $shippingId = null): self
    {
        $shipping = $shippingId ? Shipping::where('status', 'active')->find($shippingId) : null;

        $coupon = null;
        if ($couponId = session('coupon.id')) {
            $coupon = Coupon::find($couponId);
        }

        return new self(self::openCartFor($userId), $shipping, $coupon);
    }

    /**
     * Keep the cart rows' stored price/amount in step with the products
     * table (used for display in older views).
     */
    public function syncCartRows(): void
    {
        foreach ($this->items as $item) {
            if (! $item->product) {
                continue;
            }
            $price = $item->product->finalPrice();
            $amount = round($price * (int) $item->quantity, 2);
            if ((float) $item->price !== $price || (float) $item->amount !== $amount) {
                $item->price = $price;
                $item->amount = $amount;
                $item->save();
            }
        }
    }
}
