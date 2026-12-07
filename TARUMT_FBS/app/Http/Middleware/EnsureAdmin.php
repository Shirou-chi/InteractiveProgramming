<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAdmin
{
    // Only let in a logged-in user whose admin access has not been revoked.
    public function handle(Request $request, Closure $next)
    {
        $admin = Auth::user()?->admin;

        if (! $admin || $admin->revoked_at !== null) {
            return redirect()->route('admin-login');
        }

        return $next($request);
    }
}
