<?php

namespace App\Http\Middleware;

use App\Support\Helpers\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = TenantContext::get();

        if ($tenant && $tenant->status->value !== 'active') {
            if ($request->expectsJson()) {
                return response()->json(
                    ['message' => 'This restaurant is not currently available.'],
                    503
                );
            }

            abort(503, 'Restaurant unavailable.');
        }

        return $next($request);
    }
}
