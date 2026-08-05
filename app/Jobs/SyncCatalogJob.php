<?php

namespace App\Jobs;

use App\Models\SyncLog;
use App\Services\Shopify\CatalogSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncCatalogJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ?int $syncLogId = null,
    ) {}

    public function handle(CatalogSyncService $sync): void
    {
        $log = $this->syncLogId
            ? SyncLog::query()->find($this->syncLogId)
            : null;

        if ($log) {
            $log->update([
                'status' => 'running',
                'started_at' => now(),
            ]);
        }

        $sync->syncAll($log);
    }
}
