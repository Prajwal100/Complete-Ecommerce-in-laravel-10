<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Settings;
use App\Models\User;
use App\Rules\MatchOldPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
class AdminController extends Controller
{
    public function index()
    {
        $counted = fn ($query) => $query->where('status', '!=', 'cancel')
            ->where(fn ($q) => $q->where('payment_status', 'paid')->orWhere('status', 'delivered'));

        // Sales per month for the last 12 months (paid or delivered orders).
        $start = Carbon::now()->startOfMonth()->subMonths(11);
        $monthly = collect(range(0, 11))->mapWithKeys(fn ($i) => [$start->copy()->addMonths($i)->format('M Y') => 0.0]);
        $counted(\App\Models\Order::query())->where('created_at', '>=', $start)
            ->get(['created_at', 'total_amount'])
            ->each(function ($order) use (&$monthly) {
                $key = $order->created_at->format('M Y');
                $monthly[$key] = round($monthly[$key] + (float) $order->total_amount, 2);
            });

        $statuses = \App\Models\Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('backend.index', [
            'stats' => [
                'revenue' => (float) $counted(\App\Models\Order::query())->sum('total_amount'),
                'orders' => \App\Models\Order::count(),
                'newOrders' => (int) ($statuses['new'] ?? 0),
                'products' => \App\Models\Product::where('status', 'active')->count(),
                'lowStock' => \App\Models\Product::where('status', 'active')->where('stock', '<=', 5)->count(),
                'customers' => User::where('role', 'user')->count(),
                'newCustomers' => User::where('role', 'user')->where('created_at', '>=', Carbon::now()->subDays(30))->count(),
            ],
            'monthlySales' => $monthly,
            'orderStatuses' => collect(['new' => 'New', 'process' => 'Processing', 'delivered' => 'Delivered', 'cancel' => 'Cancelled'])
                ->mapWithKeys(fn ($label, $status) => [$label => (int) ($statuses[$status] ?? 0)]),
            'recentOrders' => \App\Models\Order::latest('id')->take(6)->get(),
            'lowStockProducts' => \App\Models\Product::where('status', 'active')->where('stock', '<=', 5)->orderBy('stock')->take(5)->get(),
        ]);
    }

    public function profile()
    {
        $profile = Auth::user();
        return view('backend.users.profile')->with('profile', $profile);
    }

    public function profileUpdate(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'photo' => 'nullable|string|max:500'
        ]);

        $user->update($validated);

        return redirect()->back()
            ->with('success', 'Successfully updated your profile');
    }

    public function settings()
    {
        $data = Settings::first();
        return view('backend.setting')->with('data', $data);
    }

    public function settingsUpdate(Request $request)
    {
        $validated = $request->validate([
            'short_des' => 'required|string|max:500',
            'description' => 'required|string',
            'photo' => 'required|string|max:500',
            'logo' => 'required|string|max:500',
            'address' => 'required|string|max:500',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'show_powered_by' => 'nullable|boolean',
            'listen_button_enabled' => 'nullable|boolean',
            'nepvox_api_key' => 'nullable|string|max:500',
            'nepvox_voice_id' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z]{2,3}(-[A-Za-z0-9]+)+$/'],
        ], [
            'nepvox_voice_id.regex' => 'Use the voice ShortName exactly as listed, for example en-US-AndrewNeural.',
        ]);

        $validated['show_powered_by'] = $request->boolean('show_powered_by');
        $validated['listen_button_enabled'] = $request->boolean('listen_button_enabled');
        // An empty key field keeps the saved key; it is only replaced or removed on purpose.
        if (blank($validated['nepvox_api_key'] ?? null)) {
            unset($validated['nepvox_api_key']);
        }
        if ($request->boolean('remove_nepvox_api_key')) {
            $validated['nepvox_api_key'] = null;
        }
        if (! empty($validated['listen_button_enabled']) && blank($validated['nepvox_voice_id'] ?? null)) {
            return back()->withInput()->withErrors(['nepvox_voice_id' => 'Choose a voice to use the Listen button.']);
        }
        
        try {
            $settings = Settings::first();
            if (!$settings) {
                $settings = Settings::create($validated);
            } else {
                $settings->update($validated);
            }
            
            return redirect()->route('admin')
                ->with('success', 'Setting successfully updated');
                
        } catch (\Exception $e) {
            \Log::error('Settings update failed: ' . $e->getMessage());
            return redirect()->route('admin')
                ->with('error', 'Please try again');
        }
    }

    public function changePassword(){
        return view('backend.layouts.changePassword');
    }
    public function changPasswordStore(Request $request)
    {
        $request->validate([
            'current_password' => ['required', new MatchOldPassword],
            'new_password' => ['required', 'string', 'min:12'],
            'new_confirm_password' => ['same:new_password'],
        ]);

        User::find(auth()->user()->id)->update(['password'=> Hash::make($request->new_password)]);

        return redirect()->route('admin')->with('success','Password successfully changed');
    }

    // Pie chart
    public function userPieChart(Request $request)
    {
        $data = User::select(
            DB::raw("COUNT(*) as count"),
            DB::raw("DAYNAME(created_at) as day_name"),
            DB::raw("DAY(created_at) as day")
        )
        ->where('created_at', '>', Carbon::today()->subDay(6))
        ->groupBy('day_name', 'day')
        ->orderBy('day')
        ->get();
        
        $array[] = ['Name', 'Number'];
        foreach ($data as $key => $value) {
            $array[++$key] = [$value->day_name, $value->count];
        }
        
        return view('backend.index')->with('course', json_encode($array));
    }

    // public function activity(){
    //     return Activity::all();
    //     $activity= Activity::all();
    //     return view('backend.layouts.activity')->with('activities',$activity);
    // }

    public function storageLink(){
        // check if the storage folder already linked;
        if(File::exists(public_path('storage'))){
            // removed the existing symbolic link
            File::delete(public_path('storage'));

            //Regenerate the storage link folder
            try{
                Artisan::call('storage:link');
                request()->session()->flash('success', 'Successfully storage linked.');
                return redirect()->back();
            }
            catch(\Exception $exception){
                request()->session()->flash('error', $exception->getMessage());
                return redirect()->back();
            }
        }
        else{
            try{
                Artisan::call('storage:link');
                request()->session()->flash('success', 'Successfully storage linked.');
                return redirect()->back();
            }
            catch(\Exception $exception){
                request()->session()->flash('error', $exception->getMessage());
                return redirect()->back();
            }
        }
    }
}
