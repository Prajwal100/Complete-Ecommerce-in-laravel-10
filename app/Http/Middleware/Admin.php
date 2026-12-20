<?php

namespace App\Http\Middleware;

use Closure;

class Admin
{
    /**
     * Only let admins through.
     */
    public function handle($request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->role === 'admin' && $user->status === 'active') {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403);
        }

        if (! $user) {
            return redirect()->guest(route('login.form'));
        }

        $request->session()->flash('error', 'You do not have any permission to access this page');

        return redirect()->route('user');
    }
}
