<?php

namespace App\Services;

use App\Models\MarketplaceListing;
use App\Models\Property;
use Illuminate\Support\Str;

class MarketplaceListingService
{
    /**
     * Return the property's marketplace listing, restoring a soft-deleted one or creating it when missing.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function ensureForProperty(Property $property, array $attributes = []): MarketplaceListing
    {
        $listing = MarketplaceListing::withTrashed()
            ->where('property_id', $property->id)
            ->first();

        if ($listing) {
            if ($listing->trashed()) {
                $listing->restore();
            }

            return $listing;
        }

        return MarketplaceListing::create(array_merge(
            $this->defaultsForProperty($property),
            $attributes
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultsForProperty(Property $property): array
    {
        $location = $property->city ?? 'Tanzania';

        return [
            'tenant_id' => $property->tenant_id,
            'property_id' => $property->id,
            'slug' => $this->uniqueSlugForProperty($property),
            'title' => $property->name,
            'headline' => "Book your stay at {$property->name}",
            'description' => "Comfortable accommodation at {$property->name} in {$location}.",
            'destination' => $property->region ?: $location,
            'address' => $property->address,
            'street_neighbourhood' => $property->street_neighbourhood,
            'city' => $property->city,
            'region' => $property->region,
            'country' => $property->country ?? 'Tanzania',
            'latitude' => $property->latitude,
            'longitude' => $property->longitude,
            'place_id' => $property->place_id,
            'property_category' => $property->property_type ?: 'hotel',
            'star_rating' => 4.5,
            'review_count' => 0,
            'photos' => [
                'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&auto=format&fit=crop&q=80',
            ],
            'amenities' => ['Free WiFi', 'Air Conditioning', 'Restaurant', 'Room Service', 'Parking', '24/7 Front Desk'],
            'checkin_policy' => 'Check-in from 14:00. Valid national ID or passport required.',
            'checkout_policy' => 'Check-out until 10:00 AM.',
            'cancellation_policy' => 'flexible',
            'instant_booking' => true,
            'online_booking_enabled' => true,
            'breakfast_included' => false,
            'is_published' => false,
            'approval_status' => 'pending',
        ];
    }

    private function uniqueSlugForProperty(Property $property): string
    {
        $baseSlug = Str::slug($property->name) ?: 'property-'.Str::lower(substr($property->id, 0, 8));
        $slug = $baseSlug;

        if ($this->slugExists($slug)) {
            $slug = $baseSlug.'-'.Str::lower(substr($property->id, 0, 8));
        }

        while ($this->slugExists($slug)) {
            $slug = $baseSlug.'-'.Str::lower(Str::random(8));
        }

        return $slug;
    }

    private function slugExists(string $slug): bool
    {
        return MarketplaceListing::withTrashed()->where('slug', $slug)->exists();
    }
}
