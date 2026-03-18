<?php

namespace App\Http\Middleware;

use App\Domain\Tenant\Repositories\TenantRepositoryInterface;
use App\Support\Helpers\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private TenantRepositoryInterface $tenants
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $host      = $request->getHost();
        $appDomain = config('tenancy.domain', 'app.test');

        $slug = str($host)->before('.' . $appDomain)->toString();

        if ($slug === $host || empty($slug)) {
            abort(404, 'Tenant not found.');
        }

        $tenant = $this->tenants->findBySlug($slug);

        if (! $tenant) {
            abort(404, 'Tenant not found.');
        }

        TenantContext::set($tenant);
        view()->share('currentTenant', $tenant);

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        TenantContext::clear();
    }
}
