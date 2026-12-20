<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class User
{
    /**
     * Only let signed-in, active accounts through.
     *
     * The old check looked at a "user" session key instead of the real
     * login, so a session could outlive (or exist without) authentication.
     */
    public function handle($request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login.form'));
        }

        if (Auth::user()->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login.form')->with('error', 'Your account is not active.');
        }

        return $next($request);
    }
}
