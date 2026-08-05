# Deploy Aether to Laravel Cloud

This app is Laravel 13 + Inertia/React + Livewire + Shopify Admin/Storefront APIs. Laravel Cloud deploys from a **GitHub / GitLab / Bitbucket** repo (not from a nested folder inside another project).

Official docs: [Quickstart](https://laravel.com/cloud/docs/quickstart) · [Environments](https://laravel.com/cloud/docs/environments) · [Queues](https://laravel.com/cloud/docs/queues) · [CLI](https://laravel.com/cloud/docs/api/cli)

## Blockers checklist (do these first)

1. **Own Git repo for this app** — this directory must be its own repository with a remote Cloud can access (not the parent `Documents` tree / unrelated remotes).
2. **Push to GitHub** (or GitLab/Bitbucket). Example remote already intended for this project: `git@github.com:leonhail-nell/laravel-shopify-store.git`.
3. **Connect GitHub inside Laravel Cloud** — Account settings → **Source control** → connect GitHub and grant the [Laravel Cloud GitHub App](https://github.com/apps/laravel-cloud-app/installations/select_target) access to `laravel-shopify-store`. Without this, `cloud ship` / app create can fail with a non-JSON redirect (`Syntax error` in the CLI).
4. **Authenticate Cloud CLI** (optional but recommended):

```bash
# CLI binary (already installable from GitHub releases)
curl -sL -o ~/bin/cloud https://github.com/laravel/cloud-cli/releases/download/v0.5.0/cloud
chmod +x ~/bin/cloud
export PATH="$HOME/bin:$PATH"

cloud auth          # browser OAuth → writes ~/.config/cloud/config.json
# or: cloud auth:token --add
```

## Recommended Cloud settings

| Setting | Value |
|--------|--------|
| Runtime | PHP **8.3** or **8.4** (app requires `^8.3`) |
| Node (build) | **22** (see `.nvmrc` / `package.json` engines) |
| Build command | see below |
| Deploy command | `php artisan migrate --force` |
| Database | Laravel MySQL or Postgres on the environment canvas (Cloud injects `DB_*`) |
| Queue | **Managed queue** (preferred) — see below |
| Domain | Cloud hostname first, then custom domain if needed |

### Build command

```bash
composer install --no-dev --optimize-autoloader && npm ci && npm run build && php artisan optimize
```

Notes:

- Run `php artisan optimize` / config caching in **build**, not deploy ([Cloud docs](https://laravel.com/cloud/docs/environments)).
- Do **not** put `queue:restart`, `storage:link`, or `optimize:clear` in deploy commands.
- Vite assets come from `npm run build` (`public/build`).

### Deploy command

```bash
php artisan migrate --force
```

Optional one-time after first deploy (Commands tab):

```bash
php artisan db:seed --force
php artisan shopify:sync-catalog
php artisan storage:link   # only if you need public disk symlinks; prefer Object Storage for persisted files
```

## Queue workers (required for sync + webhooks)

Webhooks and catalog sync enqueue jobs (`QUEUE_CONNECTION` defaults to `database` locally).

### Preferred: Managed queue

1. Add `aws/aws-sdk-php` (already in `composer.json` for Cloud managed queues).
2. Environment canvas → **Add compute** → **Managed queue**.
3. Deploy. Cloud sets `QUEUE_CONNECTION=cloud`.
4. Confirm jobs on the environment **Queues** tab.

Requires Laravel **13.19+** (this app is on 13.24+).

### Fallback: database queue + worker process

If you skip managed queues:

1. Keep `QUEUE_CONNECTION=database` (jobs table ships with default migrations).
2. On the App (or Worker) cluster, add a background process:

```bash
php artisan queue:work --sleep=3 --tries=3 --timeout=120
```

## Environment variables

Cloud injects DB credentials when a database resource is attached. Set these yourself (Secrets or Environment variables). **Never commit `.env`.**

### App

| Variable | Notes |
|----------|--------|
| `APP_NAME` | e.g. `Aether` |
| `APP_ENV` | `production` |
| `APP_KEY` | `php artisan key:generate --show` locally, paste into Cloud |
| `APP_DEBUG` | `false` |
| `APP_URL` | **Public HTTPS URL** Cloud gives you (or custom domain). Required for correct links and Shopify webhooks. |
| `LOG_CHANNEL` / `LOG_LEVEL` | e.g. `stack` / `error` |
| `SESSION_DRIVER` | `database` (or `redis` if you attach a cache) |
| `CACHE_STORE` | `database` or `redis` |
| `QUEUE_CONNECTION` | Leave unset if using managed queue (`cloud` is injected). Else `database`. |
| `FILESYSTEM_DISK` | `local` or Cloud object storage when attached |

### Shopify (from `.env.example`)

| Variable | Purpose |
|----------|---------|
| `SHOPIFY_STORE_DOMAIN` | `your-store.myshopify.com` (no `https://`) |
| `SHOPIFY_API_VERSION` | e.g. `2025-01` |
| `SHOPIFY_ADMIN_TOKEN` | Admin API token (catalog sync / webhooks) |
| `SHOPIFY_STOREFRONT_TOKEN` | Storefront API token (carts/checkout) |
| `SHOPIFY_WEBHOOK_SECRET` | HMAC secret for `/webhooks/shopify` |

Copy values from your local `.env` into Cloud UI or:

```bash
# After cloud auth + repo:config — prefer Secrets for tokens
cloud environment:variables
```

Do not sync a full local `.env` that contains `APP_DEBUG=true` or sqlite paths without editing.

## UI deploy steps (no CLI)

1. Open [cloud.laravel.com](https://cloud.laravel.com) → **+ New application**.
2. Connect GitHub → select **this** storefront repo → create app + region.
3. Environment → General: PHP 8.4, Node 22.
4. Deployments: set **build** and **deploy** commands above.
5. Canvas: attach **MySQL/Postgres** database.
6. Canvas: add **Managed queue** (or background `queue:work`).
7. Environment variables / Secrets: set `APP_KEY`, `APP_URL`, all `SHOPIFY_*`, `APP_DEBUG=false`.
8. Click **Deploy**.
9. Copy the public URL → set `APP_URL` to that HTTPS origin → **Save & Deploy** again if needed.
10. Commands tab: `php artisan shopify:sync-catalog` (and seed admin user if you use seeders).

## CLI ship / deploy (when authenticated)

```bash
cd /path/to/laravel-shopify-store
cloud auth
cloud ship          # first time: create app, env, optional DB/queue, deploy
# later:
cloud repo:config
cloud deploy
```

## Trusted proxies / HTTPS

Laravel’s `TrustProxies` middleware already trusts all proxies when `laravel_cloud()` is true. Set `APP_URL` to the HTTPS Cloud URL so generated links and webhook configuration stay correct. This app also forces the HTTPS URL scheme in production.

## Post-deploy: Shopify webhooks

In the Shopify custom app → Webhooks, subscribe to:

- `products/create`
- `products/update`
- `products/delete`
- `orders/paid`

**Callback URL** (replace with your real `APP_URL`):

```text
https://YOUR_CLOUD_APP_URL/webhooks/shopify
```

Paste the webhook signing secret into Cloud as `SHOPIFY_WEBHOOK_SECRET`, then redeploy (or update env and redeploy) so workers verify HMAC correctly.

CSRF is already exempt for `webhooks/shopify`.

## Local readiness checks (safe)

```bash
php artisan route:list --path=webhooks
php artisan config:show shopify   # verify keys exist; do not paste tokens into chat/logs
php artisan about
# Optional if disk allows:
npm ci && npm run build
php artisan test
```

## Git remote setup (if missing)

```bash
cd /path/to/laravel-shopify-store
git init
git add .
git commit -m "Initial commit for Laravel Cloud deploy"

# Create empty GitHub repo, then:
gh auth login
gh repo create leonhail-nell/laravel-shopify-store --private --source=. --remote=origin --push
# or: git remote add origin git@github.com:YOU/laravel-shopify-store.git && git push -u origin main
```

Do **not** force-push. Do **not** commit `.env` or tokens.
