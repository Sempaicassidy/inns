<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class SmsProviderAccount extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'provider_name',
        'sender_id',
        'base_url',
        'username',
        'password',
        'api_token',
        'environment',
        'balance_credits_cached',
        'balance_checked_at',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'api_token' => 'encrypted',
            'balance_checked_at' => 'datetime',
            'is_active' => 'boolean',
            'settings' => 'array',
        ];
    }

    public static function getActiveAccount(): ?self
    {
        return self::where('is_active', true)->first();
    }

    /**
     * Decrypt encrypted credentials safely so a stale/mismatched APP_KEY
     * does not crash SMS dispatching or block updating credentials.
     */
    public function fromEncryptedString($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return parent::fromEncryptedString($value);
        } catch (DecryptException $e) {
            Log::warning('SmsProviderAccount credential decryption failed: '.$e->getMessage(), [
                'account_id' => $this->getKey(),
            ]);

            if ($this->looksLikeEncryptedPayload((string) $value)) {
                return null;
            }

            return (string) $value;
        }
    }

    protected function looksLikeEncryptedPayload(string $value): bool
    {
        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload)
            && isset($payload['iv'], $payload['value'], $payload['mac']);
    }
}
