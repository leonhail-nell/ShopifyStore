<?php

namespace App\Services\Shopify;

use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\SyncLog;
use Illuminate\Support\Facades\DB;
use Throwable;

class CatalogSyncService
{
    public function __construct(
        protected AdminClient $admin,
    ) {}

    public function syncAll(?SyncLog $log = null): SyncLog
    {
        $log ??= SyncLog::query()->create([
            'type' => 'catalog_full',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $productCount = $this->syncProducts();
            $collectionCount = $this->syncCollections();

            $log->update([
                'status' => 'success',
                'summary' => [
                    'products' => $productCount,
                    'collections' => $collectionCount,
                ],
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }

        return $log->fresh();
    }

    public function syncProductByShopifyId(string $shopifyId): Product
    {
        $gid = str_starts_with($shopifyId, 'gid://')
            ? $shopifyId
            : "gid://shopify/Product/{$shopifyId}";

        $query = <<<'GRAPHQL'
        query product($id: ID!) {
          product(id: $id) {
            id
            handle
            title
            descriptionHtml
            status
            featuredImage { url altText }
            images(first: 50) {
              edges { node { id url altText } }
            }
            variants(first: 100) {
              edges {
                node {
                  id
                  title
                  sku
                  price
                  compareAtPrice
                  inventoryQuantity
                  selectedOptions { name value }
                }
              }
            }
          }
        }
        GRAPHQL;

        $data = $this->admin->graphql($query, ['id' => $gid]);
        $node = $data['product'] ?? null;

        if (! $node) {
            throw new \RuntimeException("Product not found: {$gid}");
        }

        return $this->upsertProduct($node);
    }

    public function deleteProductByShopifyId(string $shopifyId): void
    {
        $numeric = $this->numericId($shopifyId);

        Product::query()->where('shopify_id', $numeric)->delete();
    }

    public function syncProducts(): int
    {
        $count = 0;
        $cursor = null;

        do {
            $query = <<<'GRAPHQL'
            query products($cursor: String) {
              products(first: 50, after: $cursor) {
                pageInfo { hasNextPage endCursor }
                edges {
                  node {
                    id
                    handle
                    title
                    descriptionHtml
                    status
                    featuredImage { url altText }
                    images(first: 50) {
                      edges { node { id url altText } }
                    }
                    variants(first: 100) {
                      edges {
                        node {
                          id
                          title
                          sku
                          price
                          compareAtPrice
                          inventoryQuantity
                          selectedOptions { name value }
                        }
                      }
                    }
                  }
                }
              }
            }
            GRAPHQL;

            $data = $this->admin->graphql($query, ['cursor' => $cursor]);
            $connection = $data['products'] ?? [];

            foreach ($connection['edges'] ?? [] as $edge) {
                $this->upsertProduct($edge['node']);
                $count++;
            }

            $pageInfo = $connection['pageInfo'] ?? [];
            $cursor = ($pageInfo['hasNextPage'] ?? false) ? ($pageInfo['endCursor'] ?? null) : null;
        } while ($cursor);

        return $count;
    }

    public function syncCollections(): int
    {
        $count = 0;
        $cursor = null;

        do {
            $query = <<<'GRAPHQL'
            query collections($cursor: String) {
              collections(first: 50, after: $cursor) {
                pageInfo { hasNextPage endCursor }
                edges {
                  node {
                    id
                    handle
                    title
                    descriptionHtml
                    image { url altText }
                    products(first: 100) {
                      edges { node { id } }
                    }
                  }
                }
              }
            }
            GRAPHQL;

            $data = $this->admin->graphql($query, ['cursor' => $cursor]);
            $connection = $data['collections'] ?? [];

            foreach ($connection['edges'] ?? [] as $edge) {
                $this->upsertCollection($edge['node']);
                $count++;
            }

            $pageInfo = $connection['pageInfo'] ?? [];
            $cursor = ($pageInfo['hasNextPage'] ?? false) ? ($pageInfo['endCursor'] ?? null) : null;
        } while ($cursor);

        return $count;
    }

    protected function upsertProduct(array $node): Product
    {
        return DB::transaction(function () use ($node) {
            $product = Product::query()->updateOrCreate(
                ['shopify_id' => $this->numericId($node['id'])],
                [
                    'handle' => $node['handle'],
                    'title' => $node['title'],
                    'description_html' => $node['descriptionHtml'] ?? null,
                    'status' => strtolower($node['status'] ?? 'active'),
                    'featured_image_url' => $node['featuredImage']['url'] ?? null,
                    'synced_at' => now(),
                ]
            );

            $variantIds = [];
            foreach ($node['variants']['edges'] ?? [] as $index => $edge) {
                $variant = $edge['node'];
                $variantIds[] = $this->numericId($variant['id']);

                ProductVariant::query()->updateOrCreate(
                    ['shopify_id' => $this->numericId($variant['id'])],
                    [
                        'product_id' => $product->id,
                        'title' => $variant['title'] ?? 'Default Title',
                        'sku' => $variant['sku'] ?? null,
                        'price' => $variant['price'] ?? 0,
                        'compare_at_price' => $variant['compareAtPrice'] ?? null,
                        'inventory_quantity' => $variant['inventoryQuantity'] ?? 0,
                        'options' => collect($variant['selectedOptions'] ?? [])
                            ->mapWithKeys(fn ($opt) => [$opt['name'] => $opt['value']])
                            ->all(),
                        'position' => $index,
                    ]
                );
            }

            ProductVariant::query()
                ->where('product_id', $product->id)
                ->whereNotIn('shopify_id', $variantIds)
                ->delete();

            ProductImage::query()->where('product_id', $product->id)->delete();

            foreach ($node['images']['edges'] ?? [] as $index => $edge) {
                $image = $edge['node'];
                ProductImage::query()->create([
                    'product_id' => $product->id,
                    'shopify_id' => isset($image['id']) ? $this->numericId($image['id']) : null,
                    'url' => $image['url'],
                    'alt' => $image['altText'] ?? null,
                    'position' => $index,
                ]);
            }

            return $product->fresh(['variants', 'images']);
        });
    }

    protected function upsertCollection(array $node): Collection
    {
        return DB::transaction(function () use ($node) {
            $collection = Collection::query()->updateOrCreate(
                ['shopify_id' => $this->numericId($node['id'])],
                [
                    'handle' => $node['handle'],
                    'title' => $node['title'],
                    'description_html' => $node['descriptionHtml'] ?? null,
                    'image_url' => $node['image']['url'] ?? null,
                    'synced_at' => now(),
                ]
            );

            $productIds = [];
            foreach ($node['products']['edges'] ?? [] as $edge) {
                $shopifyProductId = $this->numericId($edge['node']['id']);
                $product = Product::query()->where('shopify_id', $shopifyProductId)->first();
                if ($product) {
                    $productIds[$product->id] = ['position' => count($productIds)];
                }
            }

            $collection->products()->sync($productIds);

            return $collection->fresh('products');
        });
    }

    protected function numericId(string $gid): string
    {
        if (! str_contains($gid, '/')) {
            return $gid;
        }

        return (string) last(explode('/', $gid));
    }
}
