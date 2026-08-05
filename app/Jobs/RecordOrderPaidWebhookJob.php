<?php

namespace App\Jobs;

use App\Models\SyncLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordOrderPaidWebhookJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public array $payload,
    ) {}

    public function handle(): void
    {
        SyncLog::query()->create([
            'type' => 'webhook:orders/paid',
            'status' => 'success',
            'payload' => [
                'id' => $this->payload['id'] ?? null,
                'name' => $this->payload['name'] ?? null,
                'total_price' => $this->payload['total_price'] ?? null,
                'email' => $this->payload['email'] ?? null,
            ],
            'summary' => [
                'order_id' => $this->payload['id'] ?? null,
                'name' => $this->payload['name'] ?? null,
            ],
            'started_at' => now(),
            'finished_at' => now(),
        ]);
    }
}
