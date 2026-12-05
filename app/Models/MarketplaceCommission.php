<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceCommission extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'reservation_id',
        'tenant_id',
        'property_id',
        'booking_ref',
        'gross_booking_value_minor',
        'commission_rate',
        'commission_amount_minor',
        'gateway_fee_minor',
        'tax_minor',
        'net_tenant_payable_minor',
        'status',
        'settled_at',
        'refund_amount_minor',
        'notes',
    ];

    protected $casts = [
        'gross_booking_value_minor' => 'integer',
        'commission_rate' => 'float',
        'commission_amount_minor' => 'integer',
        'gateway_fee_minor' => 'integer',
        'tax_minor' => 'integer',
        'net_tenant_payable_minor' => 'integer',
        'refund_amount_minor' => 'integer',
        'settled_at' => 'datetime',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
