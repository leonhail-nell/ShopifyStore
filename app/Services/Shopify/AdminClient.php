<?php

namespace App\Services\Shopify;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AdminClient
{
    public function graphql(string $query, array $variables = []): array
    {
        $response = $this->client()
            ->post($this->graphqlUrl(), [
                'query' => $query,
                'variables' => (object) $variables,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Shopify Admin API request failed: '.$response->body());
        }

        $payload = $response->json();

        if (! empty($payload['errors'])) {
            throw new RuntimeException('Shopify Admin GraphQL errors: '.json_encode($payload['errors']));
        }

        return $payload['data'] ?? [];
    }

    public function rest(string $method, string $path, array $data = []): array
    {
        $url = sprintf(
            'https://%s/admin/api/%s/%s',
            $this->domain(),
            config('shopify.api_version'),
            ltrim($path, '/')
        );

        $response = $this->client()->send($method, $url, [
            'json' => $data ?: null,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Shopify Admin REST request failed: '.$response->body());
        }

        return $response->json() ?? [];
    }

    protected function client(): PendingRequest
    {
        $token = config('shopify.admin_token');

        if (! $token) {
            throw new RuntimeException('SHOPIFY_ADMIN_TOKEN is not configured.');
        }

        return Http::withHeaders([
            'X-Shopify-Access-Token' => $token,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->timeout(30);
    }

    protected function graphqlUrl(): string
    {
        return sprintf(
            'https://%s/admin/api/%s/graphql.json',
            $this->domain(),
            config('shopify.api_version')
        );
    }

    protected function domain(): string
    {
        $domain = config('shopify.store_domain');

        if (! $domain) {
            throw new RuntimeException('SHOPIFY_STORE_DOMAIN is not configured.');
        }

        return preg_replace('#^https?://#', '', rtrim($domain, '/'));
    }
}
