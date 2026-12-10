<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Allows only the listed roles, e.g. `role:0` or `role:0,2`.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user() || ! in_array($request->user()->role, array_map('intval', $roles), true)) {
            abort(403, 'Unauthorized action.');
        }

        return $next($request);
    }
}
