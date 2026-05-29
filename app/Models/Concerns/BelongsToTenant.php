<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model) {
            if (\App\Support\TenantContext::hasTenant() && !$model->tenant_id) {
                $model->tenant_id = \App\Support\TenantContext::getTenantId();
            }
        });
    }
}
