<?php

namespace App\Observers;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

class TenantObserver
{
    /**
     * Handle the Model "creating" event.
     */
    public function creating(Model $model): void
    {
        if (TenantContext::hasTenant() && !$model->tenant_id) {
            $model->tenant_id = TenantContext::getTenantId();
        }
    }
}
