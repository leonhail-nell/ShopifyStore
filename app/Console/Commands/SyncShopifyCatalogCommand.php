<?php

namespace App\Console\Commands;

use App\Services\Shopify\CatalogSyncService;
use Illuminate\Console\Command;

class SyncShopifyCatalogCommand extends Command
{
    protected $signature = 'shopify:sync-catalog';

    protected $description = 'Sync products and collections from the Shopify Admin API into the local cache';

    public function handle(CatalogSyncService $sync): int
    {
        $this->info('Syncing Shopify catalog...');

        $log = $sync->syncAll();

        $this->info('Sync complete.');
        $this->table(
            ['Status', 'Products', 'Collections'],
            [[
                $log->status,
                $log->summary['products'] ?? 0,
                $log->summary['collections'] ?? 0,
            ]]
        );

        return self::SUCCESS;
    }
}
