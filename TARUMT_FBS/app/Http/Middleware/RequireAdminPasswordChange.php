<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminPasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin', 'admin/*')) {
            return $next($request);
        }

        $user = $request->user();
        $admin = $user?->status === 'active' && $user->email_verified_at !== null ? $user->admin : null;

        if ($admin?->revoked_at === null && $admin?->must_change_password
            && ! $request->routeIs('admin.password.edit', 'admin.password.update', 'logout')) {
            if ($request->expectsJson()) {
                abort(403, 'Change your admin password before continuing.');
            }

            return redirect()->route('admin.password.edit');
        }

        return $next($request);
    }
}
