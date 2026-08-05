<?php

namespace Tests\Feature;

use App\Services\Shopify\StorefrontClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CartEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_show_returns_null_without_session_cart(): void
    {
        $this->getJson('/api/cart')
            ->assertOk()
            ->assertJson(['cart' => null]);
    }

    public function test_cart_add_returns_502_when_storefront_unauthorized(): void
    {
        $mock = Mockery::mock(StorefrontClient::class);
        $mock->shouldReceive('createCart')
            ->once()
            ->andThrow(new \RuntimeException('Shopify Storefront API request failed: UNAUTHORIZED'));
        $this->app->instance(StorefrontClient::class, $mock);

        $this->postJson('/api/cart/add', [
            'merchandiseId' => 'gid://shopify/ProductVariant/1',
            'quantity' => 1,
        ])->assertStatus(502)
            ->assertJsonPath('cart', null)
            ->assertJsonFragment(['message' => 'Shopify Storefront API unauthorized. Set a valid SHOPIFY_STOREFRONT_TOKEN with cart scopes.']);

        $this->assertFalse(session()->has('shopify_cart_id'));
    }

    public function test_cart_add_and_checkout_redirect_payload(): void
    {
        $cart = [
            'id' => 'gid://shopify/Cart/abc',
            'checkoutUrl' => 'https://example.myshopify.com/cart/c/abc',
            'totalQuantity' => 1,
            'cost' => [
                'totalAmount' => ['amount' => '20.00', 'currencyCode' => 'USD'],
                'subtotalAmount' => ['amount' => '20.00', 'currencyCode' => 'USD'],
            ],
            'lines' => [
                'edges' => [
                    [
                        'node' => [
                            'id' => 'gid://shopify/CartLine/1',
                            'quantity' => 1,
                            'merchandise' => [
                                'id' => 'gid://shopify/ProductVariant/1',
                                'title' => 'Default Title',
                                'price' => ['amount' => '20.00', 'currencyCode' => 'USD'],
                                'product' => [
                                    'title' => 'Demo',
                                    'handle' => 'demo',
                                    'featuredImage' => ['url' => 'https://cdn.example/a.jpg', 'altText' => null],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $mock = Mockery::mock(StorefrontClient::class);
        $mock->shouldReceive('createCart')->once()->andReturn($cart);
        $mock->shouldReceive('getCart')->once()->andReturn($cart);
        $this->app->instance(StorefrontClient::class, $mock);

        $this->postJson('/api/cart/add', [
            'merchandiseId' => 'gid://shopify/ProductVariant/1',
            'quantity' => 1,
        ])->assertOk()
            ->assertJsonPath('cart.totalQuantity', 1);

        $this->postJson('/api/cart/checkout')
            ->assertOk()
            ->assertJsonPath('checkoutUrl', 'https://example.myshopify.com/cart/c/abc');
    }
}
