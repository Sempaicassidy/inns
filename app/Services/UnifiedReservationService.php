<?php

namespace App\Services;

use App\Models\BookingHold;
use App\Models\Folio;
use App\Models\FolioLine;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UnifiedReservationService
{
    public function __construct(
        protected RoomAvailabilityService $availabilityService,
        protected CommissionService $commissionService
    ) {}

    /**
     * Create a reservation across any channel (marketplace, walk_in, receptionist, website).
     */
    public function createReservation(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $propertyId = $data['property_id'];
            $roomTypeId = $data['room_type_id'];
            $checkIn = Carbon::parse($data['check_in'])->toDateString();
            $checkOut = Carbon::parse($data['check_out'])->toDateString();
            $roomsCount = (int) ($data['rooms_count'] ?? 1);
            $holdId = $data['hold_id'] ?? null;
            $source = $data['source'] ?? 'walk_in';

            $property = Property::findOrFail($propertyId);
            $tenantId = $property->tenant_id;
            $roomType = RoomType::where('id', $roomTypeId)->lockForUpdate()->firstOrFail();

            // Validate Availability
            $available = $this->availabilityService->calculateAvailability(
                $roomTypeId,
                $checkIn,
                $checkOut,
                null,
                $holdId
            );

            if ($available < $roomsCount) {
                return [
                    'success' => false,
                    'message' => $available === 0
                        ? 'FULLY BOOKED / SOLD OUT: No rooms available for selected dates.'
                        : "Only {$available} room(s) available for selected dates.",
                    'reservation' => null,
                ];
            }

            // Find or create Guest
            $guest = null;
            if (! empty($data['guest_id'])) {
                $guest = Guest::find($data['guest_id']);
            }
            if (! $guest) {
                // Try find by phone or email within tenant
                $query = Guest::where('tenant_id', $tenantId);
                if (! empty($data['phone'])) {
                    $guest = (clone $query)->where('phone', $data['phone'])->first();
                }
                if (! $guest && ! empty($data['email'])) {
                    $guest = (clone $query)->where('email', $data['email'])->first();
                }

                if (! $guest) {
                    $guest = Guest::create([
                        'tenant_id' => $tenantId,
                        'first_name' => $data['first_name'] ?? 'Guest',
                        'last_name' => $data['last_name'] ?? 'User',
                        'phone' => $data['phone'] ?? null,
                        'email' => $data['email'] ?? null,
                        'nationality' => $data['nationality'] ?? 'Tanzanian',
                    ]);
                }
            }

            // Pricing
            $cIn = Carbon::parse($checkIn);
            $cOut = Carbon::parse($checkOut);
            $nights = max(1, $cIn->diffInDays($cOut));
            $ratePriceMinor = isset($data['rate_price_minor'])
                ? (int) $data['rate_price_minor']
                : (int) $roomType->base_price_minor;
            $totalMinor = $ratePriceMinor * $nights * $roomsCount;
            $depositMinor = (int) ($data['deposit_minor'] ?? 0);

            // Rate Plan
            $ratePlanId = $data['rate_plan_id']
                ?? RatePlan::where('property_id', $propertyId)->where('is_active', true)->first()?->id
                ?? RatePlan::where('is_active', true)->first()?->id;

            // Guaranteed Unique Ref No
            $year = now()->year;
            $prefix = $source === 'marketplace' ? 'MKT' : 'RES';
            do {
                $refNo = sprintf('%s-%d-%04d%s', $prefix, $year, rand(1000, 9999), strtoupper(Str::random(2)));
            } while (Reservation::where('ref_no', $refNo)->where('property_id', $propertyId)->exists());

            $status = $data['status'] ?? 'confirmed';
            $paymentStatus = $data['payment_status'] ?? ($depositMinor >= $totalMinor ? 'paid' : ($depositMinor > 0 ? 'partially_paid' : 'pending'));

            $reservation = Reservation::create([
                'tenant_id' => $tenantId,
                'property_id' => $propertyId,
                'marketplace_listing_id' => $data['marketplace_listing_id'] ?? null,
                'ref_no' => $refNo,
                'guest_id' => $guest->id,
                'source' => $source,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'check_in' => $checkIn,
                'check_in_time' => $data['check_in_time'] ?? '14:00',
                'check_out' => $checkOut,
                'check_out_time' => $data['check_out_time'] ?? '10:00',
                'adults' => $data['adults'] ?? 1,
                'children' => $data['children'] ?? 0,
                'total_minor' => $totalMinor,
                'deposit_minor' => $depositMinor,
                'receipt_no' => $data['receipt_no'] ?? null,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'receptionist_name' => $data['receptionist_name'] ?? ($source === 'marketplace' ? 'Online Marketplace' : 'Front Desk'),
                'notes' => $data['notes'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]);

            // Assign physical room if requested or available
            $assignedRoomId = $data['room_id'] ?? null;
            if (! $assignedRoomId && ! empty($data['auto_assign_room'])) {
                $availablePhysical = $this->availabilityService->findAvailablePhysicalRoom($roomTypeId, $checkIn, $checkOut);
                $assignedRoomId = $availablePhysical?->id;
            }

            // Create ReservationRoom
            $resRoom = ReservationRoom::create([
                'tenant_id' => $tenantId,
                'reservation_id' => $reservation->id,
                'room_type_id' => $roomTypeId,
                'room_id' => $assignedRoomId,
                'rate_plan_id' => $ratePlanId,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'rate_price_minor' => $ratePriceMinor,
                'status' => $status,
            ]);

            // Convert hold if exists
            if ($holdId) {
                BookingHold::where('id', $holdId)->update(['status' => 'converted']);
            }

            // Create Folio
            $folioNumber = sprintf('FOL-%05d', Folio::count() + 1);
            $folio = Folio::create([
                'tenant_id' => $tenantId,
                'property_id' => $propertyId,
                'reservation_id' => $reservation->id,
                'folio_number' => $folioNumber,
                'owner_type' => 'guest',
                'owner_id' => $guest->id,
                'currency' => $property->currency ?? 'TZS',
                'total_charges_minor' => $totalMinor,
                'total_payments_minor' => $depositMinor,
                'balance_minor' => $totalMinor - $depositMinor,
                'status' => ($totalMinor - $depositMinor <= 0) ? 'settled' : 'open',
            ]);

            // Room charge line item
            FolioLine::create([
                'tenant_id' => $tenantId,
                'folio_id' => $folio->id,
                'business_date' => $checkIn,
                'line_type' => 'room',
                'description' => "Room Stay - {$roomType->name} ({$nights} night(s))",
                'amount_minor' => $totalMinor,
                'tax_minor' => 0,
                'source_ref' => $refNo,
            ]);

            // Record payment if deposit made
            if ($depositMinor > 0) {
                Payment::create([
                    'tenant_id' => $tenantId,
                    'folio_id' => $folio->id,
                    'business_date' => $checkIn,
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'provider' => $data['payment_provider'] ?? null,
                    'provider_ref' => $data['provider_ref'] ?? $refNo,
                    'amount_minor' => $depositMinor,
                    'currency' => $property->currency ?? 'TZS',
                    'status' => 'confirmed',
                    'received_by' => $data['created_by'] ?? null,
                    'notes' => 'Booking payment for '.$refNo,
                ]);
            }

            // Record Commission if marketplace booking
            if ($source === 'marketplace' && $paymentStatus === 'paid') {
                $commission = $this->commissionService->recordCommission($reservation, $data['gateway_fee_minor'] ?? 0);
                app(MarketplaceNotificationService::class)->notifyBookingConfirmed($reservation, $commission);
            }

            return [
                'success' => true,
                'message' => 'Reservation confirmed successfully.',
                'reservation' => $reservation->load(['reservationRooms.roomType', 'reservationRooms.room', 'guest', 'folios']),
            ];
        });
    }

    /**
     * Cancel reservation and immediately release inventory.
     */
    public function cancelReservation(string $reservationId, string $reason = 'Cancelled by customer'): array
    {
        return DB::transaction(function () use ($reservationId, $reason) {
            $reservation = Reservation::where('id', $reservationId)->lockForUpdate()->firstOrFail();

            if (in_array($reservation->status, ['cancelled', 'checked_out'])) {
                return [
                    'success' => false,
                    'message' => "Reservation is already {$reservation->status}.",
                    'reservation' => $reservation,
                ];
            }

            $reservation->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
            ]);

            ReservationRoom::where('reservation_id', $reservationId)
                ->update(['status' => 'cancelled']);

            // Free physical room occupancy if it was checked in or blocked
            $roomIds = ReservationRoom::where('reservation_id', $reservationId)->pluck('room_id')->filter();
            if ($roomIds->isNotEmpty()) {
                Room::whereIn('id', $roomIds)
                    ->where('status_occupancy', 'occupied')
                    ->update(['status_occupancy' => 'vacant']);
            }

            // Reverse Commission if marketplace booking
            if ($reservation->source === 'marketplace') {
                $this->commissionService->reverseCommission($reservation, $reason);
                app(MarketplaceNotificationService::class)->notifyBookingCancelled($reservation, $reason);
            }

            return [
                'success' => true,
                'message' => 'Reservation successfully cancelled. Room inventory has been released.',
                'reservation' => $reservation->fresh(),
            ];
        });
    }
}
