<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Socialite;
use App\Models\User;
use Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */

    public function credentials(Request $request){
        return ['email'=>$request->email,'password'=>$request->password,'status'=>'active','role'=>'admin'];
    }
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * Laravel's built-in /login page (where the "auth" middleware sends guests)
     * forwards to the shop's own sign-in page; the intended URL is kept.
     */
    public function showLoginForm()
    {
        return redirect()->route('login.form');
    }

    /** Social sign-in providers that are configured in config/services.php. */
    private const PROVIDERS = ['google', 'facebook', 'github'];

    public function redirect($provider)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        return Socialite::driver($provider)->redirect();
    }

    public function Callback($provider)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        try {
            $userSocial = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            return redirect()->route('login.form')->with('error', 'Social sign-in failed. Please try again.');
        }

        $email = strtolower((string) $userSocial->getEmail());
        if ($email === '') {
            return redirect()->route('login.form')->with('error', 'Your '.$provider.' account did not share an email address.');
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            // Only sign in an account that was created with this same social
            // account. Never link a password account (and never an admin) just
            // because the email matches: that allowed account takeover.
            if ($user->role === 'admin' || $user->provider !== $provider || (string) $user->provider_id !== (string) $userSocial->getId()) {
                return redirect()->route('login.form')->with('error', 'An account with this email already exists. Please sign in with your password.');
            }
            if ($user->status !== 'active') {
                return redirect()->route('login.form')->with('error', 'Your account is not active.');
            }
        } else {
            $user = new User([
                'name'        => $userSocial->getName() ?: Str::before($email, '@'),
                'email'       => $email,
                'password'    => Hash::make(Str::random(40)),
                'provider_id' => (string) $userSocial->getId(),
                'provider'    => $provider,
            ]);
            $user->forceFill(['role' => 'user', 'status' => 'active'])->save();
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route('home')->with('success', 'You are logged in with '.$provider);
    }
}
