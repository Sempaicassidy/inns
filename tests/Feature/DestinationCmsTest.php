<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DestinationCmsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected Tenant $tenant;

    protected Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Storage::fake('public');

        $this->tenant = Tenant::create([
            'name' => 'Serena Zanzibar Heritage',
            'slug' => 'serena-zanzibar-'.uniqid(),
            'plan' => 'enterprise',
            'is_active' => true,
        ]);

        $this->superAdmin = User::create([
            'name' => 'Haula Super Admin',
            'email' => 'admin_'.uniqid().'@haulaenterprises.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        $this->property = Property::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Ocean Breeze Resort',
            'city' => 'Zanzibar',
            'country' => 'Tanzania',
            'status' => 'active',
        ]);

        MarketplaceListing::create([
            'tenant_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'slug' => 'ocean-breeze-resort-zanzibar-'.uniqid(),
            'title' => 'Ocean Breeze Resort',
            'destination' => 'Zanzibar',
            'city' => 'Zanzibar',
            'star_rating' => 5.0,
            'is_published' => true,
            'approval_status' => 'approved',
            'online_booking_enabled' => true,
        ]);
    }

    public function test_super_admin_can_view_marketplace_control_center_with_destinations(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('saas-admin.marketplace.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('SaasAdmin/MarketplaceControlCenter')
            ->has('destinations')
        );
    }

    public function test_super_admin_can_upload_and_create_destination(): void
    {
        $fakeCover = UploadedFile::fake()->image('kilimanjaro_safari.jpg', 1200, 800);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('saas-admin.marketplace.destinations.store'), [
                'name' => 'Kilimanjaro Highlands',
                'slug' => 'kilimanjaro-highlands-'.uniqid(),
                'tagline' => 'Roof of Africa expeditions & alpine nature trails',
                'description' => 'Experience towering peak adventures and lush rainforest hospitality.',
                'category' => 'Mountain',
                'cover_image' => $fakeCover,
                'focal_point' => 'center',
                'is_featured' => 1,
                'is_active' => 1,
                'display_order' => 10,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('destinations', [
            'name' => 'Kilimanjaro Highlands',
            'category' => 'Mountain',
            'is_active' => 1,
        ]);

        $dest = Destination::where('name', 'Kilimanjaro Highlands')->latest()->first();
        $this->assertNotNull($dest->cover_image);
        Storage::disk('public')->assertExists($dest->cover_image);
    }

    public function test_super_admin_can_update_destination_and_replace_image(): void
    {
        $dest = Destination::create([
            'name' => 'Old Mafia Island',
            'slug' => 'mafia-island-'.uniqid(),
            'tagline' => 'Whale sharks & marine sanctuary',
            'category' => 'Beach',
            'is_active' => true,
            'display_order' => 9,
        ]);

        $newImage = UploadedFile::fake()->image('mafia_new.png', 800, 600);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('saas-admin.marketplace.destinations.update', $dest->id), [
                'name' => 'Mafia Island Marine Park',
                'slug' => $dest->slug,
                'tagline' => 'World-class diving & whale shark expeditions',
                'category' => 'Beach',
                'cover_image' => $newImage,
                'is_featured' => 1,
                'is_active' => 1,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('destinations', [
            'id' => $dest->id,
            'name' => 'Mafia Island Marine Park',
        ]);

        $dest->refresh();
        Storage::disk('public')->assertExists($dest->cover_image);
    }

    public function test_super_admin_can_toggle_destination_active_and_featured(): void
    {
        $dest = Destination::create([
            'name' => 'Lake Manyara',
            'slug' => 'lake-manyara-'.uniqid(),
            'is_active' => true,
            'is_featured' => false,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('saas-admin.marketplace.destinations.toggle', $dest->id), [
                'field' => 'is_featured',
            ]);

        $this->assertTrue($dest->fresh()->is_featured);

        $this->actingAs($this->superAdmin)
            ->post(route('saas-admin.marketplace.destinations.toggle', $dest->id), [
                'field' => 'is_active',
            ]);

        $this->assertFalse($dest->fresh()->is_active);
    }

    public function test_super_admin_can_delete_destination(): void
    {
        $dest = Destination::create([
            'name' => 'Temporary Destination',
            'slug' => 'temp-destination-'.uniqid(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('saas-admin.marketplace.destinations.destroy', $dest->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('destinations', ['id' => $dest->id]);
    }

    public function test_public_landing_page_displays_active_destinations_with_property_count(): void
    {
        $dest = Destination::firstOrCreate(
            ['slug' => 'zanzibar'],
            [
                'name' => 'Zanzibar',
                'tagline' => 'Tropical beaches & spice tours',
                'category' => 'Beach',
                'is_active' => true,
                'display_order' => 1,
            ]
        );

        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Marketplace/Home')
            ->has('destinations')
        );

        $this->assertGreaterThanOrEqual(1, $dest->properties_count);
    }
}
