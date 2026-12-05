<?php

namespace Database\Seeders;

use App\Models\MarketplaceListing;
use Illuminate\Database\Seeder;

class GoogleMapsLocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            'The Pearl Beach Resort & Spa' => [
                'lat' => -5.7271,
                'lng' => 39.2974,
                'region' => 'Zanzibar North',
                'street' => 'Nungwi Beach Road',
                'place_id' => 'ChIJl-fJ62K1QBgRsI4LhP9x-Wk',
            ],
            'Ocean Breeze Resort' => [
                'lat' => -5.7258,
                'lng' => 39.2960,
                'region' => 'Zanzibar North',
                'street' => 'Nungwi Lighthouse Drive',
                'place_id' => 'ChIJR9Z-2zS0QBgRz2s70iQ9r6w',
            ],
            'Zanzibar Pearl Hotel' => [
                'lat' => -6.1628,
                'lng' => 39.1895,
                'region' => 'Zanzibar Urban/West',
                'street' => 'Shangani Street, Stone Town',
                'place_id' => 'ChIJq0XgC8q_QBgR6V1Ww8aE2_0',
            ],
            'Paradise Beach Hotel' => [
                'lat' => -5.7533,
                'lng' => 39.2891,
                'region' => 'Zanzibar North',
                'street' => 'Kendwa Sunset Coast',
                'place_id' => 'ChIJ_y4M2qS1QBgReaGsmvH42-w',
            ],
            'Mara River Great Migration Camp' => [
                'lat' => -1.5833,
                'lng' => 34.8667,
                'region' => 'Mara',
                'street' => 'Kogatende Airstrip Area',
                'place_id' => 'ChIJc4rM5V56LRgRx6n3p_Kj5tY',
            ],
            'Arusha Highland Grand Lodge' => [
                'lat' => -3.3667,
                'lng' => 36.6833,
                'region' => 'Arusha',
                'street' => 'Old Moshi Road',
                'place_id' => 'ChIJc7aA28-DORgRD3h8i_R8q-w',
            ],
            'Dar Coral Beach Hotel & Suites' => [
                'lat' => -6.7456,
                'lng' => 39.2789,
                'region' => 'Dar es Salaam',
                'street' => 'Coral Lane, Masaki Peninsula',
                'place_id' => 'ChIJ_X7F0Xq1NBgR4E5R9Wv1x8A',
            ],
            'Kilimanjaro View Mountain Retreat' => [
                'lat' => -3.3349,
                'lng' => 37.3404,
                'region' => 'Kilimanjaro',
                'street' => 'Kibosho Foothill Road',
                'place_id' => 'ChIJwWv3C55oOBgR_q9j8h0s3y4',
            ],
            'Capital Royal Business Hotel' => [
                'lat' => -6.1731,
                'lng' => 35.7419,
                'region' => 'Dodoma',
                'street' => 'Makole Avenue',
                'place_id' => 'ChIJG4f6L22wKhgRee8A4k1q7vI',
            ],
            'Uluguru Mountain Eco-Lodge' => [
                'lat' => -6.8278,
                'lng' => 37.6637,
                'region' => 'Morogoro',
                'street' => 'Morningside Trail',
                'place_id' => 'ChIJb7c4J2GgNRgRq1a0Z8y7w_U',
            ],
            'Lake Victoria Sunbird Resort' => [
                'lat' => -2.5164,
                'lng' => 32.9033,
                'region' => 'Mwanza',
                'street' => 'Capri Point Shoreline',
                'place_id' => 'ChIJj7b7K89jNBgR7u3b8P6q7xA',
            ],
            'Pemba Island Manta Bay Hideaway' => [
                'lat' => -4.9500,
                'lng' => 39.7667,
                'region' => 'Pemba North',
                'street' => 'Kigomasha Peninsula',
                'place_id' => 'ChIJ0xL4H2K9QBgR8o4x3L6v5yQ',
            ],
        ];

        foreach ($locations as $title => $loc) {
            $listings = MarketplaceListing::where('title', 'like', "%{$title}%")->get();
            foreach ($listings as $listing) {
                $listing->update([
                    'latitude' => $loc['lat'],
                    'longitude' => $loc['lng'],
                    'region' => $loc['region'],
                    'street_neighbourhood' => $loc['street'],
                    'place_id' => $loc['place_id'],
                ]);

                if ($listing->property) {
                    $listing->property->update([
                        'latitude' => $loc['lat'],
                        'longitude' => $loc['lng'],
                        'region' => $loc['region'],
                        'street_neighbourhood' => $loc['street'],
                        'place_id' => $loc['place_id'],
                    ]);
                }
            }
        }
    }
}
