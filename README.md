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

Admin access is disabled unless both `RIHA_ADMIN_USERNAME` and `RIHA_ADMIN_PASSWORD_HASH` are set in the PHP process environment. There are no default credentials. Generate the hash with PHP `password_hash($password, PASSWORD_DEFAULT)` outside the repository; never store the plaintext password or hash in project files or Git. For a PowerShell session, set `$env:RIHA_ADMIN_USERNAME` and `$env:RIHA_ADMIN_PASSWORD_HASH` before starting PHP. The login uses `password_verify()`, rotates the session ID, and expires after 15 minutes idle or 8 hours absolute. Changing the configured username or password hash invalidates existing admin sessions on their next request. Five failed attempts in one session trigger a 60-second cooldown; configure server-level rate limiting before public deployment because session limits do not cover attempts from separate sessions. This demo login has no multi-factor authentication.

Use HTTPS in deployment; sessions use strict mode, HTTP-only cookies, and `SameSite=Lax`. Forms use per-session CSRF tokens, separately from admin authentication. Admin pages send `Cache-Control: no-store`. This JSON demo is not production-ready; do not expose it publicly without a security review and production infrastructure.

Run the core JSON checkout/cancellation check with `php tests/smoke.php`.

This project currently uses JSON files rather than the MySQL schema described in `ARCHITECTURE.md`. JSON storage is suitable only for this single-instance demonstration; it is not a substitute for a transactional database in production.

## Next.js admin and Supabase

The `web/` directory contains the Next.js administration app. It can be
deployed to Vercel with `web/` as the project root and connected to a dedicated
Supabase project using the setup in [`supabase/README.md`](./supabase/README.md).
The Supabase migrations and seed are local files only until they are applied to
that dedicated project.

The existing PHP storefront has not yet been migrated to Next.js and is not
hosted by Vercel. Do not point the new schema at a Supabase project that already
contains another application's data.
