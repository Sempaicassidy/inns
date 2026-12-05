<?php

namespace App\Services;

use App\Models\BookingHold;
use App\Models\Property;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class RoomAvailabilityService
{
    /**
     * Get detailed inventory counts for a room type.
     */
    public function getInventoryCounts(string $roomTypeId, ?string $date = null): array
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : now()->toDateString();
        $roomType = RoomType::findOrFail($roomTypeId);

        $totalPhysical = Room::where('room_type_id', $roomTypeId)
            ->where('is_active', true)
            ->count();

        $maintenance = Room::where('room_type_id', $roomTypeId)
            ->where('is_active', true)
            ->where('status_hk', 'out_of_order')
            ->count();

        $outOfService = Room::where('room_type_id', $roomTypeId)
            ->where('is_active', true)
            ->where('status_hk', 'out_of_service')
            ->count();

        $activePhysical = max(0, $totalPhysical - ($maintenance + $outOfService));

        // Occupied on target date
        $occupied = ReservationRoom::where('room_type_id', $roomTypeId)
            ->where('status', 'checked_in')
            ->where('check_in', '<=', $targetDate)
            ->where('check_out', '>', $targetDate)
            ->whereHas('reservation', fn ($q) => $q->where('status', 'checked_in'))
            ->count();

        // Confirmed reserved (not yet checked in) on target date
        $reserved = ReservationRoom::where('room_type_id', $roomTypeId)
            ->where('status', 'confirmed')
            ->where('check_in', '<=', $targetDate)
            ->where('check_out', '>', $targetDate)
            ->whereHas('reservation', fn ($q) => $q->where('status', 'confirmed'))
            ->count();

        // Active unexpired booking holds on target date
        $held = (int) BookingHold::where('room_type_id', $roomTypeId)
            ->active()
            ->where('check_in', '<=', $targetDate)
            ->where('check_out', '>', $targetDate)
            ->sum('rooms_count');

        $available = max(0, $activePhysical - ($occupied + $reserved + $held));

        return [
            'room_type_id' => $roomTypeId,
            'room_type_name' => $roomType->name,
            'date' => $targetDate,
            'total_physical_count' => $totalPhysical,
            'active_room_count' => $activePhysical,
            'maintenance_count' => $maintenance,
            'out_of_service_count' => $outOfService,
            'occupied_inventory' => $occupied,
            'reserved_inventory' => $reserved,
            'held_inventory' => $held,
            'available_inventory' => $available,
            'is_sold_out' => $available <= 0,
        ];
    }

    /**
     * Calculate minimum available rooms across a date range [checkIn, checkOut).
     */
    public function calculateAvailability(
        string $roomTypeId,
        string $checkIn,
        string $checkOut,
        ?string $excludeReservationId = null,
        ?string $excludeHoldId = null
    ): int {
        $cIn = Carbon::parse($checkIn)->startOfDay();
        $cOut = Carbon::parse($checkOut)->startOfDay();

        if ($cOut->lte($cIn)) {
            return 0;
        }

        // Clean expired holds first
        $this->cleanExpiredHolds();

        $totalPhysical = Room::where('room_type_id', $roomTypeId)
            ->where('is_active', true)
            ->count();

        $maintenance = Room::where('room_type_id', $roomTypeId)
            ->where('is_active', true)
            ->whereIn('status_hk', ['out_of_order', 'out_of_service'])
            ->count();

        $activePhysical = max(0, $totalPhysical - $maintenance);
        if ($activePhysical <= 0) {
            return 0;
        }

        // Night-by-night evaluation
        $period = CarbonPeriod::create($cIn, '1 day', $cOut->copy()->subDay());
        $minAvailable = $activePhysical;

        foreach ($period as $date) {
            $nightStr = $date->toDateString();

            // Booked rooms on this night
            $bookedQuery = ReservationRoom::where('room_type_id', $roomTypeId)
                ->whereIn('status', ['confirmed', 'checked_in'])
                ->where('check_in', '<=', $nightStr)
                ->where('check_out', '>', $nightStr)
                ->whereHas('reservation', function ($q) use ($excludeReservationId) {
                    $q->whereIn('status', ['confirmed', 'checked_in']);
                    if ($excludeReservationId) {
                        $q->where('id', '!=', $excludeReservationId);
                    }
                });

            $bookedCount = $bookedQuery->count();

            // Active holds on this night
            $holdsQuery = BookingHold::where('room_type_id', $roomTypeId)
                ->active()
                ->where('check_in', '<=', $nightStr)
                ->where('check_out', '>', $nightStr);

            if ($excludeHoldId) {
                $holdsQuery->where('id', '!=', $excludeHoldId);
            }

            $heldCount = (int) $holdsQuery->sum('rooms_count');

            $availableForNight = max(0, $activePhysical - ($bookedCount + $heldCount));
            if ($availableForNight < $minAvailable) {
                $minAvailable = $availableForNight;
            }

            if ($minAvailable <= 0) {
                return 0;
            }
        }

        return $minAvailable;
    }

    /**
     * Create temporary booking hold with pessimistic lock.
     */
    public function createHold(
        string $propertyId,
        string $roomTypeId,
        string $checkIn,
        string $checkOut,
        int $roomsCount,
        string $sessionId,
        int $durationMinutes = 15
    ): array {
        return DB::transaction(function () use ($propertyId, $roomTypeId, $checkIn, $checkOut, $roomsCount, $sessionId, $durationMinutes) {
            // Pessimistic lock on RoomType record to prevent race conditions
            $roomType = RoomType::where('id', $roomTypeId)->lockForUpdate()->firstOrFail();
            $property = Property::findOrFail($propertyId);

            // Re-validate availability under transaction lock
            $available = $this->calculateAvailability($roomTypeId, $checkIn, $checkOut);

            if ($available < $roomsCount) {
                return [
                    'success' => false,
                    'available' => $available,
                    'message' => $available === 0 ? 'FULLY BOOKED / SOLD OUT' : "Only {$available} room(s) available for selected dates.",
                    'hold' => null,
                ];
            }

            // Release any previous active hold for the same session and room type
            BookingHold::where('session_id', $sessionId)
                ->where('room_type_id', $roomTypeId)
                ->where('status', 'active')
                ->update(['status' => 'released']);

            $hold = BookingHold::create([
                'tenant_id' => $property->tenant_id,
                'property_id' => $property->id,
                'room_type_id' => $roomTypeId,
                'session_id' => $sessionId,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'rooms_count' => $roomsCount,
                'expires_at' => now()->addMinutes($durationMinutes),
                'status' => 'active',
            ]);

            return [
                'success' => true,
                'available' => $available - $roomsCount,
                'message' => 'Inventory hold secured for 15 minutes.',
                'hold' => $hold,
            ];
        });
    }

    /**
     * Release a booking hold.
     */
    public function releaseHold(string $holdId): bool
    {
        return (bool) BookingHold::where('id', $holdId)
            ->where('status', 'active')
            ->update(['status' => 'released']);
    }

    /**
     * Clean expired booking holds.
     */
    public function cleanExpiredHolds(): int
    {
        return BookingHold::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }

    /**
     * Find an available physical room for assignment.
     */
    public function findAvailablePhysicalRoom(string $roomTypeId, string $checkIn, string $checkOut): ?Room
    {
        $cIn = Carbon::parse($checkIn)->toDateString();
        $cOut = Carbon::parse($checkOut)->toDateString();

        return Room::where('room_type_id', $roomTypeId)
            ->where('is_active', true)
            ->whereNotIn('status_hk', ['out_of_order', 'out_of_service'])
            ->whereDoesntHave('reservationRooms', function ($q) use ($cIn, $cOut) {
                $q->whereIn('status', ['confirmed', 'checked_in'])
                    ->where('check_in', '<', $cOut)
                    ->where('check_out', '>', $cIn);
            })
            ->first();
    }
}
