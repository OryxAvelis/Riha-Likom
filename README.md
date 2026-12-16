# Parfum — multi-page PHP demo

This is a small, server-rendered PHP storefront. Every page has its own URL and is rendered on a full page request. The product catalog, stock, orders, coupons, and settings are stored as JSON under `data/`; the `data/` and `storage/` directories must remain outside the web root.

## Requirements

- PHP 8.1 or newer.
- The PHP CLI for the built-in development server.
- No framework, Composer package, database, or external service is required.

## Run locally

From the project root:

```powershell
php -S 127.0.0.1:8000 -t public public/index.php
```

Open `http://127.0.0.1:8000/`. On Apache, enable `mod_rewrite` and use the included `public/.htaccess`. For Nginx, point the document root to `public/` and adapt `deployment/nginx.conf.example` to the installed PHP-FPM socket.

## Pages

- `/` — home
- `/products` — catalog, search, filters, and sorting
- `/product/{slug}` — product detail and variant selection
- `/category/{id}` and `/brand/{id}` — linked category/brand listings
- `/cart`, `/checkout`, `/order/confirmation/{reference}` — guest COD checkout
- `/track` and `/wishlist` — session-based order tracking and wishlist
- `/about`, `/contact`, `/information`
- `/admin`, `/admin/products`, `/admin/products/{id}`, `/admin/taxonomy`, `/admin/orders`, `/admin/inventory`, `/admin/customers`, `/admin/settings`

Product cards link to a dedicated `/product/{slug}` page. Category and brand tiles link to their own listing URLs; forms and page links use regular HTTP requests rather than hash-based SPA routing.

## Data and safety

JSON writes use a private lock and staged file replacement. Checkout rechecks stock and deducts it while holding that lock, so concurrent requests cannot buy the same final unit. Carts do not reserve inventory. Orders retain product and variant snapshots. Do not edit the JSON files while the application is processing requests.

The admin routes are intentionally a local demonstration and have no login or authorization. Do not expose this version to the public Internet. Use HTTPS in deployment; sessions use strict mode, HTTP-only cookies, and `SameSite=Lax`. Forms use per-session CSRF tokens.

Run the core JSON checkout/cancellation check with `php tests/smoke.php`.

This project currently uses JSON files rather than the MySQL schema described in `ARCHITECTURE.md`. JSON storage is suitable only for this single-instance demonstration; it is not a substitute for a transactional database in production.
