# Aether — Laravel + Shopify headless storefront

Custom Laravel storefront with a local product cache, Shopify Storefront API cart/checkout, and Admin API sync + webhooks.

- **Shopper UI**: Inertia + React + Tailwind (`/`, collections, PDP, search, cart)
- **Admin sync UI**: Livewire at `/admin`
- **Commerce source of truth**: Shopify (checkout hosted by Shopify)

## Requirements

- PHP 8.3+
- Composer
- Node 22+ (see `.nvmrc`)
- SQLite (default) or MySQL/Postgres
- A Shopify development store + custom app

## Quick start

```bash
cd Projects/Web/laravel-shopify-store
composer install
cp .env.example .env   # if needed
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
# or non-interactive demo data:
php artisan db:seed --class=Database\\Seeders\\DemoCatalogSeeder
npm install   # requires Node 22+ (see .nvmrc)
npm run build
php artisan serve
php artisan shopify:smoke --demo
```


In another terminal (for admin “Sync now” and webhooks):

```bash
php artisan queue:work
```

- Storefront: http://localhost:8000  
- Admin: http://localhost:8000/admin  
  - Email: `admin@aether.test`  
  - Password: `password`

## Shopify store setup (new store)

1. Create a **development store** in the [Shopify Partner Dashboard](https://partners.shopify.com/).
2. In the store admin: **Settings → Apps and sales channels → Develop apps → Create an app**.
3. Configure Admin API scopes:
   - `read_products`
   - `read_product_listings`
   - `read_orders`
   - `read_inventory`
4. Configure Storefront API scopes (unauthenticated):
   - `unauthenticated_read_product_listings`
   - `unauthenticated_read_product_inventory`
   - `unauthenticated_write_checkouts` / cart write scopes exposed in your API version (enable Storefront API cart mutations)
5. Install the app on the store and copy:
   - Admin API access token → `SHOPIFY_ADMIN_TOKEN`
   - Storefront API access token → `SHOPIFY_STOREFRONT_TOKEN`
6. Set `SHOPIFY_STORE_DOMAIN` to `your-store.myshopify.com` (no protocol).
7. Set `SHOPIFY_API_VERSION` (default `2025-01`).
8. Under the app’s **Webhooks**, create subscriptions (or use Shopify CLI) pointing to:

   `https://YOUR_PUBLIC_URL/webhooks/shopify`

   Topics:
   - `products/create`
   - `products/update`
   - `products/delete`
   - `orders/paid`

   Copy the webhook signing secret → `SHOPIFY_WEBHOOK_SECRET`.

9. Sync the catalog:

```bash
php artisan shopify:sync-catalog
```

For local webhook testing, expose the app with ngrok/Cloudflare Tunnel and use that HTTPS URL.

## Environment variables

| Variable | Purpose |
|----------|---------|
| `SHOPIFY_STORE_DOMAIN` | `store.myshopify.com` |
| `SHOPIFY_API_VERSION` | Admin/Storefront API version |
| `SHOPIFY_ADMIN_TOKEN` | Admin API access token |
| `SHOPIFY_STOREFRONT_TOKEN` | Storefront API token |
| `SHOPIFY_WEBHOOK_SECRET` | HMAC secret for webhook verification |

## Architecture notes

- Products/collections are cached locally for fast browse/search.
- Cart lines are created via Storefront API; checkout redirects to Shopify’s `checkoutUrl`.
- Webhooks are HMAC-verified (`VerifyShopifyWebhook`) and processed on the queue.
- Cart JSON endpoints are rate-limited.

## Useful commands

```bash
php artisan shopify:sync-catalog
php artisan queue:work
php artisan test
npm run dev
```

## Laravel Cloud

See **[DEPLOY.md](./DEPLOY.md)** for full Laravel Cloud setup (build/deploy commands, database, managed queues, env vars, Shopify webhook URL).

Short version:

1. Push **this** project as its own GitHub repo (not nested under an unrelated remote).
2. Create an app at [cloud.laravel.com](https://cloud.laravel.com) from that repo.
3. Build: `composer install --no-dev --optimize-autoloader && npm ci && npm run build && php artisan optimize`
4. Deploy: `php artisan migrate --force`
5. Attach a database + managed queue; set `APP_KEY`, `APP_URL`, and all `SHOPIFY_*` vars.
6. Point Shopify webhooks at `https://YOUR_APP_URL/webhooks/shopify`.
