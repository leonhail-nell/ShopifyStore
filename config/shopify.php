<?php

return [
    'store_domain' => env('SHOPIFY_STORE_DOMAIN'),
    'api_version' => env('SHOPIFY_API_VERSION', '2025-01'),
    'admin_token' => env('SHOPIFY_ADMIN_TOKEN'),
    'storefront_token' => env('SHOPIFY_STOREFRONT_TOKEN'),
    'webhook_secret' => env('SHOPIFY_WEBHOOK_SECRET'),
];
