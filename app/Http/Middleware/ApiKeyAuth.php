<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiKeyAuth
{
    public function handle(Request $request, Closure $next)
    {
        $key = (string) $request->header('X-API-KEY', '');
        $expected = (string) config('services.integration.api_key');

        if ($expected === '' || ! hash_equals($expected, $key)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 401);
        }

        return $next($request);
    }
}