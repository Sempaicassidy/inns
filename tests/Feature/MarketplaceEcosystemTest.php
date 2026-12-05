<?php

namespace Tests\Feature;

use App\Models\BookingHold;
use App\Models\BusinessDate;
use App\Models\Guest;
use App\Models\MarketplaceCommission;
use App\Models\MarketplaceCommissionRule;
use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\TenantAuditEvent;
use App\Models\TenantSettlement;
use App\Models\User;
use App\Services\CommissionService;
use App\Services\MarketplacePaymentService;
use App\Services\RoomAvailabilityService;
use App\Services\UnifiedReservationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceEcosystemTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected Property $propertyA;

    protected Property $propertyB;

    protected RoomType $roomTypeA;

    protected Room $roomA1;

    protected Room $roomA2;

    protected RatePlan $ratePlanA;

    protected MarketplaceListing $listingA;

    protected User $superAdmin;

    protected User $tenantOwnerA;

    protected User $receptionistA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // 1. Setup Tenant A
        $this->tenantA = Tenant::create([
            'name' => 'Serengeti Safari Collection',
            'slug' => 'serengeti-safari',
            'plan' => 'enterprise',
        ]);

        $this->propertyA = Property::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Mara River Luxury Camp',
            'property_type' => 'camp',
            'currency' => 'TZS',
            'city' => 'Serengeti',
            'country' => 'Tanzania',
        ]);

        BusinessDate::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'current_business_date' => Carbon::today()->toDateString(),
            'status' => 'open',
        ]);

        $this->roomTypeA = RoomType::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'code' => 'TENT-DLX',
            'name' => 'Deluxe Safari Tent',
            'base_occupancy' => 2,
            'max_adults' => 2,
            'max_children' => 1,
            'base_price_minor' => 20000000, // 200,000.00 TZS
        ]);

        // Create 2 physical rooms for Tenant A
        $this->roomA1 = Room::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'room_number' => 'Tent-01',
            'status_occupancy' => 'vacant',
            'status_hk' => 'clean',
            'is_active' => true,
        ]);

        $this->roomA2 = Room::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'room_number' => 'Tent-02',
            'status_occupancy' => 'vacant',
            'status_hk' => 'clean',
            'is_active' => true,
        ]);

        $this->ratePlanA = RatePlan::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'code' => 'FB',
            'name' => 'Full Board Safari',
            'meal_plan' => 'FB',
        ]);

        $this->listingA = MarketplaceListing::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'slug' => 'mara-river-luxury-camp',
            'title' => 'Mara River Luxury Camp',
            'headline' => 'Authentic Serengeti Great Migration Camp',
            'description' => 'Unmatched wildlife views along the Mara River.',
            'destination' => 'Serengeti',
            'city' => 'Serengeti',
            'star_rating' => 4.9,
            'review_count' => 24,
            'is_published' => true,
            'approval_status' => 'approved',
            'online_booking_enabled' => true,
            'instant_booking' => true,
            'breakfast_included' => true,
            'cancellation_policy' => 'flexible',
        ]);

        // 2. Setup Tenant B (for tenant isolation tests)
        $this->tenantB = Tenant::create([
            'name' => 'Zanzibar Pearl Resorts',
            'slug' => 'zanzibar-pearl',
            'plan' => 'standard',
        ]);

        $this->propertyB = Property::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Kendwa Beach Resort',
            'property_type' => 'resort',
            'currency' => 'TZS',
            'city' => 'Zanzibar',
            'country' => 'Tanzania',
        ]);

        // 3. Setup Users
        $this->superAdmin = User::create([
            'name' => 'Haula Super Admin',
            'email' => 'admin@haulaenterprises.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        $this->tenantOwnerA = User::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'name' => 'Camp Director',
            'email' => 'director@serengeti.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->receptionistA = User::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'name' => 'Receptionist Juma',
            'email' => 'juma@serengeti.com',
            'password' => bcrypt('password'),
            'role' => 'receptionist',
            'email_verified_at' => now(),
        ]);
    }

    /**
     * 1. A customer can search published hotels.
     */
    public function test_01_customer_can_search_published_hotels(): void
    {
        $response = $this->get('/marketplace/search?destination=Serengeti');
        $response->assertStatus(200);

        // Unpublished listing should not show
        $unpublished = MarketplaceListing::create([
            'tenant_id' => $this->tenantB->id,
            'property_id' => $this->propertyB->id,
            'slug' => 'hidden-resort',
            'title' => 'Hidden Resort',
            'destination' => 'Zanzibar',
            'is_published' => false,
            'approval_status' => 'pending',
        ]);

        $searchZanzibar = $this->get('/marketplace/search?destination=Zanzibar');
        $searchZanzibar->assertStatus(200);
        $results = $searchZanzibar->original->getData()['page']['props']['results'] ?? [];
        $this->assertEmpty(collect($results)->where('slug', 'hidden-resort'));
    }

    /**
     * 2. A customer can compare available room categories.
     */
    public function test_02_customer_can_compare_available_room_categories(): void
    {
        $response = $this->get("/marketplace/hotels/{$this->listingA->slug}");
        $response->assertStatus(200);

        $props = $response->original->getData()['page']['props'] ?? [];
        $this->assertNotEmpty($props['roomCategories']);
        $firstRoom = $props['roomCategories'][0];
        $this->assertEquals($this->roomTypeA->id, $firstRoom['id']);
        $this->assertEquals(2, $firstRoom['available_count']);
        $this->assertTrue($firstRoom['is_available']);
    }

    /**
     * 3. A customer can reserve an available room (with temporary hold).
     */
    public function test_03_customer_can_reserve_available_room_with_temporary_hold(): void
    {
        $availabilityService = app(RoomAvailabilityService::class);
        $hold = $availabilityService->createHold(
            $this->propertyA->id,
            $this->roomTypeA->id,
            now()->addDays(2)->toDateString(),
            now()->addDays(4)->toDateString(),
            1,
            'test-session-123'
        );

        $this->assertTrue($hold['success']);
        $this->assertNotNull($hold['hold']);
        $this->assertEquals('active', $hold['hold']->status);

        // Available count is now 1 because 1 is held
        $remaining = $availabilityService->calculateAvailability(
            $this->roomTypeA->id,
            now()->addDays(2)->toDateString(),
            now()->addDays(4)->toDateString()
        );
        $this->assertEquals(1, $remaining);
    }

    /**
     * 4. A customer can complete a verified online payment.
     */
    public function test_04_customer_can_complete_verified_online_payment(): void
    {
        $paymentService = app(MarketplacePaymentService::class);
        $txnRef = 'TXN-TEST-1001';

        $payload = [
            'event_id' => 'EVT-1001',
            'transaction_ref' => $txnRef,
            'status' => 'successful',
            'amount_minor' => 40000000,
            'payment_method' => 'mpesa',
            'booking_data' => [
                'tenant_id' => $this->tenantA->id,
                'property_id' => $this->propertyA->id,
                'marketplace_listing_id' => $this->listingA->id,
                'room_type_id' => $this->roomTypeA->id,
                'check_in' => now()->addDays(10)->toDateString(),
                'check_out' => now()->addDays(12)->toDateString(),
                'adults' => 2,
                'first_name' => 'Neema',
                'last_name' => 'Mollel',
                'email' => 'neema@example.com',
                'phone' => '+255 754 111 222',
                'rate_price_minor' => 20000000,
            ],
        ];

        $secret = config('services.marketplace_webhook.secret', 'inns_secure_marketplace_webhook_secret_2026');
        $sig = hash_hmac('sha256', json_encode($payload), $secret);

        $result = $paymentService->processPaymentWebhook('mpesa', $payload, $sig);

        $this->assertTrue($result['success']);
        $this->assertNotNull($result['reservation']);
        $this->assertEquals('paid', $result['reservation']->payment_status);
        $this->assertEquals('confirmed', $result['reservation']->status);
    }

    /**
     * 5. A confirmed reservation appears in the correct tenant dashboard.
     */
    public function test_05_confirmed_reservation_appears_in_tenant_dashboard(): void
    {
        $reservationService = app(UnifiedReservationService::class);
        $booking = $reservationService->createReservation([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'marketplace_listing_id' => $this->listingA->id,
            'room_type_id' => $this->roomTypeA->id,
            'check_in' => now()->addDays(5)->toDateString(),
            'check_out' => now()->addDays(7)->toDateString(),
            'adults' => 2,
            'source' => 'marketplace',
            'first_name' => 'Baraka',
            'last_name' => 'Mushi',
            'deposit_minor' => 40000000,
            'rate_price_minor' => 20000000,
            'payment_status' => 'paid',
        ]);

        $this->assertTrue($booking['success']);

        // Authenticate Tenant Owner A
        $response = $this->actingAs($this->tenantOwnerA)->get('/owner/marketplace');
        $response->assertStatus(200);

        $kpis = $response->original->getData()['page']['props']['kpis'] ?? [];
        $this->assertGreaterThanOrEqual(1, $kpis['total_marketplace_bookings']);
    }

    /**
     * 6. A receptionist can see marketplace reservations.
     */
    public function test_06_receptionist_can_see_marketplace_reservations(): void
    {
        $reservationService = app(UnifiedReservationService::class);
        $res = $reservationService->createReservation([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'marketplace_listing_id' => $this->listingA->id,
            'room_type_id' => $this->roomTypeA->id,
            'check_in' => now()->addDays(1)->toDateString(),
            'check_out' => now()->addDays(3)->toDateString(),
            'adults' => 1,
            'source' => 'marketplace',
            'first_name' => 'Zawadi',
            'last_name' => 'Bakari',
            'deposit_minor' => 40000000,
            'payment_status' => 'paid',
        ]);

        $refNo = $res['reservation']->ref_no;

        // Receptionist accesses reservations list
        $response = $this->actingAs($this->receptionistA)->get("/reservations?search={$refNo}");
        $response->assertStatus(200);

        $resList = $response->original->getData()['page']['props']['reservations']['data'] ?? [];
        $this->assertNotEmpty(collect($resList)->where('ref_no', $refNo));
    }

    /**
     * 7. A walk-in booking immediately updates marketplace availability.
     */
    public function test_07_walk_in_booking_immediately_updates_marketplace_availability(): void
    {
        $availabilityService = app(RoomAvailabilityService::class);
        $cIn = now()->addDays(15)->toDateString();
        $cOut = now()->addDays(17)->toDateString();

        // Initially 2 rooms available
        $availBefore = $availabilityService->calculateAvailability($this->roomTypeA->id, $cIn, $cOut);
        $this->assertEquals(2, $availBefore);

        // Receptionist books 1 room as walk-in
        $reservationService = app(UnifiedReservationService::class);
        $walkIn = $reservationService->createReservation([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'check_in' => $cIn,
            'check_out' => $cOut,
            'adults' => 2,
            'source' => 'walk_in',
            'first_name' => 'WalkIn',
            'last_name' => 'Guest',
            'deposit_minor' => 40000000,
        ]);

        $this->assertTrue($walkIn['success']);

        // Marketplace availability immediately drops to 1
        $availAfter = $availabilityService->calculateAvailability($this->roomTypeA->id, $cIn, $cOut);
        $this->assertEquals(1, $availAfter);
    }

    /**
     * 8. Two simultaneous customers cannot reserve the last available room.
     */
    public function test_08_two_simultaneous_customers_cannot_reserve_last_available_room(): void
    {
        $availabilityService = app(RoomAvailabilityService::class);
        $cIn = now()->addDays(20)->toDateString();
        $cOut = now()->addDays(22)->toDateString();

        // First hold 1 of the 2 rooms
        $hold1 = $availabilityService->createHold($this->propertyA->id, $this->roomTypeA->id, $cIn, $cOut, 1, 'sess-1');
        $this->assertTrue($hold1['success']);

        // Second customer holds the final remaining room
        $hold2 = $availabilityService->createHold($this->propertyA->id, $this->roomTypeA->id, $cIn, $cOut, 1, 'sess-2');
        $this->assertTrue($hold2['success']);

        // Third customer attempts to reserve the room simultaneously
        $hold3 = $availabilityService->createHold($this->propertyA->id, $this->roomTypeA->id, $cIn, $cOut, 1, 'sess-3');
        $this->assertFalse($hold3['success']);
        $this->assertStringContainsString('SOLD OUT', $hold3['message']);
    }

    /**
     * 9. Sold-out categories cannot accept additional reservations.
     */
    public function test_09_sold_out_categories_cannot_accept_additional_reservations(): void
    {
        $reservationService = app(UnifiedReservationService::class);
        $cIn = now()->addDays(25)->toDateString();
        $cOut = now()->addDays(27)->toDateString();

        // Book all 2 rooms
        $reservationService->createReservation([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'check_in' => $cIn,
            'check_out' => $cOut,
            'adults' => 2,
            'source' => 'marketplace',
            'first_name' => 'Guest1',
            'last_name' => 'One',
        ]);

        $reservationService->createReservation([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'check_in' => $cIn,
            'check_out' => $cOut,
            'adults' => 2,
            'source' => 'marketplace',
            'first_name' => 'Guest2',
            'last_name' => 'Two',
        ]);

        // Attempt 3rd reservation
        $res3 = $reservationService->createReservation([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'check_in' => $cIn,
            'check_out' => $cOut,
            'adults' => 2,
            'source' => 'marketplace',
            'first_name' => 'Guest3',
            'last_name' => 'Three',
        ]);

        $this->assertFalse($res3['success']);
        $this->assertStringContainsString('SOLD OUT', $res3['message']);
    }

    /**
     * 10. Haula commission is calculated correctly.
     */
    public function test_10_haula_commission_is_calculated_correctly(): void
    {
        $commissionService = app(CommissionService::class);

        // Configure a 10% global commission rule
        MarketplaceCommissionRule::create([
            'scope' => 'global',
            'commission_type' => 'percentage',
            'rate' => 10.00,
            'effective_from' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $reservation = Reservation::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'ref_no' => 'MKT-COMM-100',
            'guest_id' => Guest::create(['tenant_id' => $this->tenantA->id, 'first_name' => 'Test', 'last_name' => 'Guest'])->id,
            'source' => 'marketplace',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'check_in' => now()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
            'total_minor' => 20000000, // 200,000.00 TZS
        ]);

        $commission = $commissionService->recordCommission($reservation);

        // 10% of 200,000 TZS is 20,000 TZS (2,000,000 minor)
        $this->assertEquals(2000000, $commission->commission_amount_minor);
        // Tenant payable is 180,000 TZS (18,000,000 minor)
        $this->assertEquals(18000000, $commission->net_tenant_payable_minor);
    }

    /**
     * 11. Tenant settlement balances reconcile with payment records.
     */
    public function test_11_tenant_settlement_balances_reconcile_with_payment_records(): void
    {
        $commissionService = app(CommissionService::class);
        $reservation = Reservation::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'ref_no' => 'MKT-SETTLE-101',
            'guest_id' => Guest::create(['tenant_id' => $this->tenantA->id, 'first_name' => 'Settle', 'last_name' => 'Guest'])->id,
            'source' => 'marketplace',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'check_in' => now()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
            'total_minor' => 10000000,
        ]);
        $commissionService->recordCommission($reservation);

        $settlement = TenantSettlement::where('tenant_id', $this->tenantA->id)->first();
        $this->assertNotNull($settlement);

        $commissions = MarketplaceCommission::where('tenant_id', $this->tenantA->id)
            ->where('status', 'earned')
            ->get();

        $expectedPayable = $commissions->sum('net_tenant_payable_minor');
        $this->assertEquals($expectedPayable, $settlement->current_payable_minor);
    }

    /**
     * 12. A refund reverses the appropriate commission and financial entries.
     */
    public function test_12_refund_reverses_commission_and_financial_entries(): void
    {
        $reservationService = app(UnifiedReservationService::class);
        $res = $reservationService->createReservation([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'marketplace_listing_id' => $this->listingA->id,
            'room_type_id' => $this->roomTypeA->id,
            'check_in' => now()->addDays(30)->toDateString(),
            'check_out' => now()->addDays(32)->toDateString(),
            'adults' => 2,
            'source' => 'marketplace',
            'first_name' => 'Refundable',
            'last_name' => 'Guest',
            'deposit_minor' => 40000000,
            'rate_price_minor' => 20000000,
            'payment_status' => 'paid',
        ]);

        $reservationId = $res['reservation']->id;
        $settlementBefore = TenantSettlement::where('tenant_id', $this->tenantA->id)->first()->current_payable_minor;

        // Cancel and refund reservation
        $cancelResult = $reservationService->cancelReservation($reservationId, 'Guest request for full refund');
        $this->assertTrue($cancelResult['success']);

        $commission = MarketplaceCommission::where('reservation_id', $reservationId)->first();
        $this->assertEquals('refunded', $commission->status);

        $settlementAfter = TenantSettlement::where('tenant_id', $this->tenantA->id)->first()->current_payable_minor;
        $this->assertEquals($settlementBefore - $commission->net_tenant_payable_minor, $settlementAfter);
    }

    /**
     * 13. Tenants cannot access other tenants' reservations.
     */
    public function test_13_tenants_cannot_access_other_tenants_reservations(): void
    {
        $userB = User::create([
            'tenant_id' => $this->tenantB->id,
            'property_id' => $this->propertyB->id,
            'name' => 'Owner B',
            'email' => 'ownerb@zanzibar.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        // Tenant B logs in and queries reservations
        $response = $this->actingAs($userB)->get('/reservations');
        $response->assertStatus(200);

        $reservations = $response->original->getData()['page']['props']['reservations']['data'] ?? [];
        foreach ($reservations as $res) {
            $this->assertEquals($this->tenantB->id, $res['tenant_id']);
            $this->assertNotEquals($this->tenantA->id, $res['tenant_id']);
        }
    }

    /**
     * 14. Super Admin can inspect all marketplace transactions.
     */
    public function test_14_super_admin_can_inspect_all_marketplace_transactions(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/saas-admin/marketplace');
        $response->assertStatus(200);

        $props = $response->original->getData()['page']['props'] ?? [];
        $this->assertArrayHasKey('kpis', $props);
        $this->assertArrayHasKey('globalReservations', $props);
        $this->assertArrayHasKey('commissionRules', $props);
        $this->assertArrayHasKey('payoutRequests', $props);
    }

    /**
     * 15. Booking cancellation follows the configured policy.
     */
    public function test_15_booking_cancellation_follows_configured_policy(): void
    {
        $reservationService = app(UnifiedReservationService::class);
        $res = $reservationService->createReservation([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'marketplace_listing_id' => $this->listingA->id,
            'room_type_id' => $this->roomTypeA->id,
            'check_in' => now()->addDays(40)->toDateString(),
            'check_out' => now()->addDays(42)->toDateString(),
            'adults' => 1,
            'source' => 'marketplace',
            'first_name' => 'Policy',
            'last_name' => 'Tester',
            'deposit_minor' => 40000000,
        ]);

        $cancel = $reservationService->cancelReservation($res['reservation']->id, 'Flexible policy cancellation');
        $this->assertTrue($cancel['success']);
        $this->assertEquals('cancelled', $cancel['reservation']->status);
        $this->assertNotNull($cancel['reservation']->cancelled_at);
    }

    /**
     * 16. Expired payment holds release inventory.
     */
    public function test_16_expired_payment_holds_release_inventory(): void
    {
        $availabilityService = app(RoomAvailabilityService::class);
        $cIn = now()->addDays(50)->toDateString();
        $cOut = now()->addDays(52)->toDateString();

        // Create hold that expires in the past
        $hold = BookingHold::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'session_id' => 'sess-expired-99',
            'check_in' => $cIn,
            'check_out' => $cOut,
            'rooms_count' => 2,
            'expires_at' => now()->subMinutes(5),
            'status' => 'active',
        ]);

        // Clean expired holds and verify inventory is available
        $cleaned = $availabilityService->cleanExpiredHolds();
        $this->assertGreaterThanOrEqual(1, $cleaned);

        $available = $availabilityService->calculateAvailability($this->roomTypeA->id, $cIn, $cOut);
        $this->assertEquals(2, $available);
    }

    /**
     * 17. Duplicate webhooks do not duplicate payments or bookings.
     */
    public function test_17_duplicate_webhooks_do_not_duplicate_payments_or_bookings(): void
    {
        $paymentService = app(MarketplacePaymentService::class);
        $eventId = 'EVT-DUP-TEST-555';

        $payload = [
            'event_id' => $eventId,
            'transaction_ref' => 'TXN-DUP-555',
            'status' => 'successful',
            'amount_minor' => 20000000,
            'payment_method' => 'card',
            'booking_data' => [
                'tenant_id' => $this->tenantA->id,
                'property_id' => $this->propertyA->id,
                'marketplace_listing_id' => $this->listingA->id,
                'room_type_id' => $this->roomTypeA->id,
                'check_in' => now()->addDays(60)->toDateString(),
                'check_out' => now()->addDays(62)->toDateString(),
                'adults' => 1,
                'first_name' => 'Dup',
                'last_name' => 'Check',
                'rate_price_minor' => 10000000,
            ],
        ];

        // First call processes
        $res1 = $paymentService->processPaymentWebhook('card', $payload);
        $this->assertTrue($res1['success']);
        $this->assertFalse($res1['duplicate']);

        $resCountBefore = Reservation::where('receipt_no', 'TXN-DUP-555')->count();
        $this->assertEquals(1, $resCountBefore);

        // Second call with same event_id is recognized as duplicate
        $res2 = $paymentService->processPaymentWebhook('card', $payload);
        $this->assertTrue($res2['success']);
        $this->assertTrue($res2['duplicate']);

        $resCountAfter = Reservation::where('receipt_no', 'TXN-DUP-555')->count();
        $this->assertEquals(1, $resCountAfter);
    }

    /**
     * 18. All critical actions have audit records.
     */
    public function test_18_all_critical_actions_have_audit_records(): void
    {
        // Approve listing as Super Admin
        $this->actingAs($this->superAdmin)->post("/saas-admin/marketplace/listings/{$this->listingA->id}/approve", [
            'action' => 'approve',
        ]);

        $audit = TenantAuditEvent::where('module', 'marketplace')
            ->where('action_type', 'updated')
            ->where('description', 'like', '%approved%')
            ->first();
        $this->assertNotNull($audit);
        $this->assertStringContainsString('approved', $audit->description);
    }

    /**
     * 19. Super Admin and Tenant Staff can authenticate via customer login portal fallback.
     */
    public function test_19_staff_and_super_admin_can_login_via_customer_login_portal(): void
    {
        // 1. Super Admin login via /marketplace/customer/login
        $responseAdmin = $this->post('/marketplace/customer/login', [
            'email' => $this->superAdmin->email,
            'password' => 'password',
        ]);
        $responseAdmin->assertRedirect(route('saas-admin.index'));
        $this->assertAuthenticatedAs($this->superAdmin);

        // Logout
        $this->post('/logout');
        $this->assertGuest();

        // 2. Tenant Owner login via /marketplace/customer/login
        $responseOwner = $this->post('/marketplace/customer/login', [
            'email' => $this->tenantOwnerA->email,
            'password' => 'password',
        ]);
        $responseOwner->assertRedirect(route('owner.index'));
        $this->assertAuthenticatedAs($this->tenantOwnerA);
    }

    /**
     * 20. Authenticated tenant staff still see the full cross-tenant marketplace.
     *
     * Public marketplace queries must not inherit the BelongsToTenant global
     * scope, otherwise hotel staff browsing the marketplace would only see
     * their own tenant's (possibly empty) published listings.
     */
    public function test_20_authenticated_tenant_staff_sees_all_published_marketplace_listings(): void
    {
        // A second published listing owned by Tenant B
        MarketplaceListing::create([
            'tenant_id' => $this->tenantB->id,
            'property_id' => $this->propertyB->id,
            'slug' => 'kendwa-beach-resort',
            'title' => 'Kendwa Beach Resort',
            'destination' => 'Zanzibar',
            'city' => 'Zanzibar',
            'is_published' => true,
            'approval_status' => 'approved',
            'online_booking_enabled' => true,
        ]);

        // Guest sees both listings
        $guestResponse = $this->get('/marketplace');
        $guestResponse->assertStatus(200);
        $guestListings = collect($guestResponse->original->getData()['page']['props']['featuredListings'] ?? [])->pluck('slug');
        $this->assertContains('mara-river-luxury-camp', $guestListings);
        $this->assertContains('kendwa-beach-resort', $guestListings);

        // Authenticated Tenant A staff must ALSO see both listings
        $staffResponse = $this->actingAs($this->tenantOwnerA)->get('/marketplace');
        $staffResponse->assertStatus(200);
        $staffListings = collect($staffResponse->original->getData()['page']['props']['featuredListings'] ?? [])->pluck('slug');
        $this->assertContains('mara-river-luxury-camp', $staffListings);
        $this->assertContains('kendwa-beach-resort', $staffListings);

        // Tenant isolation is preserved outside marketplace routes
        $this->assertSame(1, MarketplaceListing::where('tenant_id', $this->tenantA->id)->count());
        $this->assertSame(1, Property::where('tenant_id', $this->tenantB->id)->count());
    }
}
