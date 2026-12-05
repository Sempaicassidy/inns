<?php

namespace Tests\Feature;

use App\Models\BookingHold;
use App\Models\BusinessDate;
use App\Models\Guest;
use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RoomAvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceRoomSelectionTest extends TestCase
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
    protected MarketplaceListing $unpublishedListing;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // Tenant A: Active Marketplace Hotel
        $this->tenantA = Tenant::create([
            'name' => 'Pearl Hospitality Group',
            'slug' => 'pearl-hospitality',
            'plan' => 'enterprise',
        ]);

        $this->propertyA = Property::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'The Pearl Beach Resort & Spa',
            'property_type' => 'resort',
            'currency' => 'TZS',
            'city' => 'Nungwi',
            'region' => 'Zanzibar',
            'country' => 'Tanzania',
            'latitude' => -5.7265000,
            'longitude' => 39.2988000,
            'place_id' => 'ChIJ_pearl_beach_nungwi',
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
            'code' => 'OCN-DLX',
            'name' => 'Oceanfront Deluxe Suite',
            'base_occupancy' => 2,
            'max_adults' => 2,
            'max_children' => 1,
            'base_price_minor' => 25000000, // 250,000.00 TZS
            'is_active' => true,
        ]);

        $this->roomA1 = Room::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'room_number' => '101',
            'status_occupancy' => 'vacant',
            'status_hk' => 'clean',
            'is_active' => true,
        ]);

        $this->roomA2 = Room::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'room_number' => '102',
            'status_occupancy' => 'vacant',
            'status_hk' => 'clean',
            'is_active' => true,
        ]);

        $this->ratePlanA = RatePlan::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'code' => 'BB',
            'name' => 'Bed and Breakfast',
            'meal_plan' => 'BB',
        ]);

        $this->listingA = MarketplaceListing::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'slug' => 'the-pearl-beach-resort-spa',
            'title' => 'The Pearl Beach Resort & Spa',
            'headline' => 'Luxury Beachfront Haven in Nungwi',
            'description' => 'Direct white sand beach access and turquoise ocean views.',
            'destination' => 'Zanzibar',
            'city' => 'Nungwi',
            'region' => 'Zanzibar',
            'country' => 'Tanzania',
            'latitude' => -5.7265000,
            'longitude' => 39.2988000,
            'star_rating' => 4.9,
            'review_count' => 128,
            'is_published' => true,
            'approval_status' => 'approved',
            'online_booking_enabled' => true,
            'instant_booking' => true,
            'cancellation_policy' => 'flexible',
        ]);

        // Tenant B: Unpublished hotel for isolation testing
        $this->tenantB = Tenant::create([
            'name' => 'Unpublished Lodge Group',
            'slug' => 'unpublished-lodge',
            'plan' => 'standard',
        ]);

        $this->propertyB = Property::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Secret Highlands Lodge',
            'property_type' => 'lodge',
            'currency' => 'TZS',
            'city' => 'Arusha',
            'country' => 'Tanzania',
        ]);

        $this->unpublishedListing = MarketplaceListing::create([
            'tenant_id' => $this->tenantB->id,
            'property_id' => $this->propertyB->id,
            'slug' => 'secret-highlands-lodge',
            'title' => 'Secret Highlands Lodge',
            'destination' => 'Arusha',
            'city' => 'Arusha',
            'country' => 'Tanzania',
            'is_published' => false,
            'approval_status' => 'pending',
            'online_booking_enabled' => true,
        ]);
    }

    /**
     * 1. Hotel marketplace listing returns published database hotels.
     */
    public function test_01_marketplace_index_lists_published_database_hotels(): void
    {
        $response = $this->get('/marketplace');
        $response->assertStatus(200);

        $listings = collect($response->original->getData()['page']['props']['featuredListings'] ?? []);
        $slugs = $listings->pluck('slug')->all();

        $this->assertContains('the-pearl-beach-resort-spa', $slugs);
        $this->assertNotContains('secret-highlands-lodge', $slugs);
    }

    /**
     * 2. Hotel slug resolution loads correct hotel.
     */
    public function test_02_hotel_slug_resolves_correctly(): void
    {
        $response = $this->get('/marketplace/hotels/the-pearl-beach-resort-spa');
        $response->assertStatus(200);

        $props = $response->original->getData()['page']['props'];
        $this->assertEquals('The Pearl Beach Resort & Spa', $props['hotel']['title']);
        $this->assertEquals('the-pearl-beach-resort-spa', $props['hotel']['slug']);
        $this->assertNotEmpty($props['roomCategories']);
    }

    /**
     * 3. Invalid hotel slug returns 404.
     */
    public function test_03_invalid_hotel_slug_returns_404(): void
    {
        $response = $this->get('/marketplace/hotels/non-existent-hotel-xyz-999');
        $response->assertStatus(404);
    }

    /**
     * 4. Room selection URL redirects to hotel page with #room-selection anchor.
     */
    public function test_04_room_selection_route_redirects_to_anchor(): void
    {
        $response = $this->get('/marketplace/hotels/the-pearl-beach-resort-spa/room-selection');
        $response->assertRedirect('/marketplace/hotels/the-pearl-beach-resort-spa#room-selection');

        $rootAliasResponse = $this->get('/hotels/the-pearl-beach-resort-spa/room-selection');
        $rootAliasResponse->assertRedirect('/marketplace/hotels/the-pearl-beach-resort-spa#room-selection');

        $roomsAliasResponse = $this->get('/marketplace/hotels/the-pearl-beach-resort-spa/rooms');
        $roomsAliasResponse->assertRedirect('/marketplace/hotels/the-pearl-beach-resort-spa#room-selection');
    }

    /**
     * 5. Room type retrieval includes accurate inventory counts.
     */
    public function test_05_room_types_retrieved_with_live_inventory(): void
    {
        $response = $this->get('/marketplace/hotels/the-pearl-beach-resort-spa');
        $response->assertStatus(200);

        $props = $response->original->getData()['page']['props'];
        $categories = $props['roomCategories'];

        $this->assertCount(1, $categories);
        $this->assertEquals('Oceanfront Deluxe Suite', $categories[0]['name']);
        $this->assertEquals(2, $categories[0]['available_count']);
        $this->assertTrue($categories[0]['is_available']);
    }

    /**
     * 6. Room availability reflects maintenance/out_of_service status.
     */
    public function test_06_availability_excludes_maintenance_rooms(): void
    {
        // Place one room in maintenance
        $this->roomA1->update(['status_hk' => 'out_of_order']);

        $service = app(RoomAvailabilityService::class);
        $available = $service->calculateAvailability(
            $this->roomTypeA->id,
            now()->toDateString(),
            now()->addDay()->toDateString()
        );

        $this->assertEquals(1, $available);
    }

    /**
     * 7. Fully booked hotel reports SOLD OUT.
     */
    public function test_07_fully_booked_hotel_displays_sold_out(): void
    {
        // Take both rooms into active bookings
        $cIn = now()->toDateString();
        $cOut = now()->addDays(2)->toDateString();

        $guest1 = Guest::create(['tenant_id' => $this->tenantA->id, 'first_name' => 'Alice', 'last_name' => 'Walker']);
        $res1 = Reservation::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'guest_id' => $guest1->id,
            'ref_no' => 'RES-TEST-SOLD-001',
            'source' => 'marketplace',
            'status' => 'confirmed',
            'check_in' => $cIn,
            'check_out' => $cOut,
            'guest_name' => 'Alice Walker',
            'guest_email' => 'alice@example.com',
            'guest_phone' => '+255712000001',
            'total_amount_minor' => 50000000,
        ]);

        ReservationRoom::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'reservation_id' => $res1->id,
            'room_type_id' => $this->roomTypeA->id,
            'room_id' => $this->roomA1->id,
            'rate_plan_id' => $this->ratePlanA->id,
            'check_in' => $cIn,
            'check_out' => $cOut,
            'status' => 'confirmed',
            'rate_price_minor' => 25000000,
        ]);

        $guest2 = Guest::create(['tenant_id' => $this->tenantA->id, 'first_name' => 'Bob', 'last_name' => 'Davis']);
        $res2 = Reservation::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'guest_id' => $guest2->id,
            'ref_no' => 'RES-TEST-SOLD-002',
            'source' => 'marketplace',
            'status' => 'confirmed',
            'check_in' => $cIn,
            'check_out' => $cOut,
            'guest_name' => 'Bob Davis',
            'guest_email' => 'bob@example.com',
            'guest_phone' => '+255712000002',
            'total_amount_minor' => 50000000,
        ]);

        ReservationRoom::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'reservation_id' => $res2->id,
            'room_type_id' => $this->roomTypeA->id,
            'room_id' => $this->roomA2->id,
            'rate_plan_id' => $this->ratePlanA->id,
            'check_in' => $cIn,
            'check_out' => $cOut,
            'status' => 'confirmed',
            'rate_price_minor' => 25000000,
        ]);

        $response = $this->get("/marketplace/hotels/the-pearl-beach-resort-spa?check_in={$cIn}&check_out={$cOut}");
        $response->assertStatus(200);

        $props = $response->original->getData()['page']['props'];
        $categories = $props['roomCategories'];

        $this->assertEquals(0, $categories[0]['available_count']);
        $this->assertFalse($categories[0]['is_available']);
        $this->assertStringContainsString('SOLD OUT', $categories[0]['status_label']);
    }

    /**
     * 8. Active booking holds reduce available room count.
     */
    public function test_08_active_booking_hold_reduces_availability(): void
    {
        $cIn = now()->toDateString();
        $cOut = now()->addDays(2)->toDateString();

        BookingHold::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'session_id' => 'session-test-hold-123',
            'check_in' => $cIn,
            'check_out' => $cOut,
            'rooms_count' => 1,
            'expires_at' => now()->addMinutes(15),
            'status' => 'active',
        ]);

        $service = app(RoomAvailabilityService::class);
        $available = $service->calculateAvailability($this->roomTypeA->id, $cIn, $cOut);

        $this->assertEquals(1, $available);
    }

    /**
     * 9. Expired booking holds do NOT reduce availability.
     */
    public function test_09_expired_booking_hold_is_ignored(): void
    {
        $cIn = now()->toDateString();
        $cOut = now()->addDays(2)->toDateString();

        BookingHold::create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'room_type_id' => $this->roomTypeA->id,
            'session_id' => 'session-expired-456',
            'check_in' => $cIn,
            'check_out' => $cOut,
            'rooms_count' => 2,
            'expires_at' => now()->subMinutes(5), // expired
            'status' => 'active',
        ]);

        $service = app(RoomAvailabilityService::class);
        $available = $service->calculateAvailability($this->roomTypeA->id, $cIn, $cOut);

        // Both physical rooms should still be available
        $this->assertEquals(2, $available);
    }

    /**
     * 10. Checkout handles missing listing gracefully without 404 crash.
     */
    public function test_10_checkout_handles_missing_params_gracefully(): void
    {
        $response = $this->get('/marketplace/checkout');
        $response->assertRedirect(route('marketplace.index'));
        $response->assertSessionHas('error');
    }

    /**
     * 11. Checkout loads successfully with valid listing and room type.
     */
    public function test_11_checkout_loads_successfully_with_valid_parameters(): void
    {
        $cIn = now()->addDay()->toDateString();
        $cOut = now()->addDays(3)->toDateString();

        $response = $this->get("/marketplace/checkout?listing_id={$this->listingA->id}&room_type_id={$this->roomTypeA->id}&check_in={$cIn}&check_out={$cOut}&rooms=1&adults=2");
        $response->assertStatus(200);

        $props = $response->original->getData()['page']['props'];
        $this->assertEquals($this->listingA->title, $props['hotel']['title']);
        $this->assertEquals($this->roomTypeA->name, $props['roomType']['name']);
        $this->assertEquals(2, $props['stay']['nights']);
    }

    /**
     * 12. Checkout also resolves when listing_id is supplied as slug.
     */
    public function test_12_checkout_resolves_when_listing_id_is_slug(): void
    {
        $cIn = now()->addDay()->toDateString();
        $cOut = now()->addDays(2)->toDateString();

        $response = $this->get("/marketplace/checkout?listing_id=the-pearl-beach-resort-spa&check_in={$cIn}&check_out={$cOut}");
        $response->assertStatus(200);

        $props = $response->original->getData()['page']['props'];
        $this->assertEquals('The Pearl Beach Resort & Spa', $props['hotel']['title']);
    }

    /**
     * 13. Unpublished listings are inaccessible to guests.
     */
    public function test_13_unpublished_listings_return_404(): void
    {
        $response = $this->get('/marketplace/hotels/secret-highlands-lodge');
        $response->assertStatus(404);
    }

    /**
     * 14. Google Maps coordinates and URLs are included in hotel props.
     */
    public function test_14_google_maps_coordinates_and_urls_are_included(): void
    {
        $response = $this->get('/marketplace/hotels/the-pearl-beach-resort-spa');
        $response->assertStatus(200);

        $hotel = $response->original->getData()['page']['props']['hotel'];
        $this->assertEquals(-5.7265, (float) $hotel['latitude']);
        $this->assertEquals(39.2988, (float) $hotel['longitude']);
        $this->assertStringContainsString('google.com/maps/search', $hotel['google_maps_search_url']);
        $this->assertStringContainsString('google.com/maps/dir', $hotel['google_maps_directions_url']);
    }

    /**
     * 15. Single singular alias /hotel/{slug} resolves identically to /hotels/{slug}.
     */
    public function test_15_hotel_singular_alias_resolves_identically(): void
    {
        $response = $this->get('/marketplace/hotel/the-pearl-beach-resort-spa');
        $response->assertStatus(200);

        $props = $response->original->getData()['page']['props'];
        $this->assertEquals('The Pearl Beach Resort & Spa', $props['hotel']['title']);
    }

    /**
     * 16. Full checkout payment hold and processing lifecycle completes successfully.
     */
    public function test_16_checkout_hold_and_payment_process_lifecycle(): void
    {
        $cIn = now()->addDay()->toDateString();
        $cOut = now()->addDays(3)->toDateString();

        // 1. Hold
        $holdResponse = $this->postJson('/marketplace/checkout/hold', [
            'listing_id' => $this->listingA->id,
            'room_type_id' => $this->roomTypeA->id,
            'check_in' => $cIn,
            'check_out' => $cOut,
            'rooms_count' => 1,
            'first_name' => 'Neema',
            'last_name' => 'Mollel',
            'email' => 'neema@example.com',
            'phone' => '+255754111222',
        ]);

        $holdResponse->assertStatus(200);
        $holdData = $holdResponse->json();
        $this->assertTrue($holdData['success']);
        $this->assertNotEmpty($holdData['hold_id']);
        $this->assertNotEmpty($holdData['transaction_ref']);

        // 2. Pay
        $payResponse = $this->postJson('/marketplace/checkout/pay', [
            'listing_id' => $this->listingA->id,
            'room_type_id' => $this->roomTypeA->id,
            'hold_id' => $holdData['hold_id'],
            'transaction_ref' => $holdData['transaction_ref'],
            'payment_method' => 'mpesa',
            'first_name' => 'Neema',
            'last_name' => 'Mollel',
            'email' => 'neema@example.com',
            'phone' => '+255754111222',
            'check_in' => $cIn,
            'check_out' => $cOut,
            'adults' => 2,
            'rooms_count' => 1,
        ]);

        $payResponse->assertStatus(200);
        $payData = $payResponse->json();
        $this->assertTrue($payData['success']);
        $this->assertEquals('awaiting_pin', $payData['status']);
        $this->assertNotEmpty($payData['transaction_ref']);

        // 3. Verify PIN confirmation (Customer enters M-Pesa PIN)
        $verifyResponse = $this->postJson('/marketplace/checkout/verify-pin', [
            'transaction_ref' => $payData['transaction_ref'],
            'pin' => '1234',
        ]);

        $verifyResponse->assertStatus(200);
        $verifyData = $verifyResponse->json();
        $this->assertTrue($verifyData['success']);
        $this->assertTrue($verifyData['confirmed']);
        $this->assertNotEmpty($verifyData['booking_ref']);
        $this->assertStringContainsString('confirmation', $verifyData['redirect_url']);

        // 4. Verify confirmation page loads
        $confirmResponse = $this->get('/marketplace/booking/confirmation/' . $verifyData['booking_ref']);
        $confirmResponse->assertStatus(200);
    }
}
