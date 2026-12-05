<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSettlement extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'tenant_id',
        'accumulated_gross_minor',
        'accumulated_commission_minor',
        'accumulated_payouts_minor',
        'current_payable_minor',
        'currency',
    ];

    protected $casts = [
        'accumulated_gross_minor' => 'integer',
        'accumulated_commission_minor' => 'integer',
        'accumulated_payouts_minor' => 'integer',
        'current_payable_minor' => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
