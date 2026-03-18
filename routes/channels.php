<?php

use App\Enums\UserRole;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// Tenant KDS channel - accessible by staff, manager, tenant_admin of that tenant
Broadcast::channel('tenant.{tenantId}.kds', function ($user, int $tenantId) {
    return $user->tenant_id === $tenantId
        && $user->hasRole(UserRole::TenantAdmin, UserRole::Manager, UserRole::Staff);
});

// Tenant Display channel - accessible by any user of that tenant (including display kiosks)
Broadcast::channel('tenant.{tenantId}.display', function ($user, int $tenantId) {
    return $user->tenant_id === $tenantId;
});

// Tenant Admin channel - accessible by tenant_admin and manager only
Broadcast::channel('tenant.{tenantId}.admin', function ($user, int $tenantId) {
    return $user->tenant_id === $tenantId
        && $user->hasRole(UserRole::TenantAdmin, UserRole::Manager);
});
