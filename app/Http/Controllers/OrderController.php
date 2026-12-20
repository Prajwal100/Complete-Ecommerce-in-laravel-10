<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Shipping;
use App\Models\User;
use App\Models\Coupon;
use App\Support\CartTotals;
use Illuminate\Support\Facades\DB;
use PDF;
use Notification;
use Helper;
use Illuminate\Support\Str;
use App\Notifications\StatusNotification;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $orders = Order::query()
            // Every word must match the order number, a name or the email ("jane doe" finds Jane Doe).
            ->when($search !== '', function ($q) use ($search) {
                foreach (preg_split('/\s+/', $search) as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';
                    $q->where(fn ($q) => $q->where('order_number', 'like', $like)
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like));
                }
            })
            ->when(in_array($request->input('status'), ['new', 'process', 'delivered', 'cancel'], true), fn ($q) => $q->where('status', $request->input('status')))
            ->when(in_array($request->input('payment'), ['paid', 'unpaid'], true), fn ($q) => $q->where('payment_status', $request->input('payment')))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('backend.order.index', compact('orders'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $paymentMethods = Helper::paypalConfigured() ? 'cod,paypal' : 'cod';
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'address1' => 'required|string|max:500',
            'address2' => 'nullable|string|max:500',
            'country' => 'required|string|max:100',
            // digits with optional +, spaces, dashes, dots and brackets (issue #103)
            'phone' => ['required', 'string', 'max:25', 'regex:/^\+?[0-9][0-9\s\-().]{5,22}[0-9]$/'],
            'post_code' => 'nullable|string|max:20',
            'email' => 'required|email|max:255',
            'shipping' => 'nullable|integer|exists:shippings,id',
            'payment_method' => 'required|in:'.$paymentMethods,
        ], [
            'phone.regex' => 'Please enter a valid phone number (digits, spaces, + and - are allowed).',
            'payment_method.required' => 'Please choose a payment method.',
        ]);

        $user = $request->user();
        $totals = CartTotals::forUser($user->id, $validated['shipping'] ?? null);

        if ($totals->items->isEmpty()) {
            return back()->with('error', 'Cart is Empty!');
        }
        foreach ($totals->items as $item) {
            if (! $item->product || $item->product->status !== 'active' || $item->product->stock < $item->quantity) {
                $title = $item->product->title ?? 'A product';
                return back()->with('error', "{$title} is no longer available in that quantity. Please update your cart.")->withInput();
            }
        }
        if (session('coupon.id') && ! $totals->coupon) {
            session()->forget('coupon');
            return back()->with('error', 'Your coupon is no longer valid. Please review your total and try again.')->withInput();
        }

        try {
            $order = DB::transaction(function () use ($validated, $user, $totals) {
                $totals->syncCartRows();

                $order = new Order();
                $order->order_number = 'ORD-' . strtoupper(Str::random(10));
                $order->user_id = $user->id;
                $order->first_name = $validated['first_name'];
                $order->last_name = $validated['last_name'];
                $order->email = $validated['email'];
                $order->phone = $validated['phone'];
                $order->country = $validated['country'];
                $order->address1 = $validated['address1'];
                $order->address2 = $validated['address2'] ?? null;
                $order->post_code = $validated['post_code'] ?? null;
                $order->sub_total = $totals->subTotal;
                $order->quantity = $totals->quantity;
                $order->shipping_id = $totals->shippingMethod?->id;
                $order->shipping_charge = $totals->shipping;
                $order->coupon = $totals->discount ?: null;
                $order->coupon_id = $totals->coupon?->id;
                $order->total_amount = $totals->total;
                $order->status = 'new';
                $order->payment_method = $validated['payment_method'];
                // PayPal orders stay unpaid until the payment is verified and captured
                $order->payment_status = 'unpaid';
                $order->save();

                if ($validated['payment_method'] === 'cod') {
                    self::attachCartToOrder($order, $totals);
                }

                return $order;
            });
        } catch (\Throwable $e) {
            \Log::error('Order creation failed: ' . $e->getMessage());
            return back()
                ->with('error', 'Something went wrong. Please try again.')
                ->withInput();
        }

        if ($order->payment_method === 'cod') {
            session()->forget('cart');
            session()->forget('coupon');
            self::notifyAdmin($order);

            return redirect()->route('user.order.show', $order->id)
                ->with('success', 'Thank you! Your order '.$order->order_number.' has been placed. We will contact you about delivery.');
        }

        // PayPal: cart rows are linked only after the payment is captured.
        session()->put('paypal_order_id', $order->id);
        return redirect()->route('payment');
    }

    /**
     * Move the open cart rows into the order and count the coupon use.
     * Call inside a transaction.
     */
    public static function attachCartToOrder(Order $order, CartTotals $totals): void
    {
        Cart::whereIn('id', $totals->items->pluck('id'))
            ->where('user_id', $order->user_id)
            ->whereNull('order_id')
            ->update(['order_id' => $order->id]);

        if ($order->coupon_id) {
            Coupon::whereKey($order->coupon_id)->increment('times_used');
        }
    }

    public static function notifyAdmin(Order $order): void
    {
        $admins = User::where('role', 'admin')->get();
        if ($admins->isEmpty()) {
            return;
        }
        Notification::send($admins, new StatusNotification([
            'title' => 'New order created',
            'actionURL' => route('order.show', $order->id),
            'fas' => 'fa-file-alt',
        ]));
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $order = Order::with(['cart_info.product', 'user', 'shipping'])->findOrFail($id);
        return view('backend.order.show')->with('order', $order);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $order = Order::findOrFail($id);
        return view('backend.order.edit')->with('order',$order);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:new,process,delivered,cancel'
        ]);
        
        try {
            $order = Order::with('cart.product')->findOrFail($id);
            
            // Update stock when order is delivered
            if ($validated['status'] == 'delivered' && $order->status != 'delivered') {
                foreach ($order->cart as $cart) {
                    $product = $cart->product;
                    if ($product) {
                        $product->stock -= $cart->quantity;
                        if ($product->stock < 0) {
                            $product->stock = 0;
                        }
                        $product->save();
                    }
                }
            }
            
            $order->status = $validated['status'];
            $order->save();
            
            return redirect()->route('order.show', $order->id)
                ->with('success', 'Successfully updated order');
                
        } catch (\Exception $e) {
            \Log::error('Order update failed: ' . $e->getMessage());
            return redirect()->route('order.index')
                ->with('error', 'Error while updating order');
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $order = Order::findOrFail($id);
            $order->delete();
            
            return redirect()->route('order.index')
                ->with('success', 'Order successfully deleted');
                
        } catch (\Exception $e) {
            \Log::error('Order deletion failed: ' . $e->getMessage());
            return redirect()->route('order.index')
                ->with('error', 'Order could not be deleted');
        }
    }

    public function orderTrack(){
        return view('frontend.pages.order-track');
    }

    public function productTrackOrder(Request $request)
    {
        $validated = $request->validate([
            'order_number' => 'required|string|max:255'
        ]);
        
        $order = Order::where('user_id', auth()->id())
            ->where('order_number', $validated['order_number'])
            ->first();
            
        if (!$order) {
            return back()->with('error', 'Invalid order number. Please try again.');
        }
        
        $messages = [
            'new' => 'Your order has been placed. Please wait.',
            'process' => 'Your order is under processing. Please wait.',
            'delivered' => 'Your order is successfully delivered.',
            'cancel' => 'Your order has been canceled. Please try again.'
        ];
        
        $message = $messages[$order->status] ?? 'Order status unknown.';
        $type = ($order->status == 'cancel') ? 'error' : 'success';
        
        return redirect()->route('home')->with($type, $message);
    }

    // PDF invoice: the customer who placed the order, or an admin
    public function pdf(Request $request){
        $order = Order::with('cart_info.product')->findOrFail($request->id);
        $user = $request->user();
        if (! $user->isAdmin() && ! $order->belongsToUser($user)) {
            abort(404);
        }
        $file_name = Str::slug($order->order_number.'-'.$order->first_name).'.pdf';
        $pdf=PDF::loadview('backend.order.pdf',compact('order'));
        return $pdf->download($file_name);
    }
    // Income chart
    public function incomeChart(Request $request){
        $year=\Carbon\Carbon::now()->year;
        // dd($year);
        $items=Order::with(['cart_info'])->whereYear('created_at',$year)->where('status','delivered')->get()
            ->groupBy(function($d){
                return \Carbon\Carbon::parse($d->created_at)->format('m');
            });
            // dd($items);
        $result=[];
        foreach($items as $month=>$item_collections){
            foreach($item_collections as $item){
                $amount=$item->cart_info->sum('amount');
                // dd($amount);
                $m=intval($month);
                // return $m;
                isset($result[$m]) ? $result[$m] += $amount :$result[$m]=$amount;
            }
        }
        $data=[];
        for($i=1; $i <=12; $i++){
            $monthName=date('F', mktime(0,0,0,$i,1));
            $data[$monthName] = (!empty($result[$i]))? number_format((float)($result[$i]), 2, '.', '') : 0.0;
        }
        return $data;
    }
}
