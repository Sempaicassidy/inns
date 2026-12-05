<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    /**
     * Boot the BelongsToTenant trait.
     */
    protected static function bootBelongsToTenant(): void
    {
        static::creating(function ($model) {
            if (empty($model->tenant_id) && auth()->check() && auth()->user()->tenant_id) {
                $model->tenant_id = auth()->user()->tenant_id;
            }
        });

        static::addGlobalScope('tenant', function (Builder $builder) {
            if (! auth()->check() || auth()->user()->isSuperAdmin() || ! auth()->user()->tenant_id) {
                return;
            }

            // Public marketplace routes are cross-tenant by design: published
            // listings from every tenant must be visible to any visitor,
            // including authenticated hotel staff browsing the marketplace.
            // Tenant isolation is preserved on all non-marketplace routes.
            if (
                request()->routeIs('marketplace.*') ||
                request()->routeIs('home') ||
                request()->is('marketplace*') ||
                request()->is('hotels*') ||
                request()->is('hotel*') ||
                request()->is('/')
            ) {
                return;
            }

            $builder->where($builder->qualifyColumn('tenant_id'), auth()->user()->tenant_id);
        });
    }

    /**
     * Get the tenant that owns the model.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
