<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Wishlist;
use App\Models\Cart;
use App\Support\CartTotals;

/**
 * The signed-in customer's cart. Rows are always looked up through the
 * current user, quantities are whole numbers, and prices come from the
 * products table, never from the request.
 */
class CartController extends Controller
{
    public function addToCart(Request $request){
        $product = Product::where('slug', $request->slug)->where('status', 'active')->first();
        if (empty($product)) {
            request()->session()->flash('error','Invalid Products');
            return back();
        }

        // Products sold in sizes must be added from the product page, where a size is picked.
        if (count($product->sizeOptions()) > 1) {
            return redirect()->route('product-detail', $product->slug)->with('error', 'Please choose a size first.');
        }
        $size = $product->sizeOptions()[0] ?? null;

        return $this->putInCart($product, 1, $size);
    }

    public function singleAddToCart(Request $request){
        $request->validate([
            'slug'      =>  'required|string',
            'quant'     =>  'required|array',
            'quant.1'   =>  'required|integer|min:1|max:1000',
            'size'      =>  'nullable|string|max:20',
        ]);

        $product = Product::where('slug', $request->slug)->where('status', 'active')->first();
        if (empty($product)) {
            request()->session()->flash('error','Invalid Products');
            return back();
        }

        $sizes = $product->sizeOptions();
        $size = $request->input('size');
        if (count($sizes) > 0) {
            if (count($sizes) === 1 && ! $size) {
                $size = $sizes[0];
            }
            if (! in_array($size, $sizes, true)) {
                return back()->with('error', 'Please choose a size.')->withInput();
            }
        } else {
            $size = null;
        }

        return $this->putInCart($product, (int) $request->input('quant.1'), $size);
    }

    private function putInCart(Product $product, int $quantity, ?string $size)
    {
        $userId = auth()->id();

        $cart = Cart::where('user_id', $userId)
            ->whereNull('order_id')
            ->where('product_id', $product->id)
            ->where(function ($q) use ($size) {
                $size === null ? $q->whereNull('size') : $q->where('size', $size);
            })
            ->first();

        $newQuantity = ($cart ? (int) $cart->quantity : 0) + $quantity;
        if ($product->stock <= 0 || $product->stock < $newQuantity) {
            return back()->with('error','Stock not sufficient!.');
        }

        $isNew = ! $cart;
        $cart = $cart ?: new Cart(['user_id' => $userId, 'product_id' => $product->id, 'size' => $size]);
        $cart->quantity = $newQuantity;
        $cart->price = $product->finalPrice();
        $cart->amount = round($cart->price * $newQuantity, 2);
        $cart->save();

        if ($isNew) {
            Wishlist::where('user_id', $userId)->whereNull('cart_id')->where('product_id', $product->id)->update(['cart_id' => $cart->id]);
        }

        request()->session()->flash('success','Product successfully added to cart');
        return back();
    }

    public function cartDelete(Request $request){
        $cart = Cart::where('user_id', auth()->id())->whereNull('order_id')->find($request->id);
        if ($cart) {
            $cart->delete();
            $this->refreshCoupon();
            request()->session()->flash('success','Cart successfully removed');
            return back();
        }
        request()->session()->flash('error','Error please try again');
        return back();
    }

    public function cartUpdate(Request $request){
        $request->validate([
            'quant' => 'required|array',
            'quant.*' => 'required|integer|min:1|max:1000',
            'qty_id' => 'required|array',
            'qty_id.*' => 'required|integer',
        ]);

        foreach ($request->quant as $k => $quant) {
            $id = $request->qty_id[$k] ?? null;
            $cart = Cart::with('product')->where('user_id', auth()->id())->whereNull('order_id')->find($id);
            if (! $cart || ! $cart->product) {
                return back()->with('error', 'Cart Invalid!');
            }
            if ($cart->product->stock < (int) $quant) {
                return back()->with('error', 'Out of stock');
            }
            $cart->quantity = (int) $quant;
            $cart->price = $cart->product->finalPrice();
            $cart->amount = round($cart->price * $cart->quantity, 2);
            $cart->save();
        }

        $this->refreshCoupon();

        return back()->with('success', 'Cart successfully updated!');
    }

    public function cart()
    {
        $totals = CartTotals::forUser(auth()->id());
        $totals->syncCartRows();

        return view('frontend.pages.cart', compact('totals'));
    }

    public function checkout(Request $request)
    {
        $user = auth()->user();

        // Get user's last order for address pre-filling
        $lastOrder = \App\Models\Order::where('user_id', $user->id)
            ->where('payment_status', 'paid')
            ->orderBy('created_at', 'DESC')
            ->first();

        $nameParts = explode(' ', $user->name, 2);
        $firstName = $nameParts[0] ?? '';
        $lastName = $nameParts[1] ?? '';

        $totals = CartTotals::forUser($user->id);
        $totals->syncCartRows();

        return view('frontend.pages.checkout', compact('user', 'lastOrder', 'firstName', 'lastName', 'totals'));
    }

    /**
     * Keep the discount shown from the session in step with the cart.
     */
    private function refreshCoupon(): void
    {
        if (! session('coupon.id')) {
            return;
        }
        $totals = CartTotals::forUser(auth()->id());
        if (! $totals->coupon || $totals->subTotal <= 0) {
            session()->forget('coupon');
            return;
        }
        session()->put('coupon.value', $totals->discount);
    }
}
