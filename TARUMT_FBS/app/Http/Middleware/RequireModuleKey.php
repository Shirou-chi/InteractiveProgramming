<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireModuleKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('services.module_api.key');

        if ($key === '' || ! hash_equals($key, (string) $request->header('X-Module-Key'))) {
            return response()->json([
                'status' => 401,
                'status_message' => 'Unauthorized',
                'requestID' => $request->query('requestID'),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => null,
            ], 401);
        }

        return $next($request);
    }
}
