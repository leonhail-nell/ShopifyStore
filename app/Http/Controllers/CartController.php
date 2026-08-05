<?php

namespace App\Http\Controllers;

use App\Services\Shopify\StorefrontClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class CartController extends Controller
{
    public function __construct(
        protected StorefrontClient $storefront,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $this->throttle($request, 'cart-show');

        $cartId = $request->session()->get('shopify_cart_id');

        if (! $cartId) {
            return response()->json([
                'cart' => null,
            ]);
        }

        try {
            $cart = $this->storefront->getCart($cartId);
        } catch (RuntimeException) {
            $request->session()->forget('shopify_cart_id');

            return response()->json(['cart' => null]);
        }

        return response()->json([
            'cart' => $this->normalizeCart($cart),
        ]);
    }

    public function add(Request $request): JsonResponse
    {
        $this->throttle($request, 'cart-add');

        $data = $request->validate([
            'merchandiseId' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $lines = [[
            'merchandiseId' => $data['merchandiseId'],
            'quantity' => $data['quantity'],
        ]];

        try {
            $cartId = $request->session()->get('shopify_cart_id');

            if ($cartId) {
                try {
                    $cart = $this->storefront->addLines($cartId, $lines);
                } catch (RuntimeException) {
                    $cart = $this->storefront->createCart($lines);
                }
            } else {
                $cart = $this->storefront->createCart($lines);
            }
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $this->storefrontErrorMessage($e),
                'cart' => null,
            ], 502);
        }

        if (empty($cart['id'])) {
            return response()->json([
                'message' => 'Unable to create cart with Shopify Storefront API.',
                'cart' => null,
            ], 502);
        }

        $request->session()->put('shopify_cart_id', $cart['id']);

        return response()->json([
            'cart' => $this->normalizeCart($cart),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->throttle($request, 'cart-update');

        $data = $request->validate([
            'lineId' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $cartId = $request->session()->get('shopify_cart_id');

        if (! $cartId) {
            return response()->json(['message' => 'Cart not found.'], 404);
        }

        if ($data['quantity'] === 0) {
            $cart = $this->storefront->removeLines($cartId, [$data['lineId']]);
        } else {
            $cart = $this->storefront->updateLines($cartId, [[
                'id' => $data['lineId'],
                'quantity' => $data['quantity'],
            ]]);
        }

        return response()->json([
            'cart' => $this->normalizeCart($cart),
        ]);
    }

    public function remove(Request $request): JsonResponse
    {
        $this->throttle($request, 'cart-remove');

        $data = $request->validate([
            'lineId' => ['required', 'string'],
        ]);

        $cartId = $request->session()->get('shopify_cart_id');

        if (! $cartId) {
            return response()->json(['message' => 'Cart not found.'], 404);
        }

        $cart = $this->storefront->removeLines($cartId, [$data['lineId']]);

        return response()->json([
            'cart' => $this->normalizeCart($cart),
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $this->throttle($request, 'cart-checkout');

        $cartId = $request->session()->get('shopify_cart_id');

        if (! $cartId) {
            return response()->json(['message' => 'Cart is empty.'], 422);
        }

        $cart = $this->storefront->getCart($cartId);
        $checkoutUrl = $cart['checkoutUrl'] ?? null;

        if (! $checkoutUrl) {
            return response()->json(['message' => 'Checkout unavailable.'], 422);
        }

        return response()->json([
            'checkoutUrl' => $checkoutUrl,
        ]);
    }

    protected function normalizeCart(?array $cart): ?array
    {
        if (! $cart) {
            return null;
        }

        $lines = collect($cart['lines']['edges'] ?? [])->map(function ($edge) {
            $node = $edge['node'];
            $merchandise = $node['merchandise'] ?? [];

            return [
                'id' => $node['id'],
                'quantity' => $node['quantity'],
                'title' => $merchandise['product']['title'] ?? $merchandise['title'] ?? 'Item',
                'variant_title' => $merchandise['title'] ?? null,
                'handle' => $merchandise['product']['handle'] ?? null,
                'price' => $merchandise['price']['amount'] ?? null,
                'currency' => $merchandise['price']['currencyCode'] ?? null,
                'image' => $merchandise['product']['featuredImage']['url'] ?? null,
            ];
        })->values()->all();

        return [
            'id' => $cart['id'],
            'checkoutUrl' => $cart['checkoutUrl'] ?? null,
            'totalQuantity' => $cart['totalQuantity'] ?? 0,
            'subtotal' => $cart['cost']['subtotalAmount']['amount'] ?? null,
            'total' => $cart['cost']['totalAmount']['amount'] ?? null,
            'currency' => $cart['cost']['totalAmount']['currencyCode'] ?? null,
            'lines' => $lines,
        ];
    }

    protected function throttle(Request $request, string $key): void
    {
        $limiterKey = $key.':'.$request->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, 60)) {
            abort(429, 'Too many cart requests.');
        }

        RateLimiter::hit($limiterKey, 60);
    }

    protected function storefrontErrorMessage(RuntimeException $e): string
    {
        $message = $e->getMessage();

        if (str_contains($message, 'UNAUTHORIZED') || str_contains($message, 'Invalid API key')) {
            return 'Shopify Storefront API unauthorized. Set a valid SHOPIFY_STOREFRONT_TOKEN with cart scopes.';
        }

        if (str_contains($message, 'SHOPIFY_STOREFRONT_TOKEN is not configured')) {
            return 'SHOPIFY_STOREFRONT_TOKEN is not configured.';
        }

        if (str_contains($message, 'SHOPIFY_STORE_DOMAIN is not configured')) {
            return 'SHOPIFY_STORE_DOMAIN is not configured.';
        }

        return 'Unable to update bag right now. Please try again.';
    }
}
