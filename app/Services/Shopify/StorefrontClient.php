<?php

namespace App\Services\Shopify;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StorefrontClient
{
    public function graphql(string $query, array $variables = []): array
    {
        $response = $this->client()
            ->post($this->graphqlUrl(), [
                'query' => $query,
                'variables' => (object) $variables,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Shopify Storefront API request failed: '.$response->body());
        }

        $payload = $response->json();

        if (! empty($payload['errors'])) {
            throw new RuntimeException('Shopify Storefront GraphQL errors: '.json_encode($payload['errors']));
        }

        return $payload['data'] ?? [];
    }

    public function createCart(array $lines = []): array
    {
        $query = <<<'GRAPHQL'
        mutation cartCreate($input: CartInput!) {
          cartCreate(input: $input) {
            cart {
              id
              checkoutUrl
              totalQuantity
              cost {
                totalAmount { amount currencyCode }
                subtotalAmount { amount currencyCode }
              }
              lines(first: 100) {
                edges {
                  node {
                    id
                    quantity
                    merchandise {
                      ... on ProductVariant {
                        id
                        title
                        price { amount currencyCode }
                        product { title handle featuredImage { url altText } }
                      }
                    }
                  }
                }
              }
            }
            userErrors { field message }
          }
        }
        GRAPHQL;

        $data = $this->graphql($query, [
            'input' => [
                'lines' => $lines,
            ],
        ]);

        $result = $data['cartCreate'] ?? [];

        if (! empty($result['userErrors'])) {
            throw new RuntimeException('Cart create failed: '.json_encode($result['userErrors']));
        }

        return $result['cart'] ?? [];
    }

    public function getCart(string $cartId): array
    {
        $query = <<<'GRAPHQL'
        query getCart($id: ID!) {
          cart(id: $id) {
            id
            checkoutUrl
            totalQuantity
            cost {
              totalAmount { amount currencyCode }
              subtotalAmount { amount currencyCode }
            }
            lines(first: 100) {
              edges {
                node {
                  id
                  quantity
                  merchandise {
                    ... on ProductVariant {
                      id
                      title
                      price { amount currencyCode }
                      product { title handle featuredImage { url altText } }
                    }
                  }
                }
              }
            }
          }
        }
        GRAPHQL;

        return $this->graphql($query, ['id' => $cartId])['cart'] ?? [];
    }

    public function addLines(string $cartId, array $lines): array
    {
        $query = <<<'GRAPHQL'
        mutation cartLinesAdd($cartId: ID!, $lines: [CartLineInput!]!) {
          cartLinesAdd(cartId: $cartId, lines: $lines) {
            cart {
              id
              checkoutUrl
              totalQuantity
              cost {
                totalAmount { amount currencyCode }
                subtotalAmount { amount currencyCode }
              }
              lines(first: 100) {
                edges {
                  node {
                    id
                    quantity
                    merchandise {
                      ... on ProductVariant {
                        id
                        title
                        price { amount currencyCode }
                        product { title handle featuredImage { url altText } }
                      }
                    }
                  }
                }
              }
            }
            userErrors { field message }
          }
        }
        GRAPHQL;

        $data = $this->graphql($query, [
            'cartId' => $cartId,
            'lines' => $lines,
        ]);

        $result = $data['cartLinesAdd'] ?? [];

        if (! empty($result['userErrors'])) {
            throw new RuntimeException('Cart lines add failed: '.json_encode($result['userErrors']));
        }

        return $result['cart'] ?? [];
    }

    public function updateLines(string $cartId, array $lines): array
    {
        $query = <<<'GRAPHQL'
        mutation cartLinesUpdate($cartId: ID!, $lines: [CartLineUpdateInput!]!) {
          cartLinesUpdate(cartId: $cartId, lines: $lines) {
            cart {
              id
              checkoutUrl
              totalQuantity
              cost {
                totalAmount { amount currencyCode }
                subtotalAmount { amount currencyCode }
              }
              lines(first: 100) {
                edges {
                  node {
                    id
                    quantity
                    merchandise {
                      ... on ProductVariant {
                        id
                        title
                        price { amount currencyCode }
                        product { title handle featuredImage { url altText } }
                      }
                    }
                  }
                }
              }
            }
            userErrors { field message }
          }
        }
        GRAPHQL;

        $data = $this->graphql($query, [
            'cartId' => $cartId,
            'lines' => $lines,
        ]);

        $result = $data['cartLinesUpdate'] ?? [];

        if (! empty($result['userErrors'])) {
            throw new RuntimeException('Cart lines update failed: '.json_encode($result['userErrors']));
        }

        return $result['cart'] ?? [];
    }

    public function removeLines(string $cartId, array $lineIds): array
    {
        $query = <<<'GRAPHQL'
        mutation cartLinesRemove($cartId: ID!, $lineIds: [ID!]!) {
          cartLinesRemove(cartId: $cartId, lineIds: $lineIds) {
            cart {
              id
              checkoutUrl
              totalQuantity
              cost {
                totalAmount { amount currencyCode }
                subtotalAmount { amount currencyCode }
              }
              lines(first: 100) {
                edges {
                  node {
                    id
                    quantity
                    merchandise {
                      ... on ProductVariant {
                        id
                        title
                        price { amount currencyCode }
                        product { title handle featuredImage { url altText } }
                      }
                    }
                  }
                }
              }
            }
            userErrors { field message }
          }
        }
        GRAPHQL;

        $data = $this->graphql($query, [
            'cartId' => $cartId,
            'lineIds' => $lineIds,
        ]);

        $result = $data['cartLinesRemove'] ?? [];

        if (! empty($result['userErrors'])) {
            throw new RuntimeException('Cart lines remove failed: '.json_encode($result['userErrors']));
        }

        return $result['cart'] ?? [];
    }

    protected function client(): PendingRequest
    {
        $token = config('shopify.storefront_token');

        if (! $token) {
            throw new RuntimeException('SHOPIFY_STOREFRONT_TOKEN is not configured.');
        }

        return Http::withHeaders([
            'X-Shopify-Storefront-Access-Token' => $token,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->timeout(30);
    }

    protected function graphqlUrl(): string
    {
        $domain = config('shopify.store_domain');

        if (! $domain) {
            throw new RuntimeException('SHOPIFY_STORE_DOMAIN is not configured.');
        }

        $domain = preg_replace('#^https?://#', '', rtrim($domain, '/'));

        return sprintf(
            'https://%s/api/%s/graphql.json',
            $domain,
            config('shopify.api_version')
        );
    }
}
