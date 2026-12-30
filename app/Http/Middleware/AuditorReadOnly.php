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

            $route = $request->route();
            $name = (string) $route->getName();

            // /audit-data diarahkan ke URL index, query (search, page) tetap dibawa
            if (str_ends_with($name, '.audit')) {
                $index = substr($name, 0, -strlen('.audit')) . '.index';

                if (\Illuminate\Support\Facades\Route::has($index)) {
                    return redirect()->route($index, $request->query());
                }
            }

            // URL index menjalankan method audit()
            [$controller, $method] = array_pad(explode('@', $route->getActionName()), 2, null);

            if ($method === 'index' && method_exists($controller, 'audit')) {
                $route->uses($controller . '@audit');
            }
        }

        return $next($request);
    }
}