<?php

namespace App\Services;

use App\Models\MarketplaceCommission;
use App\Models\Reservation;
use App\Models\SystemNotification;
use App\Models\Tenant;
use App\Models\TenantAuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class MarketplaceNotificationService
{
    /**
     * Notify all parties on new marketplace booking and payment.
     */
    public function notifyBookingConfirmed(Reservation $reservation, MarketplaceCommission $commission): void
    {
        $tenantId = $reservation->tenant_id;
        $propertyId = $reservation->property_id;
        $refNo = $reservation->ref_no;
        $guestName = $reservation->guest ? "{$reservation->guest->first_name} {$reservation->guest->last_name}" : 'Guest';
        $grossFormatted = number_format($reservation->total_minor / 100, 2);
        $commissionFormatted = number_format($commission->commission_amount_minor / 100, 2);

        // 1. Notify Tenant Owner and Managers (In-App)
        SystemNotification::create([
            'tenant_id' => $tenantId,
            'property_id' => $propertyId,
            'target_role' => 'manager',
            'category' => 'marketplace_booking',
            'severity' => 'info',
            'title' => 'New Marketplace Booking',
            'message' => "New confirmed booking {$refNo} for {$guestName}. Total: TZS {$grossFormatted}. Dates: {$reservation->check_in} to {$reservation->check_out}.",
            'action_url' => "/reservations?search={$refNo}",
        ]);

        // 2. Notify Haula Super Admins
        $superAdmins = User::where('role', 'super_admin')->get();
        foreach ($superAdmins as $admin) {
            SystemNotification::create([
                'tenant_id' => $tenantId,
                'property_id' => $propertyId,
                'user_id' => $admin->id,
                'target_role' => 'super_admin',
                'category' => 'haula_commission',
                'severity' => 'info',
                'title' => 'Haula Commission Earned',
                'message' => "Marketplace booking {$refNo} completed. Commission earned: TZS {$commissionFormatted} ({$commission->commission_rate}%).",
                'action_url' => '/saas-admin/marketplace',
            ]);
        }

        // 3. Log Audit Trail
        TenantAuditEvent::create([
            'tenant_id' => $tenantId,
            'module' => 'marketplace',
            'action_type' => 'created',
            'description' => "Marketplace booking {$refNo} confirmed for {$guestName}. Gross: TZS {$grossFormatted}, Commission: TZS {$commissionFormatted}.",
        ]);

        // 4. Customer SMS / Email dispatch simulation log
        Log::info("DISPATCH NOTIFICATION [CUSTOMER]: Booking {$refNo} confirmed. Receipt delivered to {$reservation->guest?->email} / {$reservation->guest?->phone}.");
    }

    /**
     * Notify on booking cancellation and refund.
     */
    public function notifyBookingCancelled(Reservation $reservation, string $reason): void
    {
        $tenantId = $reservation->tenant_id;
        $propertyId = $reservation->property_id;
        $refNo = $reservation->ref_no;
        $guestName = $reservation->guest ? "{$reservation->guest->first_name} {$reservation->guest->last_name}" : 'Guest';

        // Notify Tenant
        SystemNotification::create([
            'tenant_id' => $tenantId,
            'property_id' => $propertyId,
            'target_role' => 'manager',
            'category' => 'marketplace_cancellation',
            'severity' => 'warning',
            'title' => 'Marketplace Booking Cancelled',
            'message' => "Booking {$refNo} ({$guestName}) was cancelled. Reason: {$reason}. Room inventory has been restored.",
            'action_url' => "/reservations?search={$refNo}",
        ]);

        // Notify Haula
        $superAdmins = User::where('role', 'super_admin')->get();
        foreach ($superAdmins as $admin) {
            SystemNotification::create([
                'tenant_id' => $tenantId,
                'property_id' => $propertyId,
                'user_id' => $admin->id,
                'target_role' => 'super_admin',
                'category' => 'haula_refund',
                'severity' => 'warning',
                'title' => 'Marketplace Booking Refunded/Reversed',
                'message' => "Commission reversed for booking {$refNo}. Reason: {$reason}.",
                'action_url' => '/saas-admin/marketplace',
            ]);
        }

        TenantAuditEvent::create([
            'tenant_id' => $tenantId,
            'module' => 'marketplace',
            'action_type' => 'deleted',
            'description' => "Booking {$refNo} cancelled. Reason: {$reason}.",
        ]);
    }
}
