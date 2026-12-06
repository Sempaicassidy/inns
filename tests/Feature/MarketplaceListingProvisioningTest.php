<?php

namespace Tests\Feature;

use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketplaceListingProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_registration_publishes_marketplace_listing(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'tenant_id' => null,
            'property_id' => null,
        ]);

        $response = $this->actingAs($superAdmin)->post(route('saas-admin.tenants.store'), [
            'name' => 'Serengeti Riverside Hospitality',
            'subdomain' => 'serengeti-riverside',
            'plan' => 'pro',
            'property_name' => 'Serengeti Riverside Lodge',
            'city' => 'Serengeti',
            'admin_role' => 'owner',
            'admin_name' => 'Asha Mushi',
            'admin_email' => 'asha@example.com',
            'admin_password' => 'password123',
        ]);

        $response->assertRedirect();

        $property = Property::where('name', 'Serengeti Riverside Lodge')->firstOrFail();
        $listing = MarketplaceListing::where('property_id', $property->id)->firstOrFail();

        $this->assertTrue($listing->is_published);
        $this->assertSame('approved', $listing->approval_status);
        $this->assertSame($superAdmin->id, $listing->approved_by);
        $this->assertTrue($listing->online_booking_enabled);
        $this->assertSame($property->tenant_id, $listing->tenant_id);
    }

    public function test_sync_command_publishes_listings_for_active_properties_only(): void
    {
        $activeTenant = $this->createTenant('Active Safari Group', true);
        $activeProperty = $this->createProperty($activeTenant, 'Active Safari Lodge');

        $inactiveTenant = $this->createTenant('Suspended Safari Group', false);
        $inactiveTenantProperty = $this->createProperty($inactiveTenant, 'Suspended Safari Lodge');

        $inactiveProperty = $this->createProperty($activeTenant, 'Closed Safari Lodge', false);

        $pendingProperty = $this->createProperty($activeTenant, 'Pending Approval Lodge');
        MarketplaceListing::create($this->listingAttributes($pendingProperty, [
            'is_published' => false,
            'approval_status' => 'pending',
            'online_booking_enabled' => false,
        ]));

        $this->artisan('marketplace:sync-listings', ['--publish' => true])->assertExitCode(0);

        $this->assertDatabaseHas('marketplace_listings', [
            'property_id' => $activeProperty->id,
            'approval_status' => 'approved',
            'is_published' => true,
        ]);

        $this->assertDatabaseMissing('marketplace_listings', [
            'property_id' => $inactiveTenantProperty->id,
        ]);

        $this->assertDatabaseMissing('marketplace_listings', [
            'property_id' => $inactiveProperty->id,
        ]);

        $this->assertDatabaseHas('marketplace_listings', [
            'property_id' => $pendingProperty->id,
            'approval_status' => 'pending',
            'is_published' => false,
        ]);
    }

    public function test_marketplace_index_returns_all_active_listings(): void
    {
        $tenant = $this->createTenant('Marketplace Collection', true);

        foreach (range(1, 5) as $index) {
            $property = $this->createProperty($tenant, "Collection Lodge {$index}");
            MarketplaceListing::create($this->listingAttributes($property));
        }

        $pendingProperty = $this->createProperty($tenant, 'Unpublished Lodge');
        MarketplaceListing::create($this->listingAttributes($pendingProperty, [
            'is_published' => false,
            'approval_status' => 'pending',
        ]));

        $response = $this->get(route('home'));

        $response->assertInertia(fn ($page) => $page
            ->component('Marketplace/Home')
            ->has('featuredListings', 5)
            ->where('stats.total_hotels', 5));
    }

    private function createTenant(string $name, bool $isActive): Tenant
    {
        $suffix = Str::lower(Str::random(8));

        return Tenant::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.$suffix,
            'subdomain' => Str::slug($name).'-'.$suffix,
            'plan' => 'pro',
            'max_branches' => 3,
            'subscription_price' => 350000,
            'subscription_status' => 'active',
            'license_expiry' => now()->addMonth(),
            'is_active' => $isActive,
        ]);
    }

    private function createProperty(Tenant $tenant, string $name, bool $isActive = true): Property
    {
        return Property::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'code' => 'TST',
            'property_type' => 'hotel',
            'city' => 'Arusha',
            'country' => 'Tanzania',
            'is_active' => $isActive,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function listingAttributes(Property $property, array $attributes = []): array
    {
        return array_merge([
            'tenant_id' => $property->tenant_id,
            'property_id' => $property->id,
            'slug' => Str::slug($property->name).'-'.Str::lower(Str::random(6)),
            'title' => $property->name,
            'destination' => 'Arusha',
            'city' => 'Arusha',
            'country' => 'Tanzania',
            'property_category' => 'hotel',
            'is_published' => true,
            'approval_status' => 'approved',
            'online_booking_enabled' => true,
        ], $attributes);
    }
}
