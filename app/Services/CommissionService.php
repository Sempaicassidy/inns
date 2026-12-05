<?php

namespace App\Services;

use App\Models\MarketplaceCommission;
use App\Models\MarketplaceCommissionRule;
use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\TenantPayout;
use App\Models\TenantSettlement;
use Illuminate\Support\Facades\DB;

class CommissionService
{
    /**
     * Determine active commission rate for a property/tenant.
     * Priority:
     * 1. Property-specific active rule
     * 2. Listing custom commission rate
     * 3. Tenant-specific active rule
     * 4. Global default rule
     * 5. Default 10.00%
     */
    public function getActiveCommissionRate(string $tenantId, string $propertyId, ?string $date = null): array
    {
        $d = $date ?? now()->toDateString();

        // 1. Property rule
        $propertyRule = MarketplaceCommissionRule::where('scope', 'property')
            ->where('property_id', $propertyId)
            ->activeOn($d)
            ->latest('created_at')
            ->first();

        if ($propertyRule) {
            return [
                'type' => $propertyRule->commission_type,
                'rate' => (float) $propertyRule->rate,
                'rule_id' => $propertyRule->id,
                'scope' => 'property',
            ];
        }

        // 2. Listing custom commission
        $listing = MarketplaceListing::where('property_id', $propertyId)->first();
        if ($listing && $listing->custom_commission_rate !== null) {
            return [
                'type' => 'percentage',
                'rate' => (float) $listing->custom_commission_rate,
                'rule_id' => null,
                'scope' => 'listing_override',
            ];
        }

        // 3. Tenant rule
        $tenantRule = MarketplaceCommissionRule::where('scope', 'tenant')
            ->where('tenant_id', $tenantId)
            ->activeOn($d)
            ->latest('created_at')
            ->first();

        if ($tenantRule) {
            return [
                'type' => $tenantRule->commission_type,
                'rate' => (float) $tenantRule->rate,
                'rule_id' => $tenantRule->id,
                'scope' => 'tenant',
            ];
        }

        // 4. Global rule
        $globalRule = MarketplaceCommissionRule::where('scope', 'global')
            ->activeOn($d)
            ->latest('created_at')
            ->first();

        if ($globalRule) {
            return [
                'type' => $globalRule->commission_type,
                'rate' => (float) $globalRule->rate,
                'rule_id' => $globalRule->id,
                'scope' => 'global',
            ];
        }

        // 5. Hardcoded default fallback (10%)
        return [
            'type' => 'percentage',
            'rate' => 10.00,
            'rule_id' => null,
            'scope' => 'system_default',
        ];
    }

    /**
     * Calculate and record commission for a confirmed marketplace reservation.
     */
    public function recordCommission(Reservation $reservation, ?int $gatewayFeeMinor = null): MarketplaceCommission
    {
        return DB::transaction(function () use ($reservation, $gatewayFeeMinor) {
            $existing = MarketplaceCommission::where('reservation_id', $reservation->id)->first();
            if ($existing) {
                return $existing;
            }

            $rateInfo = $this->getActiveCommissionRate($reservation->tenant_id, $reservation->property_id, $reservation->check_in);
            $grossValue = (int) $reservation->total_minor;

            $commissionAmount = 0;
            if ($rateInfo['type'] === 'fixed') {
                $commissionAmount = (int) $rateInfo['rate'];
            } else {
                $commissionAmount = (int) round(($grossValue * $rateInfo['rate']) / 100);
            }

            $gatewayFee = $gatewayFeeMinor ?? 0;
            $taxMinor = 0; // Tax if applicable
            $netTenantPayable = max(0, $grossValue - ($commissionAmount + $gatewayFee + $taxMinor));

            $commission = MarketplaceCommission::create([
                'reservation_id' => $reservation->id,
                'tenant_id' => $reservation->tenant_id,
                'property_id' => $reservation->property_id,
                'booking_ref' => $reservation->ref_no,
                'gross_booking_value_minor' => $grossValue,
                'commission_rate' => $rateInfo['rate'],
                'commission_amount_minor' => $commissionAmount,
                'gateway_fee_minor' => $gatewayFee,
                'tax_minor' => $taxMinor,
                'net_tenant_payable_minor' => $netTenantPayable,
                'status' => 'earned',
                'notes' => "Applied {$rateInfo['scope']} rule ({$rateInfo['rate']}%)",
            ]);

            // Update Tenant Settlement Account
            $settlement = TenantSettlement::firstOrCreate(
                ['tenant_id' => $reservation->tenant_id],
                [
                    'accumulated_gross_minor' => 0,
                    'accumulated_commission_minor' => 0,
                    'accumulated_payouts_minor' => 0,
                    'current_payable_minor' => 0,
                    'currency' => 'TZS',
                ]
            );

            $settlement->increment('accumulated_gross_minor', $grossValue);
            $settlement->increment('accumulated_commission_minor', $commissionAmount);
            $settlement->increment('current_payable_minor', $netTenantPayable);

            return $commission;
        });
    }

    /**
     * Reverse commission on booking refund or cancellation.
     */
    public function reverseCommission(Reservation $reservation, string $reason = 'Cancelled by guest'): ?MarketplaceCommission
    {
        return DB::transaction(function () use ($reservation, $reason) {
            $commission = MarketplaceCommission::where('reservation_id', $reservation->id)->first();
            if (! $commission || $commission->status === 'refunded') {
                return $commission;
            }

            $commission->update([
                'status' => 'refunded',
                'refund_amount_minor' => $commission->commission_amount_minor,
                'notes' => $commission->notes." | Refunded: {$reason}",
            ]);

            // Deduct from tenant settlement
            $settlement = TenantSettlement::where('tenant_id', $reservation->tenant_id)->first();
            if ($settlement) {
                $settlement->decrement('accumulated_gross_minor', $commission->gross_booking_value_minor);
                $settlement->decrement('accumulated_commission_minor', $commission->commission_amount_minor);
                $settlement->decrement('current_payable_minor', $commission->net_tenant_payable_minor);
            }

            return $commission;
        });
    }

    /**
     * Request a tenant payout.
     */
    public function requestPayout(string $tenantId, int $amountMinor, string $method, array $recipientDetails, ?int $userId = null): TenantPayout
    {
        return DB::transaction(function () use ($tenantId, $amountMinor, $method, $recipientDetails, $userId) {
            $settlement = TenantSettlement::where('tenant_id', $tenantId)->lockForUpdate()->firstOrFail();

            if ($settlement->current_payable_minor < $amountMinor) {
                throw new \InvalidArgumentException('Requested payout amount exceeds current available settlement balance.');
            }

            $ref = sprintf('PAYOUT-%s-%04d', now()->format('ymd'), rand(1000, 9999));

            $payout = TenantPayout::create([
                'tenant_id' => $tenantId,
                'payout_reference' => $ref,
                'amount_minor' => $amountMinor,
                'currency' => 'TZS',
                'payout_method' => $method,
                'recipient_details' => $recipientDetails,
                'status' => 'pending',
                'requested_by' => $userId,
            ]);

            return $payout;
        });
    }

    /**
     * Approve and process a payout.
     */
    public function approvePayout(string $payoutId, int $approverId): TenantPayout
    {
        return DB::transaction(function () use ($payoutId, $approverId) {
            $payout = TenantPayout::where('id', $payoutId)->lockForUpdate()->firstOrFail();

            if ($payout->status !== 'pending') {
                throw new \InvalidArgumentException('Payout is not in pending status.');
            }

            $settlement = TenantSettlement::where('tenant_id', $payout->tenant_id)->lockForUpdate()->firstOrFail();
            $settlement->decrement('current_payable_minor', $payout->amount_minor);
            $settlement->increment('accumulated_payouts_minor', $payout->amount_minor);

            $payout->update([
                'status' => 'processed',
                'approved_by' => $approverId,
                'processed_at' => now(),
            ]);

            return $payout;
        });
    }
}
