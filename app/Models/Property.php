<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'is_main',
        'code',
        'property_type',
        'timezone',
        'currency',
        'checkin_time',
        'checkout_time',
        'tax_config',
        'address',
        'street_neighbourhood',
        'city',
        'region',
        'country',
        'latitude',
        'longitude',
        'place_id',
        'phone',
        'email',
        'is_active',
        'monthly_target_revenue_minor',
    ];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'is_active' => 'boolean',
            'tax_config' => 'array',
            'monthly_target_revenue_minor' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * Check if property has verified exact GPS coordinates.
     */
    public function hasExactCoordinates(): bool
    {
        return ! is_null($this->latitude) && ! is_null($this->longitude);
    }

    /**
     * Generate dynamic Google Maps search link.
     * Falls back to verified property address if coordinates are unavailable.
     */
    public function getGoogleMapsSearchUrlAttribute(): string
    {
        if ($this->hasExactCoordinates()) {
            return "https://www.google.com/maps/search/?api=1&query={$this->latitude},{$this->longitude}";
        }

        $query = implode(', ', array_filter([
            $this->name,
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
            $this->name,
            $this->street_neighbourhood ?: $this->address,
            $this->city,
            $this->region,
            $this->country,
        ]));

        return 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($dest ?: 'Tanzania');
    }

    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function ratePlans(): HasMany
    {
        return $this->hasMany(RatePlan::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function folios(): HasMany
    {
        return $this->hasMany(Folio::class);
    }

    public function businessDate(): HasOne
    {
        return $this->hasOne(BusinessDate::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function ownerDirectives(): HasMany
    {
        return $this->hasMany(OwnerDirective::class);
    }

    public function ownerRequisitions(): HasMany
    {
        return $this->hasMany(OwnerRequisition::class);
    }

    public function ownerDrawings(): HasMany
    {
        return $this->hasMany(OwnerDrawing::class);
    }

    public function marketplaceListing(): HasOne
    {
        return $this->hasOne(MarketplaceListing::class);
    }

    public function marketplaceReviews(): HasMany
    {
        return $this->hasMany(MarketplaceReview::class);
    }
}
