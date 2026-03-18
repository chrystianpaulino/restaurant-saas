<?php

namespace App\Scopes;

use App\Support\Helpers\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = TenantContext::getId();

        if ($tenantId === null) {
            // Master admin context — no filter applied
            return;
        }

        $builder->where($model->getTable() . '.tenant_id', $tenantId);
    }
}
