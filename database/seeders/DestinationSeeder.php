<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;

class DestinationSeeder extends Seeder
{
    /**
     * Seed primary Tanzanian destinations.
     */
    public function run(): void
    {
        $destinations = [
            [
                'name' => 'Zanzibar',
                'slug' => 'zanzibar',
                'tagline' => 'Tropical beaches, spice tours & coral reefs',
                'description' => 'Experience the allure of the Spice Island with white sand beaches, azure waters of Nungwi and Kendwa, and the rich historical charm of Stone Town.',
                'category' => 'Beach',
                'cover_image' => 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=1000&auto=format&fit=crop&q=85',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1586861635167-e5223aadc9fe?w=800&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                ],
                'is_featured' => true,
                'is_active' => true,
                'display_order' => 1,
            ],
            [
                'name' => 'Dar es Salaam',
                'slug' => 'dar-es-salaam',
                'tagline' => 'Vibrant coastal commercial capital & beachfront hotels',
                'description' => 'Tanzania\'s bustling commercial hub where coastal energy meets sophisticated beachfront resorts in Masaki, Oysterbay, and Kigamboni.',
                'category' => 'City',
                'cover_image' => 'https://images.unsplash.com/photo-1577717903315-1691ae25ab3f?w=1000&auto=format&fit=crop&q=85',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=800&auto=format&fit=crop&q=80',
                ],
                'is_featured' => true,
                'is_active' => true,
                'display_order' => 2,
            ],
            [
                'name' => 'Arusha',
                'slug' => 'arusha',
                'tagline' => 'Gateway to northern safari circuit & Mount Meru',
                'description' => 'The safari capital of East Africa nestled beneath Mount Meru, offering boutique coffee lodge retreats and direct access to Serengeti and Ngorongoro.',
                'category' => 'Safari',
                'cover_image' => 'https://images.unsplash.com/photo-1516426122078-c23e76319801?w=1000&auto=format&fit=crop&q=85',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=800&auto=format&fit=crop&q=80',
                ],
                'is_featured' => true,
                'is_active' => true,
                'display_order' => 3,
            ],
            [
                'name' => 'Moshi',
                'slug' => 'moshi',
                'tagline' => 'Basecamp for Mount Kilimanjaro expeditions',
                'description' => 'Charming mountain town at the foot of Africa\'s highest peak, renowned for highland coffee estates, waterfall treks, and expedition hospitality.',
                'category' => 'Mountain',
                'cover_image' => 'https://images.unsplash.com/photo-1609198092458-38a293c7ac4b?w=1000&auto=format&fit=crop&q=85',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&auto=format&fit=crop&q=80',
                ],
                'is_featured' => true,
                'is_active' => true,
                'display_order' => 4,
            ],
            [
                'name' => 'Dodoma',
                'slug' => 'dodoma',
                'tagline' => 'Government executive hotels & parliamentary suites',
                'description' => 'The designated capital of Tanzania featuring expansive government hospitality, wine estates, and premier conference facilities.',
                'category' => 'City',
                'cover_image' => 'https://images.unsplash.com/photo-1580674285054-bed31e145f59?w=1000&auto=format&fit=crop&q=85',
                'gallery_images' => [],
                'is_featured' => true,
                'is_active' => true,
                'display_order' => 5,
            ],
            [
                'name' => 'Serengeti',
                'slug' => 'serengeti',
                'tagline' => 'Endless plains & legendary Great Migration',
                'description' => 'Witness nature\'s greatest spectacle from five-star safari lodges and luxury tented camps surrounded by lions, elephants, and vast migration herds.',
                'category' => 'Safari',
                'cover_image' => 'https://images.unsplash.com/photo-1534567153574-2b12153a87f0?w=1000&auto=format&fit=crop&q=85',
                'gallery_images' => [],
                'is_featured' => true,
                'is_active' => true,
                'display_order' => 6,
            ],
            [
                'name' => 'Morogoro',
                'slug' => 'morogoro',
                'tagline' => 'Scenic Uluguru mountain lodges & waterfall trails',
                'description' => 'Peaceful highland retreat enveloped by the emerald peaks of the Uluguru Mountains, featuring hiking trails and tranquil eco-lodges.',
                'category' => 'Mountain',
                'cover_image' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1000&auto=format&fit=crop&q=85',
                'gallery_images' => [],
                'is_featured' => true,
                'is_active' => true,
                'display_order' => 7,
            ],
            [
                'name' => 'Pemba',
                'slug' => 'pemba',
                'tagline' => 'Pristine underwater diving & clove island hideaways',
                'description' => 'An untouched green island of clove plantations, deep sea diving reefs, and exclusive eco-luxury retreats.',
                'category' => 'Beach',
                'cover_image' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=1000&auto=format&fit=crop&q=85',
                'gallery_images' => [],
                'is_featured' => true,
                'is_active' => true,
                'display_order' => 8,
            ],
        ];

        foreach ($destinations as $data) {
            Destination::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }
    }
}
