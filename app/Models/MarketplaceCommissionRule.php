<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceCommissionRule extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'scope',
        'tenant_id',
        'property_id',
        'commission_type',
        'rate',
        'effective_from',
        'effective_to',
        'promo_name',
        'is_active',
    ];

    protected $casts = [
        'rate' => 'float',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function scopeActiveOn(Builder $query, $date = null): Builder
    {
        $d = $date ?? now()->toDateString();

        return $query->where('is_active', true)
            ->where('effective_from', '<=', $d)
            ->where(function ($q) use ($d) {
                $q->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', $d);
            });
    }
}
