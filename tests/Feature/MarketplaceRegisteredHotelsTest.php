<?php

namespace Tests\Feature;

use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceRegisteredHotelsTest extends TestCase
{
    use RefreshDatabase;

    protected function createSuperAdmin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'roles' => ['super_admin'],
            'status' => 'active',
        ]);
    }

    public function test_super_admin_onboarded_hotel_is_automatically_published_on_marketplace_home(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->post('/saas-admin/tenants', [
            'name' => 'Kilimanjaro Crown Hotel Group',
            'subdomain' => 'kilicrown',
            'plan' => 'pro',
            'property_name' => 'Kilimanjaro Crown Hotel',
            'city' => 'Arusha',
            'admin_role' => 'owner',
            'admin_name' => 'Juma Mkwawa',
            'admin_email' => 'juma@kilicrown.co.tz',
            'admin_password' => 'secret123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $listing = MarketplaceListing::withoutGlobalScopes()
            ->where('title', 'Kilimanjaro Crown Hotel')
            ->first();

        $this->assertNotNull($listing);
        $this->assertTrue($listing->is_published);
        $this->assertSame('approved', $listing->approval_status);
        $this->assertTrue($listing->online_booking_enabled);

        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);

        $featured = collect($homeResponse->original->getData()['page']['props']['featuredListings'] ?? []);
        $this->assertTrue($featured->contains('slug', $listing->slug));
    }

    public function test_sync_registered_hotels_command_backfills_missing_listings_and_cleans_samples(): void
    {
        $realTenant = Tenant::create([
            'name' => 'Mikumi Safari Lodges',
            'slug' => 'mikumi-safari-lodges',
            'subdomain' => 'mikumi',
            'plan' => 'pro',
            'is_active' => true,
        ]);

        $realProperty = Property::create([
            'tenant_id' => $realTenant->id,
            'name' => 'Mikumi Savannah Lodge',
            'code' => 'MIKU',
            'is_main' => true,
            'property_type' => 'lodge',
            'city' => 'Morogoro',
            'country' => 'Tanzania',
            'currency' => 'TZS',
            'is_active' => true,
        ]);

        $sampleTenant = Tenant::create([
            'name' => 'Rock City Hospitality',
            'slug' => 'rock-city-hospitality',
            'subdomain' => null,
            'plan' => 'enterprise',
            'is_active' => true,
        ]);

        $sampleProperty = Property::create([
            'tenant_id' => $sampleTenant->id,
            'name' => 'Lake Victoria Sunbird Resort',
            'code' => 'LVSR',
            'is_main' => true,
            'property_type' => 'resort',
            'city' => 'Mwanza',
            'country' => 'Tanzania',
            'currency' => 'TZS',
            'is_active' => true,
        ]);

        MarketplaceListing::create([
            'tenant_id' => $sampleTenant->id,
            'property_id' => $sampleProperty->id,
            'slug' => 'lake-victoria-sunbird-resort',
            'title' => 'Lake Victoria Sunbird Resort',
            'destination' => 'Mwanza',
            'city' => 'Mwanza',
            'country' => 'Tanzania',
            'property_category' => 'resort',
            'is_published' => true,
            'approval_status' => 'approved',
            'online_booking_enabled' => true,
        ]);

        $this->artisan('marketplace:sync-registered-hotels', ['--cleanup-samples' => true])
            ->assertExitCode(0);

        $this->assertNotNull(
            MarketplaceListing::withoutGlobalScopes()->where('property_id', $realProperty->id)->first()
        );
        $this->assertNull(
            MarketplaceListing::withoutGlobalScopes()->where('slug', 'lake-victoria-sunbird-resort')->first()
        );
    }
}
