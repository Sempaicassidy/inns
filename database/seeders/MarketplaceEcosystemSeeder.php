<?php

namespace Database\Seeders;

use App\Models\BusinessDate;
use App\Models\MarketplaceCommissionRule;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceReview;
use App\Models\Property;
use App\Models\RatePlan;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MarketplaceEcosystemSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Global Default Commission Rule (10%)
        MarketplaceCommissionRule::firstOrCreate(
            ['scope' => 'global', 'is_active' => true],
            [
                'commission_type' => 'percentage',
                'rate' => 10.00,
                'effective_from' => now()->subMonths(6)->toDateString(),
                'promo_name' => 'Haula Global Default Standard Commission',
            ]
        );

        // 2. Showcase Properties Data matching The Inns UI mockups & requested 8 destinations
        $destinations = [
            // ZANZIBAR 1: Ocean Breeze Resort (Featured in Mockup - Available)
            [
                'tenant_name' => 'Zanzibar Coastal Hospitality Ltd',
                'property_name' => 'Ocean Breeze Resort',
                'slug' => 'ocean-breeze-resort-zanzibar',
                'destination' => 'Zanzibar',
                'city' => 'Nungwi',
                'category' => 'resort',
                'star_rating' => 4.8,
                'reviews' => 1248,
                'headline' => 'Luxury oceanfront beachfront resort with infinity pool in Nungwi',
                'description' => 'Directly on pristine white sands of Nungwi beach. Features ocean-view balconies, infinity pool, fresh seafood restaurant, and daily sunset sailing.',
                'photos' => [
                    'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Free WiFi', 'Pool', 'Breakfast', 'Restaurant', 'Beach Access', 'Air Conditioning', 'Airport Transfer'],
                'room_types' => [
                    ['code' => 'OB-DLX', 'name' => 'Deluxe Ocean View Room', 'price' => 18000000, 'rooms' => 6, 'status' => 'clean'],
                    ['code' => 'OB-STE', 'name' => 'Executive Beachfront Suite', 'price' => 28000000, 'rooms' => 4, 'status' => 'clean'],
                ],
            ],
            // ZANZIBAR 2: Zanzibar Pearl Hotel (Featured in Mockup - Fully Booked)
            [
                'tenant_name' => 'Stone Town Heritage Group',
                'property_name' => 'Zanzibar Pearl Hotel',
                'slug' => 'zanzibar-pearl-hotel',
                'destination' => 'Zanzibar',
                'city' => 'Stone Town',
                'category' => 'hotel',
                'star_rating' => 4.7,
                'reviews' => 892,
                'headline' => 'Boutique historic haven with rooftop pool overlooking the Indian Ocean',
                'description' => 'Exquisite Swahili-Arab architecture in the heart of Stone Town. Luxury spa, rooftop infinity pool, and fine dining.',
                'photos' => [
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Free WiFi', 'Restaurant', 'Spa', 'Pool', 'Rooftop Bar', 'Air Conditioning'],
                'room_types' => [
                    // All rooms out of service -> FULLY BOOKED in availability engine!
                    ['code' => 'ZP-SGL', 'name' => 'Royal Heritage Room', 'price' => 25000000, 'rooms' => 3, 'status' => 'out_of_service'],
                ],
            ],
            // ZANZIBAR 3: Paradise Beach Hotel (Featured in Mockup - Available)
            [
                'tenant_name' => 'Kendwa Paradise Hospitality',
                'property_name' => 'Paradise Beach Hotel',
                'slug' => 'paradise-beach-hotel-kendwa',
                'destination' => 'Zanzibar',
                'city' => 'Kendwa',
                'category' => 'resort',
                'star_rating' => 4.8,
                'reviews' => 721,
                'headline' => 'Tide-free swimming and tropical gardens right on Kendwa beach',
                'description' => 'Famous for non-tidal crystal clear water, coconut palm gardens, open-air beach bar, and authentic Swahili hospitality.',
                'photos' => [
                    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Free WiFi', 'Beach Access', 'Bar', 'Pool', 'Breakfast', 'Water Sports'],
                'room_types' => [
                    ['code' => 'PB-STD', 'name' => 'Standard Garden Bungalow', 'price' => 15000000, 'rooms' => 8, 'status' => 'clean'],
                    ['code' => 'PB-OCN', 'name' => 'Ocean Panorama Suite', 'price' => 22000000, 'rooms' => 4, 'status' => 'clean'],
                ],
            ],
            // ARUSHA: Arusha Highland Grand Lodge
            [
                'tenant_name' => 'Mount Meru Heritage Hotels',
                'property_name' => 'Arusha Highland Grand Lodge',
                'slug' => 'arusha-highland-grand-lodge',
                'destination' => 'Arusha',
                'city' => 'Arusha',
                'category' => 'lodge',
                'star_rating' => 4.7,
                'reviews' => 415,
                'headline' => 'Serene coffee plantation retreat overlooking Mount Meru',
                'description' => 'The ultimate safari starting hub. Lush botanical gardens, heated swimming pool, artisanal coffee tasting, and direct access to northern circuit parks.',
                'photos' => [
                    'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Heated Pool', 'Coffee Plantation Tours', 'Free WiFi', 'Restaurant', 'Bar', 'Conference Facilities'],
                'room_types' => [
                    ['code' => 'CHL-STD', 'name' => 'Garden Chalet', 'price' => 18000000, 'rooms' => 6, 'status' => 'clean'],
                    ['code' => 'CHL-DLX', 'name' => 'Mount Meru View Chalet', 'price' => 24000000, 'rooms' => 4, 'status' => 'clean'],
                ],
            ],
            // DAR ES SALAAM: Dar Coral Beach Hotel & Suites
            [
                'tenant_name' => 'Oysterbay Hospitality Group',
                'property_name' => 'Dar Coral Beach Hotel & Suites',
                'slug' => 'dar-coral-beach-hotel-suites',
                'destination' => 'Dar es Salaam',
                'city' => 'Dar es Salaam',
                'category' => 'hotel',
                'star_rating' => 4.6,
                'reviews' => 630,
                'headline' => 'Oceanfront business and leisure haven on Msasani Peninsula',
                'description' => 'Overlooking the Indian Ocean with private boardwalk, executive business lounge, seaside dining, and quick access to the CBD.',
                'photos' => [
                    'https://images.unsplash.com/photo-1580674285054-bed31e145f59?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Free WiFi', 'Pool', 'Breakfast', 'Restaurant', 'Gym', 'Business Center', 'Airport Shuttle'],
                'room_types' => [
                    ['code' => 'CR-EXE', 'name' => 'Executive Ocean Suite', 'price' => 21000000, 'rooms' => 6, 'status' => 'clean'],
                    ['code' => 'CR-DLX', 'name' => 'Deluxe City View Room', 'price' => 16000000, 'rooms' => 8, 'status' => 'clean'],
                ],
            ],
            // MOSHI: Kilimanjaro View Mountain Retreat
            [
                'tenant_name' => 'Kilimanjaro Eco Lodges',
                'property_name' => 'Kilimanjaro View Mountain Retreat',
                'slug' => 'kilimanjaro-view-mountain-retreat',
                'destination' => 'Moshi',
                'city' => 'Moshi',
                'category' => 'lodge',
                'star_rating' => 4.9,
                'reviews' => 380,
                'headline' => 'Panoramic vistas of the snow-capped roof of Africa',
                'description' => 'Nestled on the lower slopes of Mount Kilimanjaro. Organic garden dining, guided hiking trails, and authentic Chagga cultural tours.',
                'photos' => [
                    'https://images.unsplash.com/photo-1516426122078-c23e76319801?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Free WiFi', 'Breakfast', 'Mountain View', 'Restaurant', 'Guided Hikes', 'Fireplace Lounge'],
                'room_types' => [
                    ['code' => 'KIL-CHL', 'name' => 'Alpine Timber Cottage', 'price' => 17000000, 'rooms' => 5, 'status' => 'clean'],
                ],
            ],
            // SERENGETI: Mara River Great Migration Camp
            [
                'tenant_name' => 'Serengeti Wildlife Lodges Ltd',
                'property_name' => 'Mara River Great Migration Camp',
                'slug' => 'mara-river-great-migration-camp',
                'destination' => 'Serengeti',
                'city' => 'Serengeti National Park',
                'category' => 'camp',
                'star_rating' => 5.0,
                'reviews' => 495,
                'headline' => 'Front-row seat to the Great Wildebeest Migration crossing',
                'description' => 'Immerse yourself in authentic luxury tented safari. Gourmet bush dining, daily 4x4 game drives, and starlit campfire lounges.',
                'photos' => [
                    'https://images.unsplash.com/photo-1516426122078-c23e76319801?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Game Drives', 'Full Board', 'Campfire Lounge', 'Free WiFi', 'Airport Pickup'],
                'room_types' => [
                    ['code' => 'SAF-TNT', 'name' => 'Luxury Safari Tent', 'price' => 45000000, 'rooms' => 4, 'status' => 'clean'],
                ],
            ],
            // DODOMA: Capital Royal Business Hotel
            [
                'tenant_name' => 'Capital City Suites Ltd',
                'property_name' => 'Capital Royal Business Hotel',
                'slug' => 'capital-royal-business-hotel',
                'destination' => 'Dodoma',
                'city' => 'Dodoma',
                'category' => 'hotel',
                'star_rating' => 4.5,
                'reviews' => 210,
                'headline' => 'Premier executive accommodation in the political capital',
                'description' => 'Modern comfort for government officials, diplomats, and business leaders with fast fiber internet and executive meeting halls.',
                'photos' => [
                    'https://images.unsplash.com/photo-1580674285054-bed31e145f59?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Free WiFi', 'Breakfast', 'Conference Rooms', 'Restaurant', 'Gym', 'Parking'],
                'room_types' => [
                    ['code' => 'DOD-EXE', 'name' => 'Parliamentary Suite', 'price' => 19000000, 'rooms' => 5, 'status' => 'clean'],
                ],
            ],
            // MOROGORO: Uluguru Mountain Eco-Lodge
            [
                'tenant_name' => 'Uluguru Eco Tourism',
                'property_name' => 'Uluguru Mountain Eco-Lodge',
                'slug' => 'uluguru-mountain-eco-lodge',
                'destination' => 'Morogoro',
                'city' => 'Morogoro',
                'category' => 'lodge',
                'star_rating' => 4.6,
                'reviews' => 145,
                'headline' => 'Tranquil forest eco-resort overlooking the Uluguru Mountains',
                'description' => 'Fresh mountain spring water, organic farm-to-table dining, and direct waterfall trekking trails.',
                'photos' => [
                    'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Waterfall Trails', 'Farm Dining', 'Free WiFi', 'Mountain View', 'Breakfast'],
                'room_types' => [
                    ['code' => 'ULU-ECO', 'name' => 'Canopy Eco Suite', 'price' => 13000000, 'rooms' => 4, 'status' => 'clean'],
                ],
            ],
            // MWANZA: Lake Victoria Sunbird Resort
            [
                'tenant_name' => 'Rock City Hospitality',
                'property_name' => 'Lake Victoria Sunbird Resort',
                'slug' => 'lake-victoria-sunbird-resort',
                'destination' => 'Mwanza',
                'city' => 'Mwanza',
                'category' => 'resort',
                'star_rating' => 4.7,
                'reviews' => 312,
                'headline' => 'Sunset infinity views over the granite rocks of Lake Victoria',
                'description' => 'Basking on the shores of Africa\'s largest lake. Fresh tilapia delicacies, boat cruises, and tranquil island views.',
                'photos' => [
                    'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Lake View', 'Boat Cruises', 'Pool', 'Free WiFi', 'Restaurant', 'Bar'],
                'room_types' => [
                    ['code' => 'MWZ-LAK', 'name' => 'Lakefront Luxury Chalet', 'price' => 20000000, 'rooms' => 4, 'status' => 'clean'],
                ],
            ],
            // PEMBA: Pemba Island Manta Bay Hideaway
            [
                'tenant_name' => 'Pemba Eco Marine Ltd',
                'property_name' => 'Pemba Island Manta Bay Hideaway',
                'slug' => 'pemba-island-manta-bay-hideaway',
                'destination' => 'Pemba',
                'city' => 'Pemba Island',
                'category' => 'resort',
                'star_rating' => 4.9,
                'reviews' => 280,
                'headline' => 'Untouched coral reefs, dive adventures, and secluded private villas',
                'description' => 'The jewel of the Swahili Coast. World-class scuba diving, lush clove plantations, and complete castaway luxury.',
                'photos' => [
                    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Scuba Diving', 'Private Beach', 'Infinity Pool', 'Free WiFi', 'All-Inclusive Dining'],
                'room_types' => [
                    ['code' => 'PMB-VIL', 'name' => 'Castaway Ocean Villa', 'price' => 32000000, 'rooms' => 3, 'status' => 'clean'],
                ],
            ],
        ];

        foreach ($destinations as $dest) {
            $tenant = Tenant::firstOrCreate(
                ['slug' => Str::slug($dest['tenant_name'])],
                ['name' => $dest['tenant_name'], 'plan' => 'enterprise', 'is_active' => true]
            );

            $property = Property::firstOrCreate(
                ['name' => $dest['property_name'], 'tenant_id' => $tenant->id],
                [
                    'property_type' => $dest['category'],
                    'city' => $dest['city'],
                    'country' => 'Tanzania',
                    'currency' => 'TZS',
                    'timezone' => 'Africa/Dar_es_Salaam',
                    'is_active' => true,
                ]
            );

            BusinessDate::firstOrCreate(
                ['tenant_id' => $tenant->id, 'property_id' => $property->id],
                ['current_business_date' => now()->toDateString(), 'status' => 'open']
            );

            RatePlan::firstOrCreate(
                ['tenant_id' => $tenant->id, 'property_id' => $property->id, 'code' => 'BB'],
                ['name' => 'Bed & Breakfast Standard', 'meal_plan' => 'BB', 'is_active' => true]
            );

            foreach ($dest['room_types'] as $rtData) {
                $roomType = RoomType::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'property_id' => $property->id, 'code' => $rtData['code']],
                    [
                        'name' => $rtData['name'],
                        'base_occupancy' => 2,
                        'max_adults' => 2,
                        'max_children' => 1,
                        'base_price_minor' => $rtData['price'],
                        'is_active' => true,
                        'amenities' => array_slice($dest['amenities'], 0, 4),
                    ]
                );

                $statusHk = $rtData['status'] ?? 'clean';

                // Create physical rooms
                for ($i = 1; $i <= $rtData['rooms']; $i++) {
                    Room::firstOrCreate(
                        ['tenant_id' => $tenant->id, 'property_id' => $property->id, 'room_number' => "{$rtData['code']}-".sprintf('%02d', $i)],
                        [
                            'room_type_id' => $roomType->id,
                            'status_occupancy' => 'vacant',
                            'status_hk' => $statusHk,
                            'is_active' => true,
                        ]
                    );
                }
            }

            // Create or update Marketplace Listing
            MarketplaceListing::firstOrCreate(
                ['property_id' => $property->id],
                [
                    'tenant_id' => $tenant->id,
                    'slug' => $dest['slug'],
                    'title' => $dest['property_name'],
                    'headline' => $dest['headline'],
                    'description' => $dest['description'],
                    'destination' => $dest['destination'],
                    'city' => $dest['city'],
                    'country' => 'Tanzania',
                    'property_category' => $dest['category'],
                    'star_rating' => $dest['star_rating'],
                    'review_count' => $dest['reviews'],
                    'photos' => $dest['photos'],
                    'amenities' => $dest['amenities'],
                    'checkin_policy' => 'Check-in from 14:00. Government photo ID required.',
                    'checkout_policy' => 'Check-out until 10:00 AM.',
                    'cancellation_policy' => 'flexible',
                    'is_published' => true,
                    'approval_status' => 'approved',
                    'online_booking_enabled' => true,
                    'instant_booking' => true,
                    'breakfast_included' => true,
                ]
            );

            // Add verified review
            MarketplaceReview::firstOrCreate(
                ['tenant_id' => $tenant->id, 'property_id' => $property->id, 'guest_name' => 'Amina Khamis'],
                [
                    'rating' => 5,
                    'comment' => 'Exceeded every expectation. Beautiful scenery, flawless service, and easy instant booking.',
                    'is_verified' => true,
                    'is_published' => true,
                ]
            );
        }
    }
}
