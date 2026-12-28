<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AuditorReadOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (session('is_auditor') && ! $request->routeIs('logout')) {
            abort_if(
                ! $request->isMethodSafe()
                || $request->routeIs('*.create', '*.edit', '*.copy-to-audit', '*.add_detail', '*.add-detail'),
                403
            );
        }

        return $next($request);
    }
}