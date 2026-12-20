<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Wishlist;

class WishlistController extends Controller
{
    public function wishlist(Request $request){
        $product = Product::where('slug', $request->slug)->where('status', 'active')->first();
        if (empty($product)) {
            request()->session()->flash('error','Invalid Products');
            return back();
        }

        $already_wishlist = Wishlist::where('user_id', auth()->id())->whereNull('cart_id')->where('product_id', $product->id)->first();
        if($already_wishlist) {
            request()->session()->flash('error','You already placed in wishlist');
            return back();
        }

        if ($product->stock <= 0) {
            return back()->with('error','Stock not sufficient!.');
        }

        $wishlist = new Wishlist;
        $wishlist->user_id = auth()->id();
        $wishlist->product_id = $product->id;
        $wishlist->price = $product->finalPrice();
        $wishlist->quantity = 1;
        $wishlist->amount = $wishlist->price;
        $wishlist->save();

        request()->session()->flash('success','Product successfully added to wishlist');
        return back();
    }

    public function wishlistDelete(Request $request){
        $wishlist = Wishlist::where('user_id', auth()->id())->find($request->id);
        if ($wishlist) {
            $wishlist->delete();
            request()->session()->flash('success','Wishlist successfully removed');
            return back();
        }
        request()->session()->flash('error','Error please try again');
        return back();
    }
}
