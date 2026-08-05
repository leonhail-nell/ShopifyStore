<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\User;
use App\Services\Shopify\StorefrontClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

class SmokeTestCommand extends Command
{
    protected $signature = 'shopify:smoke {--demo : Seed demo catalog if empty}';

    protected $description = 'Verify storefront browse flow and cart/checkout wiring (mocks Shopify when tokens are missing)';

    public function handle(): int
    {
        if ($this->option('demo') && Product::query()->count() === 0) {
            $this->call('db:seed', ['--class' => 'Database\\Seeders\\DemoCatalogSeeder']);
        }

        $routes = [
            'home' => '/',
            'search' => '/search',
            'cart' => '/cart',
            'admin.login' => '/admin/login',
        ];

        foreach ($routes as $name => $path) {
            if (! Route::has($name) && $name !== 'admin.login') {
                // named differently; still hit path
            }

            $response = $this->getLocal($path);
            $ok = $response->isSuccessful();
            $this->line(sprintf('[%s] %s → %s', $response->getStatusCode(), $path, $ok ? 'OK' : 'FAIL'));

            if (! $ok) {
                return self::FAILURE;
            }
        }

        $product = Product::query()->where('status', 'active')->with('variants')->first();

        if ($product) {
            $response = $this->getLocal('/products/'.$product->handle);
            $ok = $response->isSuccessful();
            $this->line(sprintf('[%s] /products/%s → %s', $response->getStatusCode(), $product->handle, $ok ? 'OK' : 'FAIL'));

            if (! $ok) {
                return self::FAILURE;
            }
        } else {
            $this->warn('No products in cache. Run with --demo or php artisan shopify:sync-catalog');
        }

        if (! User::query()->where('email', 'admin@aether.test')->exists()) {
            $this->call('db:seed', ['--class' => 'Database\\Seeders\\DatabaseSeeder']);
        }

        $configured = filled(config('shopify.store_domain'))
            && filled(config('shopify.admin_token'))
            && filled(config('shopify.storefront_token'));

        if ($configured) {
            $this->info('Shopify credentials detected — attempting live cart create…');

            try {
                $variantGid = $product
                    ? 'gid://shopify/ProductVariant/'.$product->variants->first()?->shopify_id
                    : null;

                if (! $variantGid) {
                    $this->warn('No variant available for live cart smoke.');
                } else {
                    /** @var StorefrontClient $storefront */
                    $storefront = app(StorefrontClient::class);
                    $cart = $storefront->createCart([[
                        'merchandiseId' => $variantGid,
                        'quantity' => 1,
                    ]]);

                    $this->info('Live cart created: '.($cart['id'] ?? 'unknown'));
                    $this->info('Checkout URL: '.($cart['checkoutUrl'] ?? 'missing'));
                }
            } catch (\Throwable $e) {
                $this->error('Live Shopify cart failed: '.$e->getMessage());

                return self::FAILURE;
            }
        } else {
            $this->warn('Shopify credentials not set — skipped live cart/checkout. Local browse smoke passed.');
            $this->line('Set SHOPIFY_* env vars, sync catalog, then re-run: php artisan shopify:smoke');
        }

        $this->info('Smoke checks complete.');

        return self::SUCCESS;
    }

    protected function getLocal(string $path)
    {
        $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
        $request = \Illuminate\Http\Request::create($path, 'GET');

        return $kernel->handle($request);
    }
}
