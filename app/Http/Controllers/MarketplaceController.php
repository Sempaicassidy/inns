<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceReview;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\MarketplacePaymentService;
use App\Services\RoomAvailabilityService;
use App\Services\UnifiedReservationService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MarketplaceController extends Controller
{
    public function __construct(
        protected RoomAvailabilityService $availabilityService,
        protected UnifiedReservationService $reservationService,
        protected MarketplacePaymentService $paymentService
    ) {}

    /**
     * Marketplace Homepage.
     */
    public function index(Request $request): Response
    {
        $lang = $request->input('lang', session('mkt_lang', 'en'));
        session(['mkt_lang' => $lang]);
        $currency = $request->input('currency', session('mkt_currency', 'TZS'));
        session(['mkt_currency' => $currency]);

        $checkInToday = now()->toDateString();
        $checkOutUpcoming = now()->addDays(2)->toDateString();

        $featuredListings = MarketplaceListing::activeMarketplace()
            ->whereHas('property', fn ($q) => $q->where('is_active', true))
            ->with(['property.roomTypes' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('star_rating')
            ->orderBy('title')
            ->get()
            ->map(function ($listing) use ($checkInToday, $checkOutUpcoming) {
                $minPrice = $listing->property->roomTypes->min('base_price_minor') ?? 10000000;

                // Live inventory check across active room types
                $totalAvailable = 0;
                foreach ($listing->property->roomTypes as $roomType) {
                    $availableQty = $this->availabilityService->calculateAvailability(
                        $roomType->id,
                        $checkInToday,
                        $checkOutUpcoming
                    );
                    $totalAvailable += $availableQty;
                }

                if ($totalAvailable <= 0) {
                    $statusBadge = 'Fully booked';
                    $isAvailable = false;
                } elseif ($totalAvailable <= 2) {
                    $statusBadge = 'Limited Availability';
                    $isAvailable = true;
                } else {
                    $statusBadge = 'Available';
                    $isAvailable = true;
                }

                return [
                    'id' => $listing->id,
                    'slug' => $listing->slug,
                    'title' => $listing->title,
                    'headline' => $listing->headline,
                    'destination' => $listing->destination,
                    'city' => $listing->city,
                    'address' => $listing->address ?? $listing->property->address,
                    'region' => $listing->region ?? $listing->property->region,
                    'street_neighbourhood' => $listing->street_neighbourhood ?? $listing->property->street_neighbourhood,
                    'latitude' => $listing->latitude ?? $listing->property->latitude,
                    'longitude' => $listing->longitude ?? $listing->property->longitude,
                    'place_id' => $listing->place_id ?? $listing->property->place_id,
                    'google_maps_search_url' => $listing->google_maps_search_url,
                    'google_maps_directions_url' => $listing->google_maps_directions_url,
                    'property_category' => $listing->property_category,
                    'star_rating' => $listing->star_rating,
                    'review_count' => $listing->review_count,
                    'photos' => $listing->photos ?? ['https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80'],
                    'amenities' => array_slice($listing->amenities ?? ['Wifi', 'Pool', 'Restaurant'], 0, 4),
                    'min_price_minor' => $minPrice,
                    'currency' => $listing->property->currency ?? 'TZS',
                    'available_count' => $totalAvailable,
                    'status_badge' => $statusBadge,
                    'is_available' => $isAvailable,
                    'instant_booking' => $listing->instant_booking,
                    'breakfast_included' => $listing->breakfast_included,
                ];
            });

        // Load active destinations from database with fallback
        $destinationsFromDb = Destination::where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->map(function ($d) {
                return [
                    'id' => $d->id,
                    'name' => $d->name,
                    'slug' => $d->slug,
                    'tagline' => $d->tagline,
                    'description' => $d->description,
                    'category' => $d->category,
                    'image' => $d->cover_image_url,
                    'gallery' => $d->gallery_images ?? [],
                    'focal_point' => $d->focal_point,
                    'count' => $d->properties_count,
                    'is_featured' => $d->is_featured,
                ];
            });

        if ($destinationsFromDb->isNotEmpty()) {
            $destinationsList = $destinationsFromDb->toArray();
        } else {
            // Fallback destinations
            $destinationsList = [
                ['name' => 'Zanzibar', 'slug' => 'zanzibar', 'image' => 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800&auto=format&fit=crop&q=80', 'tagline' => 'Tropical beaches, spice tours & coral reefs', 'count' => 80],
                ['name' => 'Dar es Salaam', 'slug' => 'dar-es-salaam', 'image' => 'https://images.unsplash.com/photo-1577717903315-1691ae25ab3f?w=800&auto=format&fit=crop&q=80', 'tagline' => 'Vibrant coastal commercial capital & beachfront hotels', 'count' => 120],
                ['name' => 'Arusha', 'slug' => 'arusha', 'image' => 'https://images.unsplash.com/photo-1516426122078-c23e76319801?w=800&auto=format&fit=crop&q=80', 'tagline' => 'Gateway to northern safari circuit & Mount Meru', 'count' => 90],
                ['name' => 'Moshi', 'slug' => 'moshi', 'image' => 'https://images.unsplash.com/photo-1609198092458-38a293c7ac4b?w=800&auto=format&fit=crop&q=80', 'tagline' => 'Basecamp for Mount Kilimanjaro expeditions', 'count' => 70],
                ['name' => 'Dodoma', 'slug' => 'dodoma', 'image' => 'https://images.unsplash.com/photo-1580674285054-bed31e145f59?w=800&auto=format&fit=crop&q=80', 'tagline' => 'Government executive hotels & parliamentary suites', 'count' => 40],
                ['name' => 'Serengeti', 'slug' => 'serengeti', 'image' => 'https://images.unsplash.com/photo-1534567153574-2b12153a87f0?w=800&auto=format&fit=crop&q=80', 'tagline' => 'Endless plains & legendary Great Migration', 'count' => 60],
                ['name' => 'Morogoro', 'slug' => 'morogoro', 'image' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80', 'tagline' => 'Scenic Uluguru mountain lodges & waterfall trails', 'count' => 30],
                ['name' => 'Pemba', 'slug' => 'pemba', 'image' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80', 'tagline' => 'Pristine underwater diving & clove island hideaways', 'count' => 25],
            ];
        }

        // Experience Discovery Categories
        $experienceCategories = [
            ['title' => 'Beach Escapes', 'category' => 'resort', 'image' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80'],
            ['title' => 'Safari Lodges', 'category' => 'camp', 'image' => 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=800&auto=format&fit=crop&q=80'],
            ['title' => 'City Stays', 'category' => 'hotel', 'image' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=800&auto=format&fit=crop&q=80'],
            ['title' => 'Mountain Retreats', 'category' => 'lodge', 'image' => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&auto=format&fit=crop&q=80'],
            ['title' => 'Luxury Resorts', 'category' => 'resort', 'image' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80'],
            ['title' => 'Boutique Hotels', 'category' => 'hotel', 'image' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80'],
            ['title' => 'Budget Stays', 'category' => 'hotel', 'image' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&auto=format&fit=crop&q=80'],
            ['title' => 'Family Accommodation', 'category' => 'resort', 'image' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80'],
        ];

        foreach ($experienceCategories as &$cat) {
            $cat['count'] = MarketplaceListing::activeMarketplace()
                ->where('property_category', $cat['category'])
                ->count();
        }
        unset($cat);

        // Autocomplete list of destinations and titles
        $autocompleteSuggestions = MarketplaceListing::activeMarketplace()
            ->select('destination', 'city', 'title')
            ->get()
            ->flatMap(fn ($l) => [$l->destination, $l->city, $l->title])
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $recentReviews = MarketplaceReview::where('is_published', true)
            ->with('property')
            ->latest()
            ->take(6)
            ->get();

        $cmsSettings = cache('cms_landing_settings', []);
        $heroVideoUrl = is_array($cmsSettings) ? ($cmsSettings['marketplace_hero_video_url'] ?? null) : null;

        return Inertia::render('Marketplace/Home', [
            'featuredListings' => $featuredListings,
            'heroVideoUrl' => $heroVideoUrl,
            'destinations' => $destinationsList,
            'categories' => $experienceCategories,
            'autocomplete' => $autocompleteSuggestions,
            'recentReviews' => $recentReviews,
            'locale' => $lang,
            'currency' => $currency,
            'stats' => [
                'total_hotels' => MarketplaceListing::activeMarketplace()->count(),
                'active_rooms' => Room::where('is_active', true)->count(),
                'destinations_count' => count($destinationsList),
            ],
            'customer' => session('marketplace_customer'),
        ]);
    }

    /**
     * Search Hotels with comprehensive filters and live date availability.
     */
    public function search(Request $request): Response
    {
        $destination = trim($request->input('destination', ''));
        $checkIn = $request->input('check_in', now()->addDay()->toDateString());
        $checkOut = $request->input('check_out', now()->addDays(3)->toDateString());
        $adults = max(1, (int) $request->input('adults', 2));
        $children = max(0, (int) $request->input('children', 0));
        $roomsCount = max(1, (int) $request->input('rooms', 1));
        $minPrice = $request->input('min_price') ? (int) $request->input('min_price') : null;
        $maxPrice = $request->input('max_price') ? (int) $request->input('max_price') : null;
        $category = $request->input('category');
        $amenities = $request->input('amenities', []);
        $minRating = $request->input('min_rating') ? (float) $request->input('min_rating') : null;
        $breakfast = $request->boolean('breakfast');
        $instant = $request->boolean('instant');
        $lang = $request->input('lang', session('mkt_lang', 'en'));

        $query = MarketplaceListing::activeMarketplace()
            ->with(['property.roomTypes' => fn ($q) => $q->where('is_active', true)]);

        if ($destination !== '') {
            $query->where(function ($q) use ($destination) {
                $q->where('destination', 'like', "%{$destination}%")
                    ->orWhere('city', 'like', "%{$destination}%")
                    ->orWhere('title', 'like', "%{$destination}%")
                    ->orWhere('address', 'like', "%{$destination}%");
            });
        }

        if ($category) {
            $query->where('property_category', $category);
        }

        if ($minRating) {
            $query->where('star_rating', '>=', $minRating);
        }

        if ($breakfast) {
            $query->where('breakfast_included', true);
        }

        if ($instant) {
            $query->where('instant_booking', true);
        }

        $allMatching = $query->get();

        // Calculate Availability & Pricing for each hotel
        $results = [];
        foreach ($allMatching as $listing) {
            $matchingRooms = [];
            $hotelMinPrice = null;

            foreach ($listing->property->roomTypes as $roomType) {
                if (($roomType->max_adults ?? 2) < (int) ceil($adults / $roomsCount)) {
                    // Check occupancy fit
                }

                $availableQty = $this->availabilityService->calculateAvailability(
                    $roomType->id,
                    $checkIn,
                    $checkOut
                );

                $priceMinor = (int) $roomType->base_price_minor;
                if ($hotelMinPrice === null || $priceMinor < $hotelMinPrice) {
                    $hotelMinPrice = $priceMinor;
                }

                $matchingRooms[] = [
                    'id' => $roomType->id,
                    'name' => $roomType->name,
                    'base_price_minor' => $priceMinor,
                    'available_count' => $availableQty,
                    'is_available' => $availableQty >= $roomsCount,
                    'max_adults' => $roomType->max_adults,
                    'max_children' => $roomType->max_children,
                    'amenities' => $roomType->amenities ?? [],
                ];
            }

            // Price filter check
            if ($minPrice !== null && $hotelMinPrice !== null && ($hotelMinPrice / 100) < $minPrice) {
                continue;
            }
            if ($maxPrice !== null && $hotelMinPrice !== null && ($hotelMinPrice / 100) > $maxPrice) {
                continue;
            }

            // Amenity filter check
            if (! empty($amenities) && is_array($amenities)) {
                $listingAmenities = (array) ($listing->amenities ?? []);
                $hasAllAmenities = count(array_intersect($amenities, $listingAmenities)) === count($amenities);
                if (! $hasAllAmenities) {
                    continue;
                }
            }

            $hasAnyAvailableRoom = collect($matchingRooms)->where('is_available', true)->isNotEmpty();
            $totalAvailableInHotel = collect($matchingRooms)->sum('available_count');

            if (! $hasAnyAvailableRoom || $totalAvailableInHotel <= 0) {
                $statusBadge = 'Fully booked';
            } elseif ($totalAvailableInHotel <= 2) {
                $statusBadge = 'Limited Availability';
            } else {
                $statusBadge = 'Available';
            }

            $results[] = [
                'id' => $listing->id,
                'slug' => $listing->slug,
                'title' => $listing->title,
                'headline' => $listing->headline,
                'destination' => $listing->destination,
                'city' => $listing->city,
                'address' => $listing->address ?? $listing->property->address,
                'region' => $listing->region ?? $listing->property->region,
                'street_neighbourhood' => $listing->street_neighbourhood ?? $listing->property->street_neighbourhood,
                'latitude' => $listing->latitude ?? $listing->property->latitude,
                'longitude' => $listing->longitude ?? $listing->property->longitude,
                'place_id' => $listing->place_id ?? $listing->property->place_id,
                'google_maps_search_url' => $listing->google_maps_search_url,
                'google_maps_directions_url' => $listing->google_maps_directions_url,
                'property_category' => $listing->property_category,
                'star_rating' => $listing->star_rating,
                'review_count' => $listing->review_count,
                'photos' => $listing->photos ?? ['https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80'],
                'amenities' => $listing->amenities ?? [],
                'cancellation_policy' => $listing->cancellation_policy,
                'instant_booking' => $listing->instant_booking,
                'breakfast_included' => $listing->breakfast_included,
                'min_price_minor' => $hotelMinPrice ?? 10000000,
                'currency' => $listing->property->currency ?? 'TZS',
                'is_available' => $hasAnyAvailableRoom,
                'status_badge' => $statusBadge,
                'raw_status' => $hasAnyAvailableRoom ? 'Available' : 'FULLY BOOKED / SOLD OUT',
                'available_count' => $totalAvailableInHotel,
                'room_types' => $matchingRooms,
            ];
        }

        $sortBy = $request->input('sort_by', 'best_match');
        if ($sortBy === 'price_low') {
            usort($results, fn ($a, $b) => $a['min_price_minor'] <=> $b['min_price_minor']);
        } elseif ($sortBy === 'price_high') {
            usort($results, fn ($a, $b) => $b['min_price_minor'] <=> $a['min_price_minor']);
        } elseif ($sortBy === 'rating') {
            usort($results, fn ($a, $b) => $b['star_rating'] <=> $a['star_rating']);
        }

        $currency = $request->input('currency', session('mkt_currency', 'TZS'));
        session(['mkt_currency' => $currency]);

        return Inertia::render('Marketplace/Search', [
            'results' => $results,
            'filters' => [
                'destination' => $destination,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'adults' => $adults,
                'children' => $children,
                'rooms' => $roomsCount,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'category' => $category,
                'amenities' => (array) $amenities,
                'min_rating' => $minRating,
                'breakfast' => $breakfast,
                'instant' => $instant,
                'sort_by' => $sortBy,
            ],
            'locale' => $lang,
            'currency' => $currency,
            'totalResults' => count($results),
            'customer' => session('marketplace_customer'),
        ]);
    }

    /**
     * Hotel Details Page.
     */
    public function show(Request $request, string $slugOrId): Response|RedirectResponse
    {
        $checkIn = $request->input('check_in', now()->addDay()->toDateString());
        $checkOut = $request->input('check_out', now()->addDays(3)->toDateString());
        $adults = max(1, (int) $request->input('adults', 2));
        $roomsCount = max(1, (int) $request->input('rooms', 1));
        $lang = $request->input('lang', session('mkt_lang', 'en'));

        $listing = MarketplaceListing::activeMarketplace()
            ->where(function ($q) use ($slugOrId) {
                $q->where('slug', $slugOrId)
                    ->orWhere('id', $slugOrId)
                    ->orWhereRaw('LOWER(slug) = ?', [strtolower($slugOrId)]);
            })
            ->with(['property.roomTypes' => fn ($q) => $q->where('is_active', true), 'reviews'])
            ->first();

        if (! $listing) {
            $cleaned = str_replace(['-', '_'], ' ', $slugOrId);
            $listing = MarketplaceListing::activeMarketplace()
                ->where(function ($q) use ($cleaned) {
                    $q->where('title', 'like', "%{$cleaned}%")
                        ->orWhereHas('property', fn ($p) => $p->where('name', 'like', "%{$cleaned}%"));
                })
                ->with(['property.roomTypes' => fn ($q) => $q->where('is_active', true), 'reviews'])
                ->first();
        }

        if (! $listing) {
            $listing = MarketplaceListing::where('is_published', true)
                ->where('approval_status', 'approved')
                ->where(function ($q) use ($slugOrId) {
                    $q->where('slug', 'like', "%{$slugOrId}%")
                        ->orWhere('title', 'like', "%{$slugOrId}%");
                })
                ->with(['property.roomTypes' => fn ($q) => $q->where('is_active', true), 'reviews'])
                ->first();
        }

        if (! $listing) {
            abort(404, "Accommodation '{$slugOrId}' is currently unavailable or unlisted.");
        }

        $cIn = Carbon::parse($checkIn);
        $cOut = Carbon::parse($checkOut);
        $nights = max(1, $cIn->diffInDays($cOut));

        $roomTypes = $listing->property ? $listing->property->roomTypes : collect();
        $roomCategories = $roomTypes->map(function ($roomType) use ($checkIn, $checkOut, $roomsCount, $nights) {
            $inventory = $this->availabilityService->getInventoryCounts($roomType->id, $checkIn);
            $availableStay = $this->availabilityService->calculateAvailability($roomType->id, $checkIn, $checkOut);

            $priceMinor = (int) $roomType->base_price_minor;
            $stayTotalMinor = $priceMinor * $nights * $roomsCount;

            return [
                'id' => $roomType->id,
                'code' => $roomType->code,
                'name' => $roomType->name,
                'description' => $roomType->description,
                'base_occupancy' => $roomType->base_occupancy,
                'max_adults' => $roomType->max_adults,
                'max_children' => $roomType->max_children,
                'amenities' => $roomType->amenities ?? ['Wifi', 'TV', 'En-suite Bathroom', 'Air Conditioning'],
                'photos' => ['https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&auto=format&fit=crop&q=80'],
                'price_minor' => $priceMinor,
                'stay_total_minor' => $stayTotalMinor,
                'available_count' => $availableStay,
                'is_available' => $availableStay >= $roomsCount,
                'status_label' => $availableStay <= 0 ? 'FULLY BOOKED / SOLD OUT' : "{$availableStay} room(s) left",
                'inventory_summary' => $inventory,
            ];
        });

        return Inertia::render('Marketplace/HotelDetails', [
            'hotel' => [
                'id' => $listing->id,
                'property_id' => $listing->property_id,
                'slug' => $listing->slug,
                'title' => $listing->title,
                'headline' => $listing->headline,
                'description' => $listing->description,
                'destination' => $listing->destination,
                'address' => $listing->address ?? $listing->property->address,
                'city' => $listing->city,
                'region' => $listing->region ?? $listing->property->region,
                'street_neighbourhood' => $listing->street_neighbourhood ?? $listing->property->street_neighbourhood,
                'country' => $listing->country,
                'latitude' => $listing->latitude ?? $listing->property->latitude,
                'longitude' => $listing->longitude ?? $listing->property->longitude,
                'place_id' => $listing->place_id ?? $listing->property->place_id,
                'google_maps_search_url' => $listing->google_maps_search_url,
                'google_maps_directions_url' => $listing->google_maps_directions_url,
                'star_rating' => $listing->star_rating,
                'review_count' => $listing->review_count,
                'photos' => $listing->photos ?? ['https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80'],
                'amenities' => $listing->amenities ?? [],
                'checkin_policy' => $listing->checkin_policy ?? 'Check-in from 14:00. Government ID required.',
                'checkout_policy' => $listing->checkout_policy ?? 'Check-out until 10:00 AM.',
                'cancellation_policy' => $listing->cancellation_policy,
                'instant_booking' => $listing->instant_booking,
                'currency' => $listing->property->currency ?? 'TZS',
                'reviews' => $listing->reviews,
            ],
            'roomCategories' => $roomCategories,
            'stayParams' => [
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'adults' => $adults,
                'rooms' => $roomsCount,
                'nights' => $nights,
            ],
            'locale' => $lang,
            'customer' => session('marketplace_customer'),
        ]);
    }

    /**
     * Room Details Page with Live Month Calendar.
     */
    public function roomDetails(Request $request, string $listingId, string $roomTypeId): Response
    {
        // Resolve by slug, UUID or title — mirrors show() so room links never 404 on slugs
        $listing = MarketplaceListing::activeMarketplace()
            ->where(function ($q) use ($listingId) {
                $q->where('slug', $listingId)
                    ->orWhere('id', $listingId)
                    ->orWhereRaw('LOWER(slug) = ?', [strtolower($listingId)]);
            })
            ->with('property')
            ->firstOrFail();

        $roomType = RoomType::where('property_id', $listing->property_id)->findOrFail($roomTypeId);

        $startDate = $request->input('month_start', now()->startOfMonth()->toDateString());
        $cStart = Carbon::parse($startDate);
        $cEnd = $cStart->copy()->endOfMonth();

        $calendarDays = [];
        $period = CarbonPeriod::create($cStart, '1 day', $cEnd);
        foreach ($period as $day) {
            $dStr = $day->toDateString();
            $inv = $this->availabilityService->getInventoryCounts($roomTypeId, $dStr);
            $calendarDays[] = [
                'date' => $dStr,
                'day_number' => $day->day,
                'available' => $inv['available_inventory'],
                'is_sold_out' => $inv['is_sold_out'],
                'price_minor' => (int) $roomType->base_price_minor,
            ];
        }

        return Inertia::render('Marketplace/RoomDetails', [
            'hotel' => $listing,
            'roomType' => $roomType,
            'calendar' => $calendarDays,
            'currency' => $listing->property->currency ?? 'TZS',
            'customer' => session('marketplace_customer'),
        ]);
    }

    /**
     * Booking Checkout Page.
     */
    public function checkout(Request $request): Response|RedirectResponse
    {
        $listingId = $request->input('listing_id');
        $roomTypeId = $request->input('room_type_id');
        $checkIn = $request->input('check_in', now()->addDay()->toDateString());
        $checkOut = $request->input('check_out', now()->addDays(3)->toDateString());
        $adults = max(1, (int) $request->input('adults', 1));
        $children = max(0, (int) $request->input('children', 0));
        $roomsCount = max(1, (int) $request->input('rooms', 1));

        if (! $listingId) {
            return redirect()->route('marketplace.index')
                ->with('error', 'Please select an accommodation from the marketplace.');
        }

        $listing = MarketplaceListing::activeMarketplace()
            ->where(function ($q) use ($listingId) {
                $q->where('id', $listingId)
                    ->orWhere('slug', $listingId);
            })
            ->with(['property.roomTypes' => fn ($q) => $q->where('is_active', true)])
            ->first();

        if (! $listing) {
            return redirect()->route('marketplace.index')
                ->with('error', 'Selected accommodation listing could not be found.');
        }

        $roomType = null;
        if ($roomTypeId) {
            $roomType = RoomType::where('property_id', $listing->property_id)
                ->where(function ($q) use ($roomTypeId) {
                    $q->where('id', $roomTypeId)
                        ->orWhere('code', $roomTypeId);
                })
                ->where('is_active', true)
                ->first();
        }

        if (! $roomType && $listing->property) {
            $roomType = $listing->property->roomTypes->first();
        }

        if (! $roomType) {
            return redirect()->route('marketplace.hotel', ['slug' => $listing->slug])
                ->with('error', 'No active rooms currently available for this property.');
        }

        // Check availability
        $available = $this->availabilityService->calculateAvailability($roomType->id, $checkIn, $checkOut);
        if ($available < $roomsCount) {
            return redirect()->route('marketplace.hotel', $listing->slug)
                ->with('error', 'Sorry, this room is no longer available for selected dates.');
        }

        $cIn = Carbon::parse($checkIn);
        $cOut = Carbon::parse($checkOut);
        $nights = max(1, $cIn->diffInDays($cOut));
        $ratePriceMinor = (int) $roomType->base_price_minor;
        $totalMinor = $ratePriceMinor * $nights * $roomsCount;

        $customer = session('marketplace_customer');

        return Inertia::render('Marketplace/Checkout', [
            'hotel' => [
                'id' => $listing->id,
                'property_id' => $listing->property_id,
                'title' => $listing->title,
                'slug' => $listing->slug,
                'city' => $listing->city,
                'destination' => $listing->destination,
                'photos' => $listing->photos ?? [],
                'cancellation_policy' => $listing->cancellation_policy,
                'currency' => $listing->property->currency ?? 'TZS',
            ],
            'roomType' => [
                'id' => $roomType->id,
                'name' => $roomType->name,
                'rate_price_minor' => $ratePriceMinor,
            ],
            'stay' => [
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'adults' => $adults,
                'children' => $children,
                'rooms_count' => $roomsCount,
                'total_minor' => $totalMinor,
            ],
            'customer' => $customer,
        ]);
    }

    /**
     * Initiate payment hold and generate transaction token.
     */
    public function initiatePayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'listing_id' => 'required|uuid',
            'room_type_id' => 'required|uuid',
            'check_in' => 'required|date',
            'check_out' => 'required|date|after:check_in',
            'rooms_count' => 'required|integer|min:1',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'phone' => 'required|string|max:30',
        ]);

        $sessionId = session()->getId();
        $result = $this->paymentService->initiateCheckout($validated, $sessionId);

        return response()->json($result);
    }

    /**
     * Dispatch official USSD Push payment prompt to customer's handset.
     * Enforces that payment MUST be confirmed via customer PIN before reservation is finalized.
     */
    public function processPayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'listing_id' => 'required|uuid',
            'room_type_id' => 'required|uuid',
            'hold_id' => 'required|uuid',
            'transaction_ref' => 'required|string',
            'payment_method' => 'required|string|in:mpesa,tigopesa,airtelmoney,halopesa,card,bank_transfer',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'phone' => 'required|string|max:30',
            'check_in' => 'required|date',
            'check_out' => 'required|date',
            'adults' => 'required|integer|min:1',
            'children' => 'nullable|integer|min:0',
            'rooms_count' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $result = $this->paymentService->initiateMpesaPayment($validated);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'status' => 'awaiting_pin',
            'message' => $result['message'] ?? 'Ombi la malipo limetumwa kwenye simu yako. Tafadhali weka PIN kwenye simu ili kuthibitisha malipo.',
            'transaction_ref' => $result['transaction_ref'],
            'customer_phone' => $result['customer_phone'] ?? $validated['phone'],
            'amount' => $result['amount'] ?? 0,
            'amount_formatted' => $result['booking_summary']['amount_formatted'] ?? '',
            'booking_summary' => $result['booking_summary'] ?? null,
            'expires_in' => 90,
        ]);
    }

    /**
     * Poll live transaction status while waiting for customer PIN entry.
     */
    public function checkStatus(string $transactionRef): JsonResponse
    {
        $result = $this->paymentService->checkPaymentStatus($transactionRef);

        return response()->json($result);
    }

    /**
     * Verify PIN and confirm booking (for tester handset simulation or verified entry).
     */
    public function verifyPin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transaction_ref' => 'required|string',
            'pin' => 'nullable|string',
        ]);

        $result = $this->paymentService->verifyAndConfirmPin($validated['transaction_ref'], $validated['pin'] ?? null);

        if (! ($result['confirmed'] ?? false) && ! ($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'PIN verification failed.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'confirmed' => true,
            'message' => 'Malipo yamepokelewa na nafasi imekamilika!',
            'booking_ref' => $result['booking_ref'],
            'redirect_url' => $result['redirect_url'],
        ]);
    }

    /**
     * Cancel an active payment prompt.
     */
    public function cancelPayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transaction_ref' => 'required|string',
        ]);

        $result = $this->paymentService->cancelPaymentPrompt($validated['transaction_ref']);

        return response()->json($result);
    }

    /**
     * Booking Confirmation Page.
     */
    public function confirmation(Request $request, string $refNo): Response
    {
        $reservation = Reservation::where('ref_no', $refNo)
            ->with([
                'property',
                'marketplaceListing',
                'reservationRooms.roomType',
                'reservationRooms.room',
                'guest',
                'folios.lines',
                'folios.payments',
            ])
            ->firstOrFail();

        return Inertia::render('Marketplace/Confirmation', [
            'reservation' => $reservation,
            'property' => $reservation->property,
            'guest' => $reservation->guest,
            'rooms' => $reservation->reservationRooms,
            'folio' => $reservation->folios->first(),
            'customer' => session('marketplace_customer'),
        ]);
    }

    /**
     * Customer Support Page.
     */
    public function support(): Response
    {
        return Inertia::render('Marketplace/Support', [
            'customer' => session('marketplace_customer'),
        ]);
    }
}
