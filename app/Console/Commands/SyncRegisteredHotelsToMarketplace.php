<?php

namespace App\Console\Commands;

use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SyncRegisteredHotelsToMarketplace extends Command
{
    protected $signature = 'marketplace:sync-registered-hotels {--cleanup-samples : Remove untouched seeded sample listings}';

    protected $description = 'Create & publish Marketplace listings for active Super Admin registered properties and optionally clean up sample listings';

    /**
     * Slugs seeded by MarketplaceEcosystemSeeder.
     */
    protected const SAMPLE_SLUGS = [
        'the-pearl-beach-resort-spa',
        'ocean-breeze-resort-zanzibar',
        'zanzibar-pearl-hotel',
        'paradise-beach-hotel-kendwa',
        'arusha-highland-grand-lodge',
        'dar-coral-beach-hotel-suites',
        'kilimanjaro-view-mountain-retreat',
        'mara-river-great-migration-camp',
        'capital-royal-business-hotel',
        'uluguru-mountain-eco-lodge',
        'lake-victoria-sunbird-resort',
        'pemba-island-manta-bay-hideaway',
    ];

    public function handle(): int
    {
        $created = 0;

        $properties = Property::withoutGlobalScopes()
            ->with('tenant')
            ->where('is_active', true)
            ->get();

        foreach ($properties as $property) {
            $tenant = $property->tenant;
            if (! $tenant || ! $tenant->is_active || empty($tenant->subdomain)) {
                continue;
            }

            $exists = MarketplaceListing::withoutGlobalScopes()
                ->where('property_id', $property->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $baseSlug = Str::slug($property->name) ?: 'hotel';
            $slug = $baseSlug;
            $suffix = 1;
            while (MarketplaceListing::withoutGlobalScopes()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            $city = $property->city ?: 'Tanzania';

            MarketplaceListing::create([
                'tenant_id' => $tenant->id,
                'property_id' => $property->id,
                'slug' => $slug,
                'title' => $property->name,
                'headline' => 'Hospitality & accommodation in '.$city,
                'description' => 'Welcome to '.$property->name.' in '.$city.', Tanzania.',
                'destination' => $city,
                'city' => $city,
                'country' => $property->country ?? 'Tanzania',
                'property_category' => $property->property_type ?: 'hotel',
                'star_rating' => 4.5,
                'review_count' => 0,
                'photos' => [
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Free WiFi', 'Restaurant', 'Parking'],
                'checkin_policy' => 'Check-in from 14:00. Valid national ID or passport required.',
                'checkout_policy' => 'Check-out until 10:00 AM.',
                'cancellation_policy' => 'flexible',
                'is_published' => true,
                'approval_status' => 'approved',
                'online_booking_enabled' => true,
                'instant_booking' => true,
                'breakfast_included' => true,
                'approved_at' => now(),
            ]);

            $created++;
        }

        $removed = 0;
        if ($this->option('cleanup-samples')) {
            $sampleListings = MarketplaceListing::withoutGlobalScopes()
                ->with('property.tenant')
                ->whereIn('slug', self::SAMPLE_SLUGS)
                ->get();

            foreach ($sampleListings as $listing) {
                $tenant = $listing->property?->tenant;
                $hasSubdomain = $tenant && ! empty($tenant->subdomain);
                $hasUsers = $tenant
                    ? User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()
                    : false;
                $hasReservations = Reservation::withoutGlobalScopes()
                    ->where('property_id', $listing->property_id)
                    ->exists();

                if ($hasSubdomain || $hasUsers || $hasReservations) {
                    continue;
                }

                $listing->forceDelete();
                $removed++;
            }
        }

        $this->info("Synced {$created} registered hotel listing(s); removed {$removed} untouched sample listing(s).");

        return self::SUCCESS;
    }
}
