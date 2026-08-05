<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyShopifyWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('shopify.webhook_secret');
        $hmac = $request->header('X-Shopify-Hmac-Sha256');

        if (! $secret || ! $hmac) {
            abort(401, 'Missing webhook credentials.');
        }

        $calculated = base64_encode(hash_hmac('sha256', $request->getContent(), $secret, true));

        if (! hash_equals($calculated, $hmac)) {
            abort(401, 'Invalid webhook signature.');
        }

        return $next($request);
    }
}
