<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        $admin = $user?->admin;

        if (! $admin || $admin->revoked_at !== null || $user->status !== 'active') {
            return redirect()->route('admin-login');
        }

        return $next($request);
    }
}
