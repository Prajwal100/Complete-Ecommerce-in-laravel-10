<?php

namespace App\Http\Controllers;
use App\Models\Coupon;
use Illuminate\Http\Request;
use App\Models\Cart;
use App\Support\CartTotals;
class CouponController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $coupons = Coupon::orderBy('id', 'DESC')->paginate(10);
        return view('backend.coupon.index')->with('coupons', $coupons);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('backend.coupon.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code',
            'type' => 'required|in:fixed,percent',
            'value' => 'required|numeric|min:0|max:'.($request->input('type') === 'percent' ? '100' : '99999999'),
            'status' => 'required|in:active,inactive',
            'expires_at' => 'nullable|date',
            'max_uses' => 'nullable|integer|min:1',
        ]);

        try {
            $coupon = Coupon::create($validated);
            
            return redirect()->route('coupon.index')
                ->with('success', 'Coupon successfully added');
        } catch (\Exception $e) {
            \Log::error('Coupon creation failed: ' . $e->getMessage());
            return redirect()->route('coupon.index')
                ->with('error', 'Please try again!');
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $coupon = Coupon::findOrFail($id);
        return view('backend.coupon.edit')->with('coupon', $coupon);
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
        $coupon = Coupon::findOrFail($id);
        
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code,' . $id,
            'type' => 'required|in:fixed,percent',
            'value' => 'required|numeric|min:0|max:'.($request->input('type') === 'percent' ? '100' : '99999999'),
            'status' => 'required|in:active,inactive',
            'expires_at' => 'nullable|date',
            'max_uses' => 'nullable|integer|min:1',
        ]);

        try {
            $status = $coupon->update($validated);
            
            return redirect()->route('coupon.index')
                ->with($status ? 'success' : 'error', 
                    $status ? 'Coupon successfully updated' : 'Please try again!');
        } catch (\Exception $e) {
            \Log::error('Coupon update failed: ' . $e->getMessage());
            return redirect()->route('coupon.index')
                ->with('error', 'Please try again!');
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
            $coupon = Coupon::findOrFail($id);
            $status = $coupon->delete();
            
            return redirect()->route('coupon.index')
                ->with($status ? 'success' : 'error',
                    $status ? 'Coupon successfully deleted' : 'Error, Please try again');
        } catch (\Exception $e) {
            \Log::error('Coupon deletion failed: ' . $e->getMessage());
            return redirect()->route('coupon.index')
                ->with('error', 'Coupon could not be deleted');
        }
    }

    public function couponStore(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50'
        ]);

        $coupon = Coupon::where('code', $validated['code'])->first();

        if (!$coupon || !$coupon->isUsable()) {
            return back()->with('error', 'Invalid coupon code. Please try again.');
        }

        $totals = new CartTotals(CartTotals::openCartFor(auth()->id()), null, $coupon);

        if ($totals->subTotal <= 0) {
            return back()->with('error', 'Your cart is empty.');
        }

        // Only the coupon id is trusted later; the amount is recalculated
        // from the database at checkout and payment time.
        session()->put('coupon', [
            'id' => $coupon->id,
            'code' => $coupon->code,
            'value' => $totals->discount,
        ]);

        return back()->with('success', 'Coupon successfully applied');
    }
}
