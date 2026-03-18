<?php

namespace App\Support\Traits;

use App\Scopes\TenantScope;
use App\Support\Helpers\TenantContext;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (self $model): void {
            if (empty($model->tenant_id)) {
                $model->tenant_id = TenantContext::getId()
                    ?? throw new \RuntimeException(
                        'Attempted to create ' . static::class . ' without a tenant context.'
                    );
            }
        });
    }
}
