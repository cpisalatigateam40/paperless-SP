<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiKeyAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) $request->bearerToken();
        $expected = (string) config('services.integration.api_key');

        if ($expected === '' || $token === '' || ! hash_equals($expected, $token)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 401)->header('WWW-Authenticate', 'Bearer');
        }

        return $next($request);
    }
}