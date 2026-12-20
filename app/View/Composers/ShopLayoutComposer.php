<?php

namespace App\View\Composers;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Settings;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Data the storefront header and footer need on every page, loaded once per
 * request (the old header ran about a dozen queries on every page).
 */
class ShopLayoutComposer
{
    public function compose(View $view): void
    {
        // Cached on the request, so the queries run once per page however many views use it.
        $attributes = request()->attributes;
        if (! $attributes->has('shop.layout')) {
            $attributes->set('shop.layout', $this->load());
        }

        $view->with($attributes->get('shop.layout'));
    }

    private function load(): array
    {
        $userId = Auth::id();

        $cartItems = $userId
            ? Cart::with('product')->where('user_id', $userId)->whereNull('order_id')->latest('id')->get()
            : collect();

        return [
            'shopSettings' => Settings::current(),
            'menuCategories' => Category::with('child_cat')->where('is_parent', 1)->where('status', 'active')->orderBy('title')->get(),
            'cartItems' => $cartItems,
            'cartCount' => (int) $cartItems->sum('quantity'),
            'cartTotal' => (float) $cartItems->sum('amount'),
            'wishlistCount' => $userId ? Wishlist::where('user_id', $userId)->whereNull('cart_id')->count() : 0,
        ];
    }
}
