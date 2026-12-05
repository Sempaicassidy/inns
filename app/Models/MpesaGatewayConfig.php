<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MpesaGatewayConfig extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'gateway_name',
        'environment',
        'api_key',
        'public_key',
        'service_provider_code',
        'api_base_url',
        'api_port',
        'session_lifetime',
        'haula_collection_account',
        'settlement_model',
        'default_commission_percentage',
        'is_active',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
        'created_by',
    ];

    protected $casts = [
        'api_key' => 'encrypted',
        'public_key' => 'encrypted',
        'api_port' => 'integer',
        'session_lifetime' => 'integer',
        'default_commission_percentage' => 'decimal:2',
        'is_active' => 'boolean',
        'last_tested_at' => 'datetime',
    ];

    /**
     * Retrieve the active or singleton M-Pesa gateway configuration.
     */
    public static function getActiveConfig(): ?self
    {
        return static::where('is_active', true)->first() ?? static::first();
    }

    /**
     * Get masked API key for UI display.
     */
    public function getMaskedApiKeyAttribute(): string
    {
        $raw = $this->api_key;
        if (! $raw) {
            return '';
        }
        $len = strlen($raw);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', max(0, $len - 6)).substr($raw, -6);
    }

    /**
     * Get masked Public Key status.
     */
    public function getHasPublicKeyAttribute(): bool
    {
        return ! empty($this->public_key);
    }
}
