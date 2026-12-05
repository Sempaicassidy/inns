<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceCommission;
use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\TenantPayout;
use App\Models\TenantSettlement;
use App\Services\CommissionService;
use App\Services\RoomAvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TenantMarketplaceController extends Controller
{
    public function __construct(
        protected RoomAvailabilityService $availabilityService,
        protected CommissionService $commissionService
    ) {}

    /**
     * Tenant Owner Marketplace Dashboard & Performance Metrics.
     */
    public function dashboard(Request $request): Response
    {
        $user = $request->user();
        $property = $user->property ?? Property::where('tenant_id', $user->tenant_id)->firstOrFail();
        $tenantId = $user->tenant_id;

        $listing = MarketplaceListing::firstOrCreate(
            ['property_id' => $property->id],
            [
                'tenant_id' => $tenantId,
                'slug' => Str::slug($property->name.'-'.rand(100, 999)),
                'title' => $property->name,
                'headline' => 'Luxury accommodation in '.($property->city ?? 'Tanzania'),
                'description' => 'Experience comfortable hospitality with modern amenities and scenic surroundings.',
                'destination' => $property->city ?? 'Zanzibar',
                'address' => $property->address,
                'city' => $property->city,
                'property_category' => $property->property_type ?? 'hotel',
                'star_rating' => 4.8,
                'review_count' => 12,
                'amenities' => ['Free Wifi', 'Swimming Pool', 'Air Conditioning', 'Restaurant & Bar', 'Free Breakfast', 'Airport Shuttle'],
                'photos' => [
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&auto=format&fit=crop&q=80',
                ],
                'checkin_policy' => 'Check-in from 14:00. Valid national ID or passport required.',
                'checkout_policy' => 'Check-out until 10:00 AM.',
                'cancellation_policy' => 'flexible',
                'is_published' => false,
                'approval_status' => 'pending',
                'instant_booking' => true,
                'online_booking_enabled' => true,
                'breakfast_included' => true,
            ]
        );

        $today = now()->toDateString();

        // Marketplace Reservations
        $mktBookingsQuery = Reservation::where('tenant_id', $tenantId)
            ->where('property_id', $property->id)
            ->where('source', 'marketplace');

        $totalMarketplaceBookings = (clone $mktBookingsQuery)->count();
        $confirmedMarketplaceBookings = (clone $mktBookingsQuery)->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])->count();
        $cancelledMarketplaceBookings = (clone $mktBookingsQuery)->where('status', 'cancelled')->count();

        $todayArrivals = (clone $mktBookingsQuery)->whereDate('check_in', $today)->whereNotIn('status', ['cancelled'])->with('guest')->get();
        $upcomingArrivals = (clone $mktBookingsQuery)->whereDate('check_in', '>', $today)->whereNotIn('status', ['cancelled'])->with('guest')->take(10)->get();
        $todayDepartures = (clone $mktBookingsQuery)->whereDate('check_out', $today)->whereNotIn('status', ['cancelled'])->with('guest')->get();

        // Financials & Commission Records
        $commissions = MarketplaceCommission::where('tenant_id', $tenantId)
            ->where('property_id', $property->id)
            ->latest()
            ->get();

        $grossRevenueMinor = $commissions->where('status', 'earned')->sum('gross_booking_value_minor');
        $commissionDeductedMinor = $commissions->where('status', 'earned')->sum('commission_amount_minor');
        $netSettlementMinor = $commissions->where('status', 'earned')->sum('net_tenant_payable_minor');

        $settlement = TenantSettlement::firstOrCreate(
            ['tenant_id' => $tenantId],
            ['currency' => 'TZS']
        );

        $payouts = TenantPayout::where('tenant_id', $tenantId)->latest()->get();
        $pendingPayoutsMinor = $payouts->where('status', 'pending')->sum('amount_minor');

        // Channel Distribution (Marketplace vs Walk-in vs Phone/Direct)
        $channelStats = Reservation::where('tenant_id', $tenantId)
            ->where('property_id', $property->id)
            ->selectRaw('source, count(*) as count, sum(total_minor) as total_minor')
            ->groupBy('source')
            ->get();

        // Room Categories & Live Inventory
        $roomTypes = RoomType::where('property_id', $property->id)->where('is_active', true)->get()->map(function ($rt) use ($today) {
            $inv = $this->availabilityService->getInventoryCounts($rt->id, $today);

            return array_merge($inv, [
                'code' => $rt->code,
                'name' => $rt->name,
                'base_price_minor' => (int) $rt->base_price_minor,
            ]);
        });

        // Commission Rule in effect
        $activeCommissionRule = $this->commissionService->getActiveCommissionRate($tenantId, $property->id);

        return Inertia::render('Owner/Marketplace', [
            'listing' => $listing,
            'property' => $property,
            'kpis' => [
                'total_marketplace_bookings' => $totalMarketplaceBookings,
                'confirmed_bookings' => $confirmedMarketplaceBookings,
                'cancelled_bookings' => $cancelledMarketplaceBookings,
                'gross_revenue_minor' => $grossRevenueMinor,
                'commission_deducted_minor' => $commissionDeductedMinor,
                'net_settlement_minor' => $netSettlementMinor,
                'current_payable_minor' => $settlement->current_payable_minor,
                'pending_payouts_minor' => $pendingPayoutsMinor,
                'commission_rate' => $activeCommissionRule['rate'],
            ],
            'todayArrivals' => $todayArrivals,
            'upcomingArrivals' => $upcomingArrivals,
            'todayDepartures' => $todayDepartures,
            'channelStats' => $channelStats,
            'roomCategories' => $roomTypes,
            'recentCommissions' => $commissions->take(15),
            'payouts' => $payouts,
        ]);
    }

    /**
     * Update Marketplace Hotel Listing details and publishing state.
     */
    public function updateListing(Request $request): RedirectResponse
    {
        $user = $request->user();
        $property = $user->property ?? Property::where('tenant_id', $user->tenant_id)->firstOrFail();

        $listing = MarketplaceListing::where('property_id', $property->id)->firstOrFail();

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'headline' => 'nullable|string|max:255',
            'description' => 'required|string',
            'destination' => 'required|string|max:100',
            'address' => 'nullable|string|max:255',
            'street_neighbourhood' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'region' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'place_id' => 'nullable|string|max:255',
            'property_category' => 'required|string',
            'amenities' => 'nullable|array',
            'photos' => 'nullable|array',
            'checkin_policy' => 'nullable|string',
            'checkout_policy' => 'nullable|string',
            'cancellation_policy' => 'required|in:flexible,moderate,strict,non_refundable',
            'instant_booking' => 'boolean',
            'online_booking_enabled' => 'boolean',
            'breakfast_included' => 'boolean',
            'is_published' => 'boolean',
        ]);

        // If toggling publish on, request approval if not yet approved
        if (! empty($validated['is_published']) && $listing->approval_status === 'rejected') {
            $validated['approval_status'] = 'pending';
        }

        // Keep listing slug synchronized with title
        if (! empty($validated['title'])) {
            $baseSlug = Str::slug($validated['title']);
            $existing = MarketplaceListing::where('slug', $baseSlug)->where('id', '!=', $listing->id)->exists();
            $validated['slug'] = $existing ? $baseSlug . '-' . substr($listing->id, 0, 4) : $baseSlug;
        }

        $listing->update($validated);

        // Keep physical property name and location synchronized
        $property->update([
            'name' => $validated['title'] ?? $property->name,
            'address' => $validated['address'] ?? $property->address,
            'street_neighbourhood' => $validated['street_neighbourhood'] ?? $property->street_neighbourhood,
            'city' => $validated['city'] ?? $property->city,
            'region' => $validated['region'] ?? $property->region,
            'country' => $validated['country'] ?? $property->country,
            'latitude' => $validated['latitude'] ?? $property->latitude,
            'longitude' => $validated['longitude'] ?? $property->longitude,
            'place_id' => $validated['place_id'] ?? $property->place_id,
        ]);

        return back()->with('success', 'Marketplace listing settings and Google Maps location updated successfully.');
    }

    /**
     * Tenant Owner requests a payout from their settlement balance.
     */
    public function requestPayout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1000',
            'payout_method' => 'required|in:bank_transfer,mpesa,tigopesa,airtelmoney',
            'account_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:50',
            'bank_or_network' => 'required|string|max:50',
        ]);

        $amountMinor = (int) ($validated['amount'] * 100);

        try {
            $this->commissionService->requestPayout(
                $tenantId,
                $amountMinor,
                $validated['payout_method'],
                [
                    'account_name' => $validated['account_name'],
                    'account_number' => $validated['account_number'],
                    'provider' => $validated['bank_or_network'],
                ],
                $user->id
            );

            return back()->with('success', 'Payout request submitted successfully. Haula Admin will review and disburse.');
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }
    }
}
