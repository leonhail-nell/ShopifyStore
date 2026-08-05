<?php

namespace App\Jobs;

use App\Models\SyncLog;
use App\Services\Shopify\CatalogSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SyncProductFromWebhookJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $topic,
        public array $payload,
    ) {}

    public function handle(CatalogSyncService $sync): void
    {
        $log = SyncLog::query()->create([
            'type' => 'webhook:'.$this->topic,
            'status' => 'running',
            'payload' => [
                'id' => $this->payload['id'] ?? null,
                'handle' => $this->payload['handle'] ?? null,
            ],
            'started_at' => now(),
        ]);

        try {
            $shopifyId = (string) ($this->payload['id'] ?? '');

            if ($this->topic === 'products/delete') {
                $sync->deleteProductByShopifyId($shopifyId);
            } else {
                $sync->syncProductByShopifyId($shopifyId);
            }

            $log->update([
                'status' => 'success',
                'finished_at' => now(),
                'summary' => ['shopify_id' => $shopifyId],
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }
}
