<?php

namespace App\Http\Controllers;

use App\Jobs\RecordOrderPaidWebhookJob;
use App\Jobs\SyncProductFromWebhookJob;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $topic = $request->header('X-Shopify-Topic', '');
        $payload = $request->all();

        match ($topic) {
            'products/create', 'products/update', 'products/delete' => SyncProductFromWebhookJob::dispatch($topic, $payload),
            'orders/paid' => RecordOrderPaidWebhookJob::dispatch($payload),
            default => null,
        };

        return response('ok', 200);
    }
}
