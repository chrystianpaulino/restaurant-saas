<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Domain\Tenant\Services\TenantService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreTenantRequest;
use App\Http\Requests\Master\UpdateTenantRequest;
use App\Enums\TenantStatus;
use App\Http\Resources\TenantResource;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TenantController extends Controller
{
    public function __construct(
        private TenantService $tenantService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Tenant::withCount(['orders', 'users']);

        if ($search = $request->query('search')) {
            $escapedSearch = addcslashes($search, '%_');
            $query->where('name', 'like', "%{$escapedSearch}%");
        }

        $tenants = $query->latest()->paginate(15);

        return TenantResource::collection($tenants);
    }

    public function store(StoreTenantRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->tenantService->provision(
            tenantData: [
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'plan' => $validated['plan'],
            ],
            adminData: [
                'name'     => $validated['admin_name'],
                'email'    => $validated['admin_email'],
                'password' => $validated['admin_password'],
            ],
        );

        $tenant = $result['tenant'];
        $tenant->loadCount(['orders', 'users']);

        return response()->json([
            'data'             => new TenantResource($tenant),
            'initial_password' => $result['initial_password'],
            '_warning'         => 'Store this password securely. It will not be shown again.',
        ], 201);
    }

    public function show(Tenant $tenant): TenantResource
    {
        $tenant->loadCount(['orders', 'users']);

        return new TenantResource($tenant);
    }

    public function update(UpdateTenantRequest $request, Tenant $tenant): TenantResource
    {
        $tenant->update($request->validated());

        $tenant->loadCount(['orders', 'users']);

        return new TenantResource($tenant->fresh());
    }

    public function suspend(Tenant $tenant): TenantResource
    {
        $tenant = $this->tenantService->suspend($tenant);

        $tenant->loadCount(['orders', 'users']);

        return new TenantResource($tenant);
    }

    public function activate(Tenant $tenant): TenantResource
    {
        $tenant = $this->tenantService->activate($tenant);

        $tenant->loadCount(['orders', 'users']);

        return new TenantResource($tenant);
    }

    public function stats(): JsonResponse
    {
        return response()->json([
            'total_tenants'      => Tenant::count(),
            'active_tenants'     => Tenant::where('status', TenantStatus::Active)->count(),
            'suspended_tenants'  => Tenant::where('status', TenantStatus::Suspended)->count(),
            'cancelled_tenants'  => Tenant::where('status', TenantStatus::Cancelled)->count(),
            'total_users'        => User::count(),
        ]);
    }
}
