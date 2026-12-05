<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Destination extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'tagline',
        'description',
        'category',
        'cover_image',
        'gallery_images',
        'focal_point',
        'is_featured',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'gallery_images' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    protected $appends = [
        'cover_image_url',
        'properties_count',
    ];

    /**
     * Boot model to automatically generate slug if not provided.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($dest) {
            if (empty($dest->slug)) {
                $dest->slug = Str::slug($dest->name);
            }
        });
    }

    /**
     * Get accessible cover image URL.
     */
    public function getCoverImageUrlAttribute(): string
    {
        if (empty($this->cover_image)) {
            return 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800&auto=format&fit=crop&q=80';
        }

        if (str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://')) {
            return $this->cover_image;
        }

        return Storage::disk('public')->url($this->cover_image);
    }

    /**
     * Get live published properties count for this destination.
     */
    public function getPropertiesCountAttribute(): int
    {
        return MarketplaceListing::activeMarketplace()
            ->where(function ($q) {
                $q->where('destination', 'like', "%{$this->name}%")
                    ->orWhere('city', 'like', "%{$this->name}%");
            })
            ->count();
    }
}
