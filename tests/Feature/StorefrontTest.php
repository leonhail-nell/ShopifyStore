<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Home'));
    }

    public function test_product_page_renders_from_local_cache(): void
    {
        $product = Product::query()->create([
            'shopify_id' => '1001',
            'handle' => 'linen-throw',
            'title' => 'Linen Throw',
            'description_html' => '<p>Soft</p>',
            'status' => 'active',
            'synced_at' => now(),
        ]);

        ProductVariant::query()->create([
            'product_id' => $product->id,
            'shopify_id' => '2001',
            'title' => 'Default Title',
            'price' => 48.00,
            'inventory_quantity' => 5,
            'options' => [],
            'position' => 0,
        ]);

        $this->get('/products/linen-throw')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Product')
                ->where('product.handle', 'linen-throw')
                ->where('product.title', 'Linen Throw'));
    }

    public function test_collection_and_search_pages(): void
    {
        $product = Product::query()->create([
            'shopify_id' => '1002',
            'handle' => 'clay-bowl',
            'title' => 'Clay Bowl',
            'status' => 'active',
            'synced_at' => now(),
        ]);

        $collection = Collection::query()->create([
            'shopify_id' => '3001',
            'handle' => 'kitchen',
            'title' => 'Kitchen',
            'synced_at' => now(),
        ]);

        $collection->products()->attach($product->id, ['position' => 0]);

        $this->get('/collections/kitchen')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Collection'));

        $this->get('/search?q=Clay')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Search')
                ->has('products', 1));
    }

    public function test_webhook_rejects_invalid_hmac(): void
    {
        config(['shopify.webhook_secret' => 'test-secret']);

        $this->postJson('/webhooks/shopify', ['id' => 1], [
            'X-Shopify-Topic' => 'products/update',
            'X-Shopify-Hmac-Sha256' => 'invalid',
        ])->assertUnauthorized();
    }

    public function test_webhook_accepts_valid_hmac(): void
    {
        config(['shopify.webhook_secret' => 'test-secret']);

        $payload = json_encode(['id' => 999, 'handle' => 'demo']);
        $hmac = base64_encode(hash_hmac('sha256', $payload, 'test-secret', true));

        $this->call(
            'POST',
            '/webhooks/shopify',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X-Shopify-Topic' => 'orders/paid',
                'HTTP_X-Shopify-Hmac-Sha256' => $hmac,
            ],
            $payload
        )->assertOk();
    }
}
