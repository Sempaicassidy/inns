<?php

namespace App\Console\Commands;

use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Services\MarketplaceListingService;
use Illuminate\Console\Command;

class SyncMarketplaceListings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'marketplace:sync-listings
        {--publish : Approve and publish listings created by this command}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create marketplace listings for active properties that do not have one';

    public function handle(MarketplaceListingService $listingService): int
    {
        $created = 0;
        $existing = 0;
        $processed = 0;

        $publishAttributes = $this->option('publish') ? [
            'is_published' => true,
            'approval_status' => 'approved',
            'approved_at' => now(),
            'rejection_reason' => null,
        ] : [];

        Property::with('tenant')
            ->where('is_active', true)
            ->whereHas('tenant', fn ($query) => $query->where('is_active', true))
            ->chunkById(100, function ($properties) use ($listingService, $publishAttributes, &$created, &$existing, &$processed) {
                foreach ($properties as $property) {
                    $hasListing = MarketplaceListing::withTrashed()
                        ->where('property_id', $property->id)
                        ->exists();

                    $listingService->ensureForProperty($property, $publishAttributes);

                    $hasListing ? $existing++ : $created++;
                    $processed++;
                }
            });

        $this->info("Marketplace listings ensured for {$processed} active properties ({$created} created, {$existing} already existed).");

        return self::SUCCESS;
    }
}
