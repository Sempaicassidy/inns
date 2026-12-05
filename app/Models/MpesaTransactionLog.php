<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MpesaTransactionLog extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'tenant_id',
        'reservation_id',
        'booking_hold_id',
        'transaction_reference',
        'gateway_transaction_id',
        'conversation_id',
        'third_party_conversation_id',
        'customer_msisdn',
        'amount_minor',
        'currency',
        'commission_amount_minor',
        'tenant_share_minor',
        'action_type',
        'response_code',
        'response_description',
        'payment_status',
        'request_payload',
        'response_payload',
        'verified_at',
        'notes',
    ];

    protected $casts = [
        'amount_minor' => 'integer',
        'commission_amount_minor' => 'integer',
        'tenant_share_minor' => 'integer',
        'request_payload' => 'array',
        'response_payload' => 'array',
        'verified_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function bookingHold(): BelongsTo
    {
        return $this->belongsTo(BookingHold::class);
    }
}
