<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketplaceListing extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'property_id',
        'slug',
        'title',
        'headline',
        'description',
        'destination',
        'address',
        'street_neighbourhood',
        'city',
        'region',
        'country',
        'latitude',
        'longitude',
        'place_id',
        'property_category',
        'star_rating',
        'review_count',
        'photos',
        'amenities',
        'checkin_policy',
        'checkout_policy',
        'cancellation_policy',
        'instant_booking',
        'online_booking_enabled',
        'breakfast_included',
        'custom_commission_rate',
        'is_published',
        'approval_status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $appends = [
        'google_maps_search_url',
        'google_maps_directions_url',
    ];

    protected $casts = [
        'photos' => 'array',
        'amenities' => 'array',
        'star_rating' => 'float',
        'review_count' => 'integer',
        'instant_booking' => 'boolean',
        'online_booking_enabled' => 'boolean',
        'breakfast_included' => 'boolean',
        'custom_commission_rate' => 'float',
        'is_published' => 'boolean',
        'approved_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    /**
     * Check if listing has verified GPS coordinates.
     */
    public function hasExactCoordinates(): bool
    {
        return ! is_null($this->latitude) && ! is_null($this->longitude);
    }

    /**
     * Generate dynamic Google Maps search link.
     */
    public function getGoogleMapsSearchUrlAttribute(): string
    {
        if ($this->hasExactCoordinates()) {
            return "https://www.google.com/maps/search/?api=1&query={$this->latitude},{$this->longitude}";
        }

        $query = implode(', ', array_filter([
            $this->title,
            $this->street_neighbourhood ?: $this->address,
            $this->city,
            $this->region,
            $this->country,
        ]));

        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($query ?: 'Tanzania');
    }

    /**
     * Generate dynamic Google Maps directions link.
     */
    public function getGoogleMapsDirectionsUrlAttribute(): string
    {
        if ($this->hasExactCoordinates()) {
            return "https://www.google.com/maps/dir/?api=1&destination={$this->latitude},{$this->longitude}";
        }

        $dest = implode(', ', array_filter([
            $this->title,
            $this->street_neighbourhood ?: $this->address,
            $this->city,
            $this->region,
            $this->country,
        ]));

        return 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($dest ?: 'Tanzania');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(MarketplaceReview::class, 'property_id', 'property_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'marketplace_listing_id');
    }

    public function scopeActiveMarketplace(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where('approval_status', 'approved')
            ->where('online_booking_enabled', true)
            ->whereHas('property', fn (Builder $propertyQuery) => $propertyQuery->where('is_active', true))
            ->whereHas('tenant', fn (Builder $tenantQuery) => $tenantQuery->where('is_active', true));
    }
}
