# Perfume E-Commerce Marketplace - Technical Architecture Blueprint (Version 5)

**Status:** Phase 1 - Architecture planning only
**Document version:** 5
**Target:** Morocco-first, expandable to additional countries/currencies/languages
**Store model:** Single owner; no public seller registration

## 1. Project overview and technical decisions

The project is a secure server-rendered perfume store using vanilla PHP and a modular monolith. The owner manages the catalog, stock, prices, orders, customers, discounts, and settings in a private admin area. Customers can use guest checkout or create a customer account.

### Key decisions

1. Use an MVC-oriented modular monolith with repository and service layers only where they reduce coupling.
2. Require MySQL 8.0.16+ with InnoDB, PDO, foreign keys, enforced `CHECK` constraints, transactions, and explicit indexes.
3. Use server-side calculations for prices, discounts, totals, delivery, and stock.
4. Store product and variant data once and treat bottle size/concentration as variant attributes.
5. Use a state-machine-like order status workflow.
6. Implement cash on delivery only; add online payment integrations in a later approved phase.
7. Keep secrets and private uploads outside `public/`.
8. Do not claim compliance until independent verification and testing are completed.

### Assumptions

- Initial currency is MAD.
- Morocco has one or more configurable delivery zones.
- Initial checkout does not integrate an online payment provider.
- The owner may operate in Arabic, French, and English.
- The initial deployment is a standard VPS or managed PHP/MySQL host.
- Public guest accounts are optional, but the database supports customer accounts.
- Catalog and order operations require database transactions and strict server validation.

### Missing requirements to confirm before implementation

- Delivery zones, base delivery fees, and free-delivery thresholds.
- Tax/VAT policy and invoice requirements.
- Moroccan address fields and phone format.
- Future online payment methods, only if online payments are approved later.
- Return, cancellation, and refund policy.
- Required languages and RTL support.
- Maximum allowed image dimensions/file size.
- Business support for preorders or out-of-stock waitlists.
- Email/SMS delivery provider or local delivery workflow.

## 2. Complete feature specification

### 2.1 Storefront

- Homepage with configurable hero, promotional, featured, new-arrival, and best-seller sections.
- Brand and category browsing.
- Search across name, brand, category, keywords, and SKU.
- Filters for gender, brand, category, concentration, size, price, and availability.
- Sorting by newest, price, popularity, and name.
- Product detail pages with descriptions, brand, concentration, size, price, discount, stock status, gallery, and related products.
- Guest and persistent shopping cart.
- Wishlist for authenticated customers.
- Checkout, order confirmation, and guest order tracking.
- Mobile-first navigation and responsive layouts.
- Optional structured metadata and XML sitemap.

### 2.2 Product management

- CRUD and archive behavior for products.
- Multiple product images with cover-image selection.
- Brand and category management.
- Concentration and size definitions.
- Regular and discounted prices per variant.
- Stock quantity and low-stock thresholds per variant.
- Active, featured, and new-arrival flags.
- Inventory movement history.
- Soft deletion for products and categories used by historical orders.
- Search and bulk status filtering.

### 2.3 Shopping and orders

- Server-side cart validation and quantity limits.
- Variant and inventory validation on every cart update and checkout.
- Server-calculated subtotal, discount, delivery fee, and grand total.
- Guest checkout with optional customer account creation.
- Unique, non-guessable order number.
- Historical names, descriptions, SKUs, prices, and discounts.
- Cash-on-delivery only.
- Duplicate-submission protection using checkout idempotency.
- Customer order history and guest tracking using a tracking token.
- Transactional stock deduction only after valid order creation.

### 2.4 Admin dashboard

- Sales, order, stock, and customer summaries.
- Order status, address, payment, shipment, notes, and audit history.
- Product, brand, category, size, concentration, coupon, and site-settings management.
- Inventory adjustments and movement records.
- Customer and address lookup.
- Login, security, and administrative audit events.
- TOTP setup, recovery codes, password changes, and re-authentication.
- No public admin-registration route.

## 3. Technology and architecture

### Stack

| Layer | Technology | Reason |
|---|---|---|
| Frontend | HTML5, CSS3, Vanilla JavaScript | Low bundle size and lower-end mobile compatibility |
| Server | PHP 8.3+ OOP | Mature, widely hosted, compatible with lightweight MVC |
| Database | MySQL 8.0.16+ / InnoDB | Enforced `CHECK` constraints, relational integrity, transactions |
| Database access | PDO with prepared statements | Safe parameter binding and portable database access |
| Dependencies | Composer | Controlled autoloading and vetted open-source packages |
| SSR | PHP views/templates | Reduces JavaScript complexity and improves first-load behavior |

Caching is intentionally not implemented in the initial release: no cache abstraction, cache directory, or cache backend. Measure real query and response performance first; add caching later only where profiling justifies it.

### Modular monolith

**Advantages**

- Single deployment, easier operations, lower infrastructure cost.
- Clear modules, while avoiding distributed-system complexity.
- Shared security, configuration, transactions, and observability.
- Easier to debug and maintain for a single-owner store.

**Disadvantages**

- Module boundaries require discipline.
- Scale initially through query optimization and pagination; consider caching or read replicas only after measured need.
- One deployment may expose a shared-failure domain.

### Architectural boundaries

- Controllers handle HTTP input, authorization, responses, and orchestration.
- Models represent table/domain data only; complex behavior belongs in services.
- Repositories isolate SQL and support focused unit/integration testing.
- Services enforce workflows such as checkout, inventory adjustment, and authentication.
- Validators enforce input constraints.
- Middleware authenticates, authorizes, applies CSRF checks, rate limits, and security headers.
- Views receive escaped presentation data and contain no database or security logic.

## 4. Folder structure

```text
.
├── public/
│   ├── index.php
│   ├── .htaccess
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── robots.txt
├── app/
│   ├── Controllers/
│   │   ├── Store/
│   │   └── Admin/
│   ├── Models/
│   ├── Services/
│   ├── Middleware/
│   ├── Repositories/
│   ├── Validators/
│   ├── Security/
│   ├── Views/
│   │   ├── store/
│   │   ├── auth/
│   │   ├── account/
│   │   └── admin/
│   ├── Helpers/
│   └── Exceptions/
├── config/
├── database/
│   ├── migrations/
│   └── seeders/
├── routes/
├── storage/
│   ├── logs/
│   └── uploads/
├── tests/
│   ├── unit/
│   ├── integration/
│   └── security/
├── vendor/
├── composer.json
├── composer.lock
├── phpunit.xml
└── .env.example
```

`public/` is the sole web root. Apache/Nginx must explicitly reject access to application, configuration, storage, migration, test, vendor, Git, and backup paths.

### Important files and directories

- `public/index.php`: front controller; initializes configuration and dispatches a route.
- `routes/*.php`: maps HTTP methods and paths to middleware/controller actions.
- `app/Controllers/`: handles request/response orchestration; calls validators, services, or repositories.
- `app/Models/`: domain data and small invariants; no ad hoc SQL.
- `app/Services/`: checkout, cart, pricing, inventory, auth, order, COD payment, and image workflows.
- `app/Repositories/`: parameterized SQL and result mapping.
- `app/Middleware/`: authentication, authorization, CSRF, rate limits, headers, and session checks.
- `app/Validators/`: strict scalar, array, length, format, and file validation.
- `app/Security/`: password, TOTP, CSRF, sessions, random-token, redaction, and authorization helpers.
- `app/Views/`: server-rendered HTML templates; uses a context-aware escaping helper.
- `app/Helpers/`: URL, money, date, upload, and presentation helpers.
- `config/`: database, session, mail, security, and environment configuration.
- `database/migrations/`: versioned schema changes.
- `database/seeders/`: controlled development fixtures and initial roles/settings.
- `storage/uploads/`: product images; re-encoded and non-executable.
- `storage/logs/`: rotating application and security logs.
- `tests/`: unit, integration, browser, and security verification.

## 5. Database architecture

All money fields use `DECIMAL(12,2)`. Quantities use `INT UNSIGNED`. IDs use `BIGINT UNSIGNED`. Timestamps use `DATETIME(6)`. UTF-8 is `utf8mb4_0900_ai_ci` or a compatible deployment collation.

### 5.0 Exact schema conventions

- Every table except isolated configuration/key tables uses `id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY`.
- Boolean fields use `BOOLEAN NOT NULL` and an explicit default.
- Every timestamp is UTC, with `created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)` and `updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)` unless the table is append-only.
- Foreign keys use `CONSTRAINT <table>_<column>_fk FOREIGN KEY (...) REFERENCES ... (...)`.
- Soft deletion is preferred for products, variants, categories, brands, customers, and other business records. Physical deletion is prohibited while referenced by orders or audit data.
- General referential rules:
  - `RESTRICT` and `NO ACTION`: default for historical order/payment/shipment/inventory records and parent business records.
  - `CASCADE`: only for true owned children, such as cart items and customer-owned addresses.
  - `SET NULL`: only for optional references such as `customer_id` on guest orders and `variant_id` in historical order items.
- Require MySQL 8.0.16 or newer: earlier MySQL 8.0 releases parse but do not enforce `CHECK` constraints. Application validation remains required as a second layer.
- `ENUM` values may be migrated to lookup tables if the status vocabulary becomes configurable.

The finalized migration DDL must define each constraint by name and must validate it on a fresh MySQL database before implementation begins.

### 5.0.1 Foreign-key deletion matrix

| Child table | Parent | Delete action | Reason |
|---|---|---|---|
| `products.brand_id` | `brands` | `RESTRICT` | A brand in use must be archived or reassigned |
| `product_variants.product_id` | `products` | `RESTRICT` | Variants cannot disappear without a soft-delete workflow |
| `product_variants.concentration_id` | `concentrations` | `RESTRICT` | Active variant definitions require a concentration |
| `product_variants.size_id` | `sizes` | `RESTRICT` | Active variant definitions require a size |
| `product_category` | `products`, `categories` | `CASCADE` | Junction rows belong exclusively to their parent rows |
| `product_images` | `products` | `CASCADE` | Product-owned image metadata |
| `product_images (variant_id, product_id)` | `product_variants (id, product_id)` | `RESTRICT` | Composite key prevents cross-product attachments |
| `cart_items.cart_id` | `carts` | `CASCADE` | Cart item has no identity outside the cart |
| `cart_items.variant_id` | `product_variants` | `RESTRICT` | Prevent orphaned cart data and retain stock integrity |
| `customer_addresses.customer_id` | `customers` | `CASCADE` | Addresses are customer-owned personal data |
| `orders.customer_id` | `customers` | `SET NULL` | Preserve guest/order history and allow account deletion |
| `order_items.order_id` | `orders` | `RESTRICT` | Preserve immutable purchase snapshots |
| `order_items.variant_id` | `product_variants` | `SET NULL` | Historical item snapshots remain complete |
| `order_addresses.order_id` | `orders` | `RESTRICT` | Preserve immutable order address snapshots |
| `coupon_redemptions.order_id` | `orders` | `RESTRICT` | Preserve coupon use history with the order |
| `payments.order_id` | `orders` | `RESTRICT` | Financial history cannot be cascaded away |
| `shipments.order_id` | `orders` | `RESTRICT` | Shipment history must remain auditable |
| `checkout_idempotency.order_id` | `orders` | `RESTRICT` | Preserve replay protection for retained orders |
| `inventory_movements.variant_id` | `product_variants` | `RESTRICT` | Inventory history is append-only |
| `audit_logs.admin_id` | `admin_users` | `RESTRICT` | Disable users instead of deleting audit history |
| `security_events` | all actors | `SET NULL` or no FK | Actor identity is not guaranteed to remain available |
| `customer_password_resets.customer_id` | `customers` | `CASCADE` | Reset records belong only to the customer |
| `recovery_codes.admin_id` | `admin_users` | `CASCADE` | Recovery codes belong only to the admin |

### 5.1 Core definitions

#### `admin_users`

- `id BIGINT UNSIGNED PK`
- `name VARCHAR(100) NOT NULL`
- `email VARCHAR(190) NOT NULL UNIQUE`
- `password_hash VARCHAR(255) NOT NULL`
- `totp_secret_encrypted VARBINARY(255) NULL`
- `totp_enabled_at DATETIME(6) NULL`
- `totp_last_accepted_step BIGINT UNSIGNED NULL`
- `status ENUM('active','disabled') NOT NULL`
- `last_login_at DATETIME(6) NULL`
- `password_changed_at DATETIME(6) NULL`
- `sessions_invalid_before DATETIME(6) NULL`
- `created_at`, `updated_at`

Index: `(status)`. Email is normalized and uniqueness is enforced in the database.

#### `customers`

- `id PK`
- `name VARCHAR(100) NOT NULL`
- `email VARCHAR(190) NULL UNIQUE`
- `phone VARCHAR(32) NOT NULL`
- `password_hash VARCHAR(255) NULL`
- `status ENUM('active','disabled') NOT NULL`
- `created_at`, `updated_at`

Index: `(phone)`, `(status)`.

#### `customer_addresses`

- `id PK`, `customer_id FK customers`, `label VARCHAR(50)`, `full_name`, `phone`, `country_code CHAR(2)`, `region`, `city`, `address_line1`, `address_line2 NULL`, `postal_code NULL`, `is_default BOOL`, timestamps.

Index: `(customer_id, is_default)`. Validate country code and required delivery fields.

#### `categories`

- `id PK`, `parent_id BIGINT UNSIGNED NULL FK categories`, `name`, `slug VARCHAR(191) UNIQUE`, `description TEXT`, `image_path NULL`, `position INT UNSIGNED`, `is_active BOOL`, timestamps.

Index: `(parent_id, position)`, `(is_active)`.

#### `brands`

- `id PK`, `name UNIQUE`, `slug UNIQUE`, `logo_path NULL`, `is_active BOOL`, timestamps.

#### `concentrations`

- `id PK`, `name UNIQUE`, `slug UNIQUE`, `sort_order`, timestamps.

#### `sizes`

- `id PK`, `name` (for example 50ml), `volume_ml INT UNSIGNED UNIQUE`, `sort_order`, timestamps.

#### `products`

- `id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY`
- `brand_id BIGINT UNSIGNED NOT NULL`
- `name VARCHAR(191) NOT NULL`
- `slug VARCHAR(191) NOT NULL UNIQUE`
- `sku_prefix VARCHAR(40) NULL`
- `short_description VARCHAR(500) NULL`
- `description MEDIUMTEXT NULL`
- `gender ENUM('men','women','unisex') NOT NULL`
- `is_active BOOLEAN NOT NULL DEFAULT 0`
- `is_featured BOOLEAN NOT NULL DEFAULT 0`
- `is_new BOOLEAN NOT NULL DEFAULT 0`
- `published_at DATETIME(6) NULL`
- `created_at DATETIME(6) NOT NULL`
- `updated_at DATETIME(6) NOT NULL`
- `deleted_at DATETIME(6) NULL`

Foreign key: `brand_id -> brands(id) ON UPDATE CASCADE ON DELETE RESTRICT`.

Indexes: `(brand_id, is_active)`, `(gender, is_active)`, `(published_at)`, `(is_featured)`, `(deleted_at)`. Full-text search may be added only after query profiling.

Concentration is intentionally omitted from `products`. It belongs to `product_variants`, because the same fragrance may have Eau de Parfum and Eau de Toilette variants. Add a unique `UNIQUE(product_id, concentration_id, size_id)` constraint instead of the earlier size-only uniqueness.

#### `product_variants`

- `id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY`
- `product_id BIGINT UNSIGNED NOT NULL`
- `concentration_id BIGINT UNSIGNED NOT NULL`
- `size_id BIGINT UNSIGNED NOT NULL`
- `sku VARCHAR(100) NOT NULL UNIQUE`
- `barcode VARCHAR(100) NULL UNIQUE`
- `regular_price DECIMAL(12,2) UNSIGNED NOT NULL`
- `sale_price DECIMAL(12,2) UNSIGNED NULL`
- `stock_quantity INT UNSIGNED NOT NULL DEFAULT 0`
- `low_stock_threshold INT UNSIGNED NOT NULL DEFAULT 5`
- `is_active BOOLEAN NOT NULL DEFAULT 1`
- timestamps

Foreign keys:
- `product_id -> products(id) ON UPDATE CASCADE ON DELETE RESTRICT`
- `concentration_id -> concentrations(id) ON UPDATE CASCADE ON DELETE RESTRICT`
- `size_id -> sizes(id) ON UPDATE CASCADE ON DELETE RESTRICT`

Constraints: `UNIQUE(product_id, concentration_id, size_id)`, `CHECK(stock_quantity >= 0)`, and `CHECK(sale_price IS NULL OR (sale_price >= 0 AND sale_price < regular_price))`.
An additional composite unique key `(id, product_id)` exists on `product_variants` solely to support the composite image relationship below.

The invariant for available stock is `stock_quantity`. No separate reservation quantity or reservation table is used. A cart does not hold inventory. Each variant is locked and stock is deducted only when a valid order is committed.

#### `product_images`

- `id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY`
- `product_id BIGINT UNSIGNED NOT NULL`
- `variant_id BIGINT UNSIGNED NULL`
- `path VARCHAR(255) NOT NULL`
- `alt_text VARCHAR(255) NULL`
- `position SMALLINT UNSIGNED NOT NULL DEFAULT 0`
- `is_cover BOOLEAN NOT NULL DEFAULT FALSE`
- timestamps

Foreign keys:
- `product_id -> products(id) ON UPDATE CASCADE ON DELETE CASCADE`
- Composite `(variant_id, product_id) -> product_variants(id, product_id) ON UPDATE CASCADE ON DELETE RESTRICT`

Constraints: `UNIQUE(product_id, variant_id, position)` and `CHECK(position <= 100)`. The composite foreign key is required so a variant from another product cannot be attached to this image.

#### `product_category` (many-to-many)

- `product_id BIGINT UNSIGNED NOT NULL`
- `category_id BIGINT UNSIGNED NOT NULL`
- `PRIMARY KEY(product_id, category_id)`
- `FOREIGN KEY(product_id) REFERENCES products(id) ON UPDATE CASCADE ON DELETE CASCADE`
- `FOREIGN KEY(category_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE CASCADE`

Categories are therefore not stored directly on `products`. Every storefront and catalog query joins this table; one primary category is not assumed.

#### `inventory_movements`

- `id PK`, `variant_id FK`, `actor_type ENUM('admin','system','customer')`, `actor_id BIGINT UNSIGNED NULL`, `movement_type ENUM('purchase','sale','adjustment','return','cancel')`, `quantity_delta INT NOT NULL`, `stock_after INT UNSIGNED NOT NULL`, `reference_type VARCHAR(50) NULL`, `reference_id BIGINT UNSIGNED NULL`, `note VARCHAR(500) NULL`, timestamps.

Index: `(variant_id, created_at)`, `(reference_type, reference_id)`.

Foreign key: `variant_id -> product_variants(id) ON UPDATE CASCADE ON DELETE RESTRICT`.
Append-only: no update or delete operations in normal application code.

#### `carts`

- `id PK`, `customer_id BIGINT UNSIGNED NULL UNIQUE FK`, `guest_token_hash CHAR(64) UNIQUE`, `expires_at`, timestamps.

`cart_items`: `id PK`, `cart_id FK`, `variant_id FK`, `quantity`, timestamps. Unique `(cart_id, variant_id)`. Quantities are 1-99 and are revalidated on checkout.

#### `orders`

- `id PK`
- `customer_id NULL FK`
- `order_number VARCHAR(32) UNIQUE`
- `status ENUM('pending_confirmation','confirmed','processing','shipped','delivered','cancelled','returned')`
- `confirmation_expires_at DATETIME(6) NULL`
- `currency CHAR(3) NOT NULL`
- `subtotal`, `discount_total`, `delivery_total`, `grand_total`
- `coupon_code VARCHAR(100) NULL`
- `customer_note TEXT NULL`
- `admin_note TEXT NULL`
- `guest_token_hash CHAR(64) NULL`
- timestamps

Indexes: `(customer_id, created_at)`, `(status, created_at)`, `(status, confirmation_expires_at)`, `(order_number)`.

Payment status is stored only on `payments`; `orders.status` describes fulfillment. This prevents conflicting duplicate payment state.

For cash on delivery:
- Order starts in `pending_confirmation`; no payment is collected.
- Confirmation moves the order to `confirmed`.
- The COD payment row starts in `pending_collection`, independently of confirmation.
- Collection changes it to `collected` only after delivery and cash receipt are confirmed.
- `cancelled` applies if an uncollected COD order is cancelled; `refunded` records an approved cash refund after collection and return.

Pending COD orders expire after a configurable confirmation window (default 24 hours). A scheduled worker selects expired rows with `FOR UPDATE`, rechecks `status='pending_confirmation' AND confirmation_expires_at <= UTC_TIMESTAMP(6)`, transitions the order/payment to `cancelled`, restores each deducted quantity, inserts compensating `cancel` inventory movements, and commits atomically. Confirmation and expiry race on the same locked order row; only the transaction that performs the valid state transition may change stock. Repeated worker runs are idempotent.

Every COD order must be created with a non-null `confirmation_expires_at`; this application invariant is validated at order creation. The worker selects payment rows with `status='pending_collection'`, locks a bounded batch of eligible orders (`FOR UPDATE SKIP LOCKED`), then locks affected variants in ascending ID order. It updates stock and movement history, changes the order to `cancelled`, changes the pending COD payment to `cancelled`, and writes an audit event in one transaction. If confirmation wins the order-row lock first, the worker's eligibility recheck fails. If expiry wins, confirmation cannot proceed. Alert on repeated worker failures or an overdue backlog.

#### `checkout_idempotency`

- `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
- `scope_type ENUM('customer','guest_session') NOT NULL`
- `scope_key_version SMALLINT UNSIGNED NOT NULL`
- `scope_hash CHAR(64) NOT NULL`
- `key_hash CHAR(64) NOT NULL`
- `request_hash CHAR(64) NOT NULL`
- `status ENUM('processing','completed') NOT NULL`
- `order_id BIGINT UNSIGNED NULL`
- `created_at DATETIME(6) NOT NULL`

Unique `(scope_type, scope_key_version, scope_hash, key_hash)`; unique nullable `order_id`; foreign key `order_id -> orders(id) ON UPDATE CASCADE ON DELETE RESTRICT`. Keep records at least as long as their order, preferably for the full order-retention period.

#### `order_items`

- `id PK`, `order_id FK`, `variant_id BIGINT UNSIGNED NULL FK`, `product_name`, `brand_name`, `sku`, `size`, `concentration`, `description_snapshot TEXT`, `regular_unit_price`, `unit_price`, `quantity`, `line_total`, timestamps.

Keep snapshots even if a product or variant is deleted. Index `(order_id)`, `(variant_id)`. `order_id` deletion is `RESTRICT`; orders and snapshots are never hard-deleted by application workflows.

#### `order_addresses`

- `id PK`, `order_id FK`, `address_type ENUM('shipping','billing')`, `full_name`, `phone`, `country_code`, `region`, `city`, `address_line1`, `address_line2`, `postal_code`, timestamps.

Address snapshots are immutable and their `order_id` foreign key uses `RESTRICT`; retention/deletion requests are handled by a documented privacy process without deleting the order record.

#### `payments`

- `id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY`
- `order_id BIGINT UNSIGNED NOT NULL UNIQUE`
- `status ENUM('pending_collection','collected','cancelled','refunded') NOT NULL`
- `amount DECIMAL(12,2) UNSIGNED NOT NULL`
- `currency CHAR(3) NOT NULL`
- `created_at`, `updated_at`

Foreign key: `order_id -> orders(id) ON UPDATE CASCADE ON DELETE RESTRICT`. One COD payment row exists per order. `collected` is recorded only after delivery/collection confirmation; no gateway reference, callback, webhook, or card data is stored.

#### `shipments`

- `id PK`, `order_id FK`, `carrier VARCHAR(100) NULL`, `tracking_number VARCHAR(191) NULL`, `status ENUM('pending','picked_up','in_transit','out_for_delivery','delivered','failed','returned')`, `shipped_at`, `delivered_at`, timestamps.

#### `coupons`

- `id PK`, `code VARCHAR(100) UNIQUE`, `discount_type ENUM('fixed','percentage')`, `discount_value`, `minimum_subtotal`, `usage_limit_total`, `usage_limit_per_customer`, `starts_at`, `ends_at`, `is_active`, timestamps.

Optionally use `coupon_redemptions(order_id UNIQUE, coupon_id, customer_id, redeemed_amount)`.

#### `wishlist_items`

- `customer_id`, `variant_id`, timestamps; primary key `(customer_id, variant_id)`.

#### `site_settings`

- `key VARCHAR(100) PRIMARY KEY`, `value_json JSON NOT NULL`, `updated_by BIGINT UNSIGNED NULL FK admin_users`, timestamps.

#### `login_attempts`

- `id PK`, `identity_hash CHAR(64)`, `ip_hash CHAR(64)`, `success BOOL`, `failure_reason VARCHAR(100)`, timestamps.

Index: `(identity_hash, created_at)`, `(ip_hash, created_at)`.

#### `security_events`

- `id PK`, `event_type`, `severity`, `actor_type`, `actor_id`, `ip_hash`, `user_agent_hash`, `details_json JSON`, timestamps.

#### `audit_logs`

- `id PK`, `admin_id FK`, `action`, `entity_type`, `entity_id`, `old_values_hash` or redacted JSON, `new_values_hash` or redacted JSON, `ip_hash`, timestamps.

Index: `(admin_id, created_at)`, `(entity_type, entity_id)`.

#### `customer_password_resets`

- `id PK`, `customer_id FK`, `token_hash CHAR(64) UNIQUE`, `expires_at`, `used_at`, timestamps.

#### `recovery_codes`

- `id PK`, `admin_id FK`, `code_hash CHAR(64) UNIQUE`, `used_at`, timestamps.

### 5.2 Relationships

- One brand has many products.
- One category can contain many products through `product_category` and can also be hierarchical.
- One product has many variants.
- One variant belongs to one product, one concentration, and one size.
- One customer has many addresses and orders.
- One order has many order items, addresses, and shipments, and exactly one COD payment.
- Many products may belong to many categories.
- Inventory movements belong to a variant.
- A cart has no inventory reservation relationship.

### 5.3 Stock and order lifecycle

During checkout:

1. Begin a database transaction.
2. Lock all relevant variant rows with `SELECT ... FOR UPDATE`.
3. Re-read active state, price, discount, and stock server-side.
4. Validate coupon and delivery zone.
5. Calculate totals without trusting submitted totals.
6. Insert the order and immutable item snapshots.
7. Atomically deduct each variant using `UPDATE product_variants SET stock_quantity = stock_quantity - ? WHERE id = ? AND is_active = 1 AND stock_quantity >= ?`.
8. Insert a sale inventory movement with the resulting stock.
9. Create the payment record.
10. Clear the cart and commit.

The `SELECT ... FOR UPDATE` lock and guarded update make two concurrent checkouts unable to oversell the same final unit. If the cart contains quantities that cannot be fulfilled, reject checkout before mutation. No stock is held while the item remains in a cart.

A duplicate checkout with the same idempotency key returns the original order instead of creating or deducting again. Cancellation or return restores stock only through a compensating `cancel` or `return` inventory movement inside a transaction.

Checkout idempotency is stored in `checkout_idempotency`, not as a globally unique order field:

1. Authenticated scope is an HMAC of the customer ID; guest scope is an HMAC of the server-issued guest session token. Never trust a client-supplied scope and never store a raw guest session token.
2. HMAC the high-entropy client idempotency key and scope before storage using a versioned application secret. Enforce uniqueness on `(scope_type, scope_key_version, scope_hash, key_hash)`. On key rotation, look up the request under every retained key version before claiming it under the current version; serialize rotation and drain old workers to avoid concurrent cross-version claims.
3. Build `request_hash` as an HMAC of a canonical, validated checkout command: sorted variant IDs and quantities, normalized delivery address, coupon, currency, and payment method. Do not hash client-supplied prices or totals; keyed HMAC prevents stored hashes from becoming offline guesses of low-entropy address data.
4. Insert/claim the scoped key, create the order and stock movements, and mark the idempotency row complete in the same database transaction.
5. Same scope/key and same request hash returns the existing order. Same scope/key with a different request hash returns HTTP 409 and makes no changes.
6. A concurrent duplicate blocks on the unique key and then returns the committed result. A rolled-back checkout leaves no claim. Keep completed records while their order is retained; do not expire and reuse keys in a way that permits a replay to create a second order.
7. The `processing` row is transient inside the same transaction and must never be committed without its order. If detected, fail closed, log an operational/security event, and do not retry automatically.

## 6. ERD

```mermaid
erDiagram
    ADMIN_USERS ||--o{ AUDIT_LOGS : creates
    ADMIN_USERS ||--o{ RECOVERY_CODES : owns
    CUSTOMERS ||--o{ CUSTOMER_ADDRESSES : owns
    CUSTOMERS ||--o{ ORDERS : places
    CUSTOMERS ||--o| CARTS : owns
    CUSTOMERS ||--o{ WISHLIST_ITEMS : saves
    BRANDS ||--o{ PRODUCTS : has
    CATEGORIES ||--o{ CATEGORIES : parent_of
    PRODUCTS }o--o{ CATEGORIES : tagged_as
    PRODUCTS ||--o{ PRODUCT_VARIANTS : has
    CONCENTRATIONS ||--o{ PRODUCT_VARIANTS : defines
    SIZES ||--o{ PRODUCT_VARIANTS : sizes
    PRODUCTS ||--o{ PRODUCT_IMAGES : has
    PRODUCT_VARIANTS ||--o{ PRODUCT_IMAGES : illustrated_by
    PRODUCT_VARIANTS ||--o{ INVENTORY_MOVEMENTS : tracks
    CARTS ||--o{ CART_ITEMS : contains
    PRODUCT_VARIANTS ||--o{ CART_ITEMS : selected_as
    ORDERS ||--o{ ORDER_ITEMS : contains
    PRODUCT_VARIANTS o|--o{ ORDER_ITEMS : referenced_by
    ORDERS ||--o{ ORDER_ADDRESSES : receives
    ORDERS ||--|| PAYMENTS : has
    ORDERS ||--o{ SHIPMENTS : ships
    ORDERS }o--o| COUPONS : uses
    CUSTOMERS o|--o{ COUPON_REDEMPTIONS : redeems
    COUPONS ||--o{ COUPON_REDEMPTIONS : applied_as
```

## 7. Application architecture

```mermaid
flowchart LR
    Browser --> Public[public/index.php]
    Public --> Router
    Router --> Middleware
    Middleware --> Controller
    Controller --> Validator
    Controller --> Service
    Service --> Repository
    Repository --> MySQL[(MySQL)]
    Service --> Uploads[(Private Upload Storage)]
    Service --> Logs[(Rotating Logs)]
    Controller --> Views
    Views --> Browser
```

## 8. Security architecture and threat model

### Defense in depth

| Threat | Required controls | Residual risk |
|---|---|---|
| Stolen admin credentials | Argon2id, TOTP, rate limits, re-authentication, short sessions | User endpoint compromise |
| SQL injection | PDO prepared statements, allowlists, strict types | ORM-free code review still required |
| XSS | Context-aware output escaping, CSP, validator allowlists | Stored third-party content |
| CSRF | Per-session CSRF tokens, SameSite cookies | Token leakage; browser/session compromise |
| Session theft/fixation | Random IDs, HttpOnly/Secure/SameSite cookies, ID regeneration | Client malware or network endpoint compromise |
| Broken access control | Server middleware, ownership checks, deny-by-default | Logic defects |
| Inventory race | Transactions and row locks | Database availability |
| Price manipulation | Server-side catalog pricing | Catalog/admin misuse |
| Upload attack | MIME validation, re-encoding, dimensions, random names | Vulnerability in image library |
| Backup exposure | Encryption, least access, offline copy | Key management failures |

### Server security

- Expose only ports 80/443 and controlled SSH administration.
- Use the hosting firewall and disable password SSH authentication.
- Apply supported automatic security updates where operationally safe.
- Use a non-privileged application OS account.
- Set application and logs to owner-write, web-server-read as required.
- Configure the web root as `public/` and reject dotfiles and sensitive extensions.
- Never display PHP errors or stack traces to users in production.
- Rotate logs and limit their retention.
- Give the application database account only required CRUD permissions; no file or administrative privileges.
- Restrict database network access to the application host.
- Grant the runtime account no `DELETE` permission on `orders`, `order_items`, `order_addresses`, `payments`, `shipments`, `inventory_movements`, `audit_logs`, or coupon-redemption history. Use soft deletion/anonymization where legally appropriate; reserve DDL and migrations for a separate deployment account.

### Authentication

#### Customer authentication

- Argon2id password hashing with runtime parameters tuned on deployment.
- Password reset tokens are random, stored only as hashes, expire in 30 minutes or less, and are invalidated after use.
- Session ID regenerates on login and privilege change.
- Generic login/reset responses.
- Rate-limit by identity and IP while avoiding easy account lockout.

#### Administrator authentication

- TOTP enrollment is mandatory before the first admin login.
- Every admin login requires the password and a valid TOTP code. If the authenticator is unavailable, one unused recovery code may substitute for TOTP exactly once.
- A recovery-code login sets a boolean `totp_reenrollment_required` in the PHP session. Middleware allows only the TOTP re-enrollment and logout routes until setup is complete; no separate recovery-session table or session type is used.
- After successful re-enrollment, replace recovery-code hashes, update `sessions_invalid_before`, destroy the current PHP session, and require a fresh password-plus-new-TOTP login.
- Store `totp_last_accepted_step BIGINT UNSIGNED NULL`. TOTP verification checks the current time step and configured adjacent steps, rejects any candidate `<= totp_last_accepted_step`, and atomically updates the column to the accepted step before session creation. Concurrent submissions of the same code must allow only one update.
- The update is conditional, for example `UPDATE admin_users SET totp_last_accepted_step = :step WHERE id = :id AND (totp_last_accepted_step IS NULL OR totp_last_accepted_step < :step)`; exactly one affected row is required before authentication succeeds.
- During initial enrollment/re-enrollment, atomically store the first verified time step to prevent that code being reused immediately for login.
- Store TOTP secret encrypted under a key outside the web root and source control.
- Issue high-entropy recovery codes, store only their hashes, consume with a conditional update, and require TOTP re-enrollment plus a fresh recovery-code set after a recovery login.
- Re-authenticate for password changes, TOTP changes, recovery-code changes, settings, and destructive operations.

### Authorization

- Central route authorization middleware.
- Deny by default.
- Assign one explicit internal administrator role initially: `super_admin`; add roles only when required.
- Never expose admin routes by URL secrecy.
- Customers can access only their own profile, addresses, wishlist, and orders.
- Guest order access requires an unpredictable tracking token and then only approved fields.
- Validate object ownership for every order/address/customer operation.

### PHP security

- Strict types and server-side type/length/format validation.
- PDO `ATTR_EMULATE_PREPARES=false` where supported.
- Parameterized SQL only.
- Escaping using separate HTML, attribute, URL, and JavaScript helpers.
- CSRF token on every session-changing request.
- POST/redirect/GET where appropriate.
- Allowlist route parameters and mass-assign only explicit fields.
- Canonicalize and validate paths; never join uploads directly from user input.
- Use PHP `password_hash/password_verify`.
- Catch exceptions and record sanitized logs.

### HTTP security

Recommended production headers:

```text
Content-Security-Policy: default-src 'self'; base-uri 'self'; frame-ancestors 'none'; object-src 'none'
Strict-Transport-Security: max-age=31536000; includeSubDomains
X-Content-Type-Options: nosniff
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()
Cross-Origin-Opener-Policy: same-origin
```

Enable HSTS only after HTTPS is working on the domain and all subdomains. CSP can start with report-only or a narrow policy during development and become enforcing after asset inventory. `X-Frame-Options: DENY` may supplement CSP for older clients.

### Session configuration

- Use PHP's built-in session API with `session.use_strict_mode=1`, `session.use_only_cookies=1`, `session.use_trans_sid=0`, `session.cookie_secure=1`, `session.cookie_httponly=1`, and `session.cookie_samesite=Lax`.
- Store PHP session files outside `public/` with restrictive OS permissions.
- Regenerate the session ID after login, successful TOTP/recovery verification, and privilege changes; never accept a session ID from a URL.
- Store `authenticated_at` and `last_activity_at` in session data. Enforce an idle timeout (30 minutes) and absolute lifetime (12 hours) on every authenticated request.
- On logout, clear session data, expire the cookie with the same attributes, and call `session_destroy()`.
- On password or TOTP/recovery changes, set `admin_users.sessions_invalid_before = UTC_TIMESTAMP(6)` and require a new login. Middleware compares the session's `authenticated_at` to this timestamp so other active PHP sessions are rejected at their next request.
- This design intentionally omits per-device session listings and individual remote-session revocation; those can be added later if required.

### Upload security

- Limit by total image count and individual size.
- Restrict formats to JPEG and PNG initially; add WebP only with tested libraries.
- Detect actual MIME from content, not extension or client MIME.
- Decode and re-encode; reject decompression bombs and dimensions above policy.
- Generate random filenames and store only generated paths.
- Remove EXIF metadata by re-encoding.
- Store uploads outside `public/`; serve through a dedicated signed or validated route if protection is required.
- Add Apache/Nginx rules preventing PHP, CGI, and script execution in upload directories.

### Sensitive data

- Hash passwords and reset/recovery codes.
- Never store card data or raw CVV.
- Encrypt TOTP secrets if data at rest requires it and keep keys outside public/application VCS content.
- Avoid collecting unneeded data.
- Mask phone/address values in logs and audit details.
- Never log bearer credentials, cookies, CSRF tokens, or raw request bodies.

### Logging and monitoring

Log login attempts, admin authorization failures, password/TOTP changes, order creation/cancellation, stock adjustments, settings changes, upload rejections, and security events. Log with UTC timestamps and stable event codes. Hash IPs and user-agent values where possible. Apply daily/weekly rotation, size limits, retention limits, and permission restrictions.

## 9. Authentication and authorization flow

```mermaid
sequenceDiagram
    participant U as User
    participant A as Application
    participant DB as MySQL
    U->>A: Submit credentials
    A->>A: Validate input and rate limit
    A->>DB: Find user and password hash
    DB-->>A: User record
    A->>A: Verify Argon2id
    alt Admin uses TOTP
        U->>A: Submit TOTP
        A->>DB: Atomically advance last accepted time-step
        DB-->>A: Step accepted once
        A->>A: Create full admin session
    else Admin uses recovery code
        U->>A: Submit recovery code
        A->>DB: Atomically consume recovery code
        A->>A: Require TOTP re-enrollment and new recovery codes
    else Customer
        A->>A: Create customer session
    end
    A->>A: Regenerate PHP session identifier
    A->>DB: Record attempt
    A-->>U: Redirect to intended page
```

Authorization is checked at route level and again at object-operation level. An administrator can only perform the actions allowed by a centralized policy. A customer lookup must verify `customer_id` ownership before returning or modifying an address/order.

## 10. Product lifecycle and order lifecycle

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Active: Publish
    Active --> Draft: Unpublish
    Active --> Archived: Archive
    Archived --> Draft: Restore
    Draft --> [*]: Hard delete only with no references
```

```mermaid
stateDiagram-v2
    [*] --> PendingConfirmation
    PendingConfirmation --> Confirmed: Order confirmed before expiry
    PendingConfirmation --> Cancelled: Confirmation window expires; restore stock
    Confirmed --> Processing: Prepare
    Processing --> Shipped: Handoff carrier
    Shipped --> Delivered
    PendingConfirmation --> Cancelled: Cancel before confirmation
    Confirmed --> Cancelled: Cancel
    Processing --> Cancelled: Cancel
    Shipped --> Returned: Return
    Delivered --> Returned: Return
    Cancelled --> [*]
    Returned --> [*]
    Delivered --> [*]
```

Only permitted transitions are accepted by the order service. Every transition creates an audit record and changes timestamps consistently. Restocking occurs only through explicit cancellation/return workflows and inserts inventory movements.

```mermaid
stateDiagram-v2
    [*] --> PendingCollection: COD order created
    PendingCollection --> Collected: Delivery and cash collection confirmed
    PendingCollection --> Cancelled: Order cancelled or confirmation expired
    Collected --> Refunded: Accepted return and cash refund approved
    Cancelled --> [*]
    Refunded --> [*]
```

COD confirmation is an order/fulfillment transition, not proof of payment. COD collection becomes `collected` only after delivery and cash receipt confirmation; this payment state is independent of order confirmation and processing.

## 11. Payment architecture

The initial release supports cash on delivery only. The checkout creates one `payments` row with `pending_collection`; only an authorized order/delivery workflow can mark it `collected`. Customer-submitted fields never mark a payment as collected. A returned order and approved cash refund may transition `collected` to `refunded`.

There is no payment-provider abstraction, online payment integration, callback endpoint, webhook receiver, or gateway secret in this phase. Revisit the payment model and threat controls only when online payments are approved. Do not collect or store card information.

## 12. Security testing plan

Use OWASP ASVS 5.0 Level 2 as the verification target, not an assumed compliance claim.

### Test coverage

- Argon2id hashing and password-reset expiry/consumption.
- TOTP, recovery codes, session regeneration, and re-authentication.
- Route and object authorization; cross-user IDOR attempts.
- SQL injection, XSS, CSRF, and mass assignment.
- File upload extension/MIME mismatch, polyglots, oversized images, and executable filenames.
- Session fixation, cookie flags, idle/absolute expiry, logout, and global invalidation after password/TOTP changes.
- Checkout tampering, negative quantities, stale prices, duplicate submissions, and race-condition overselling.
- Coupon misuse, delivery fee manipulation, and unauthorized status changes.
- COD collection authorization and state-transition tests.
- HTTP headers and CSP behavior.
- Database least privilege and backup restoration.

### Local/open-source tools

- PHPUnit/Pest for unit and integration tests.
- OWASP ZAP for proxy and active baseline checks.
- SQLMap for controlled local SQL-injection verification only.
- Symfony VarDumper-free PHP.
- Composer Audit for known package vulnerabilities.
- Nmap and OpenVAS if access to a local test server is available.
- Trivy or Grype for container/dependency scanning if containers are introduced.
- Burp Suite Community Edition as an optional local HTTP testing proxy.
- MariaDB/MySQL test databases for transaction/race testing.
- OWASP Amass only for authorized external attack-surface discovery.

Run tests in an isolated staging environment with test credentials and no real customer data.

## 13. Backup and recovery

### Strategy

- Daily encrypted MySQL logical backups plus transaction-log or binlog recovery if the host supports it.
- Daily or after-change product-upload backups.
- Version and checksum application/configuration recovery artifacts.
- Keep one encrypted copy off-server and one offline copy.
- Protect encryption keys separately from backups.
- Retain short daily, weekly, and monthly generations under a documented policy.
- Never store unencrypted database dumps or secrets in public storage.
- Test restoration monthly or quarterly in a clean environment.

### Recovery targets

Set and document RPO and RTO before deployment. Initial recommended target is RPO <= 24 hours and RTO <= 4 hours, with closer targets for a high-volume store.

## 14. Deployment requirements

- Linux VPS or managed PHP/MySQL host.
- PHP 8.3+ with PDO MySQL and required image extension.
- MySQL 8.0.16+ with InnoDB and foreign-key checks; verify the production server version during deployment.
- Run the COD confirmation-expiry worker through a systemd timer or cron every few minutes; it must use the same transaction-safe service path as admin cancellation, emit sanitized operational logs, and alert through local logs/monitoring if successive runs fail.
- Nginx or Apache; public directory only.
- TLS 1.2+ and valid TLS certificate.
- Daily OS and package updates.
- Separate staging and production environments.
- Environment variables or protected configuration files outside web root.
- Deployment account without unnecessary shell or database privileges.
- Reverse proxy/CDN optional, not required initially.
- Health endpoint and application error monitoring.

### 14.1 Apache deployment configuration

The Apache document root must point to `public/`. `.htaccess` inside `public/` is a fallback configuration, not a substitute for server-level directory access controls.

```apache
Options -Indexes -MultiViews
DirectoryIndex index.php

RewriteEngine On
RewriteRule ^index\.php$ - [END]
RewriteRule \.php$ - [F,L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [L]

<FilesMatch "(^\.|\.env|\.bak|\.sql|\.log|\.key|composer\.(json|lock))$">
    Require all denied
</FilesMatch>

```

Server configuration should also prohibit access to the application root with:

```apache
<Directory "/absolute/path/to/Parfume">
    Require all denied
</Directory>

<Directory "/absolute/path/to/Parfume/public">
    Require all granted
</Directory>
```

Allow PHP execution only in `public/`; the upload route directory must not execute PHP or other script types.

### 14.2 Nginx deployment configuration

The Nginx root must point to `public/`, and sensitive paths must be denied explicitly before the PHP location.

```nginx
server {
    listen 443 ssl http2;
    server_name example.ma;
    root /absolute/path/to/Parfume/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/(app|config|database|routes|storage|tests|vendor)(/|$) {
        deny all;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }

    location ~* \.(?:env|bak|sql|log|key|lock)$ {
        deny all;
    }

    location = /index.php {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ \.php$ {
        deny all;
    }
}
```

Nginx should also reject PHP in the upload storage location even if the location is later proxied or renamed:

```nginx
location ~ ^/uploads/.*\.(?:php|phar|phtml|cgi|pl|py|sh)$ {
    deny all;
}
```

Deploy migrations after backup and in maintenance mode for incompatible changes. Keep migrations backward-compatible where practical.

## 15. Development roadmap

### Phase 1: Architecture and threat model

- Approve assumptions, data model, status flows, and privacy requirements.
- Confirm delivery and tax rules.

### Phase 2: Foundation

- Folder structure and front controller.
- Environment configuration and PDO.
- Routing, views, sessions, CSRF, and security headers.
- Migration and seeding infrastructure.

### Phase 3: Admin foundation

- Admin login, TOTP, recovery codes, authorization, audit, and settings.
- Brand, category, concentration, size, and product CRUD.
- Upload pipeline and variant management.

### Phase 4: Storefront

- Catalog, search, filters, sorting, product detail, and related products.
- Responsive navigation and optimized images.

### Phase 5: Cart and checkout

- Cart persistence, guest checkout, order creation, stock transaction, and order tracking.
- Coupon and delivery calculation.
- Cash-on-delivery payment flow.

### Phase 6: Operations

- Dashboard metrics, order workflow, shipment handling, inventory movements, and customer management.

### Phase 7: Hardening

- Security testing, backup restoration, rate limiting, CSP, logging, and vulnerability review.
- Performance and database-index validation.

### Phase 8: Deployment

- Staging verification, production cutover, monitoring, and rollback rehearsal.

## 16. Technical complexity and risks

### Complexity

- Medium database complexity due to variants, historical order snapshots, inventory, and coupons.
- High security complexity due to admin TOTP, checkout integrity, sessions, uploads, and backups.
- Medium localization complexity, especially Arabic RTL and Morocco-specific delivery fields.

### Main risks

| Risk | Mitigation |
|---|---|
| Overselling under concurrent checkout | `SELECT FOR UPDATE`, transaction, atomic stock invariant |
| Price or discount tampering | Server-side catalog and coupon resolution |
| Unclear delivery/tax rules | Confirm business rules before coding |
| Admin account compromise | TOTP, re-authentication, audit, revocation |
| Unsafe file upload | Re-encoding, actual MIME checks, random names, execution prevention |
| Broken schema migration | Tested migrations and database backups |
| Slow catalog with poor indexes | Pagination and query plan review |
| Feature creep | Modular monolith and agreed MVP scope |
| Security false assurance | ASVS mapping and independent local testing |

## 17. Complete DDL specification

The following complete DDL is authoritative for Version 5 and targets MySQL 8.0.16+. Migration tools must split it into ordered migrations, maintain foreign-key creation order, and validate it against the exact supported server version.

```sql
CREATE TABLE admin_users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  totp_secret_encrypted VARBINARY(255) NULL,
  totp_enabled_at DATETIME(6) NULL,
  totp_last_accepted_step BIGINT UNSIGNED NULL,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  last_login_at DATETIME(6) NULL,
  password_changed_at DATETIME(6) NULL,
  sessions_invalid_before DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_users_email (email),
  KEY idx_admin_users_status (status),
  CONSTRAINT chk_admin_totp_secret CHECK
    (totp_enabled_at IS NULL OR totp_secret_encrypted IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE customers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(32) NOT NULL,
  password_hash VARCHAR(255) NULL,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_customers_email (email),
  KEY idx_customers_phone (phone),
  KEY idx_customers_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE customer_addresses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  label VARCHAR(50) NULL,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(32) NOT NULL,
  country_code CHAR(2) NOT NULL,
  region VARCHAR(100) NOT NULL,
  city VARCHAR(100) NOT NULL,
  address_line1 VARCHAR(255) NOT NULL,
  address_line2 VARCHAR(255) NULL,
  postal_code VARCHAR(20) NULL,
  is_default BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY idx_customer_addresses_default (customer_id, is_default),
  CONSTRAINT fk_customer_addresses_customer FOREIGN KEY (customer_id)
    REFERENCES customers(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id BIGINT UNSIGNED NULL,
  name VARCHAR(191) NOT NULL,
  slug VARCHAR(191) NOT NULL,
  description TEXT NULL,
  image_path VARCHAR(255) NULL,
  position INT UNSIGNED NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  deleted_at DATETIME(6) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug (slug),
  KEY idx_categories_parent (parent_id, position),
  KEY idx_categories_active (is_active),
  CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id)
    REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE brands (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(191) NOT NULL,
  slug VARCHAR(191) NOT NULL,
  logo_path VARCHAR(255) NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  deleted_at DATETIME(6) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_brands_name (name),
  UNIQUE KEY uq_brands_slug (slug),
  KEY idx_brands_active (is_active)
) ENGINE=InnoDB;

CREATE TABLE concentrations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_concentrations_name (name),
  UNIQUE KEY uq_concentrations_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE sizes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(50) NOT NULL,
  volume_ml INT UNSIGNED NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_sizes_volume_ml (volume_ml),
  KEY idx_sizes_sort (sort_order)
) ENGINE=InnoDB;

CREATE TABLE products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(191) NOT NULL,
  slug VARCHAR(191) NOT NULL,
  sku_prefix VARCHAR(40) NULL,
  short_description VARCHAR(500) NULL,
  description MEDIUMTEXT NULL,
  gender ENUM('men','women','unisex') NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT FALSE,
  is_featured BOOLEAN NOT NULL DEFAULT FALSE,
  is_new BOOLEAN NOT NULL DEFAULT FALSE,
  published_at DATETIME(6) NULL,
  deleted_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_slug (slug),
  KEY idx_products_brand_active (brand_id, is_active),
  KEY idx_products_gender_active (gender, is_active),
  KEY idx_products_featured (is_featured),
  KEY idx_products_published (published_at),
  KEY idx_products_deleted (deleted_at),
  CONSTRAINT fk_products_brand FOREIGN KEY (brand_id)
    REFERENCES brands(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE product_variants (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id BIGINT UNSIGNED NOT NULL,
  concentration_id BIGINT UNSIGNED NOT NULL,
  size_id BIGINT UNSIGNED NOT NULL,
  sku VARCHAR(100) NOT NULL,
  barcode VARCHAR(100) NULL,
  regular_price DECIMAL(12,2) UNSIGNED NOT NULL,
  sale_price DECIMAL(12,2) UNSIGNED NULL,
  stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
  low_stock_threshold INT UNSIGNED NOT NULL DEFAULT 5,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  deleted_at DATETIME(6) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_variant_id_product (id, product_id),
  UNIQUE KEY uq_variant_sku (sku),
  UNIQUE KEY uq_variant_barcode (barcode),
  UNIQUE KEY uq_variant_combination
    (product_id, concentration_id, size_id),
  KEY idx_variant_product_active (product_id, is_active),
  KEY idx_variant_stock (is_active, stock_quantity),
  CONSTRAINT chk_variant_regular_price
    CHECK (regular_price >= 0),
  CONSTRAINT chk_variant_sale_price CHECK
    (sale_price IS NULL OR
     (sale_price >= 0 AND sale_price < regular_price)),
  CONSTRAINT fk_variant_product FOREIGN KEY (product_id)
    REFERENCES products(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_variant_concentration FOREIGN KEY (concentration_id)
    REFERENCES concentrations(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_variant_size FOREIGN KEY (size_id)
    REFERENCES sizes(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NULL,
  path VARCHAR(255) NOT NULL,
  alt_text VARCHAR(255) NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_cover BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_product_image_position
    (product_id, variant_id, position),
  CONSTRAINT chk_product_image_position CHECK (position <= 100),
  CONSTRAINT fk_product_image_product FOREIGN KEY (product_id)
    REFERENCES products(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_product_image_variant_product FOREIGN KEY
    (variant_id, product_id)
    REFERENCES product_variants(id, product_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE inventory_movements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  variant_id BIGINT UNSIGNED NOT NULL,
  actor_type ENUM('admin','system','customer') NOT NULL,
  actor_id BIGINT UNSIGNED NULL,
  movement_type ENUM('purchase','sale','adjustment','return','cancel')
    NOT NULL,
  quantity_delta INT NOT NULL,
  stock_after INT UNSIGNED NOT NULL,
  reference_type VARCHAR(50) NULL,
  reference_id BIGINT UNSIGNED NULL,
  note VARCHAR(500) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY idx_inventory_variant_created (variant_id, created_at),
  KEY idx_inventory_reference (reference_type, reference_id),
  CONSTRAINT chk_inventory_quantity_delta CHECK (quantity_delta <> 0),
  CONSTRAINT fk_inventory_variant FOREIGN KEY (variant_id)
    REFERENCES product_variants(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE product_category (
  product_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (product_id, category_id),
  KEY idx_product_category_category (category_id, product_id),
  CONSTRAINT fk_product_category_product FOREIGN KEY (product_id)
    REFERENCES products(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_product_category_category FOREIGN KEY (category_id)
    REFERENCES categories(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NULL,
  guest_token_hash CHAR(64) NULL,
  expires_at DATETIME(6) NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_carts_customer (customer_id),
  UNIQUE KEY uq_carts_guest_token (guest_token_hash),
  KEY idx_carts_expiry (expires_at),
  CONSTRAINT chk_carts_owner CHECK
    ((customer_id IS NULL) <> (guest_token_hash IS NULL)),
  CONSTRAINT fk_carts_customer FOREIGN KEY (customer_id)
    REFERENCES customers(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_cart_variant (cart_id, variant_id),
  KEY idx_cart_items_variant (variant_id),
  CONSTRAINT chk_cart_quantity CHECK (quantity BETWEEN 1 AND 99),
  CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id)
    REFERENCES carts(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_variant FOREIGN KEY (variant_id)
    REFERENCES product_variants(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NULL,
  order_number VARCHAR(32) NOT NULL,
  status ENUM('pending_confirmation','confirmed','processing','shipped',
              'delivered','cancelled','returned') NOT NULL
              DEFAULT 'pending_confirmation',
  confirmation_expires_at DATETIME(6) NULL,
  currency CHAR(3) NOT NULL,
  subtotal DECIMAL(12,2) UNSIGNED NOT NULL,
  discount_total DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  delivery_total DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  grand_total DECIMAL(12,2) UNSIGNED NOT NULL,
  coupon_code VARCHAR(100) NULL,
  customer_note TEXT NULL,
  admin_note TEXT NULL,
  guest_token_hash CHAR(64) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_number (order_number),
  KEY idx_orders_customer_created (customer_id, created_at),
  KEY idx_orders_status_created (status, created_at),
  KEY idx_orders_confirmation_expiry (status, confirmation_expires_at),
  CONSTRAINT chk_orders_totals CHECK
    (subtotal >= 0 AND discount_total >= 0
     AND discount_total <= subtotal
     AND delivery_total >= 0
     AND grand_total = subtotal - discount_total + delivery_total),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id)
    REFERENCES customers(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE checkout_idempotency (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  scope_type ENUM('customer','guest_session') NOT NULL,
  scope_key_version SMALLINT UNSIGNED NOT NULL,
  scope_hash CHAR(64) NOT NULL,
  key_hash CHAR(64) NOT NULL,
  request_hash CHAR(64) NOT NULL,
  status ENUM('processing','completed') NOT NULL DEFAULT 'processing',
  order_id BIGINT UNSIGNED NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_checkout_idempotency_scope_key
    (scope_type, scope_key_version, scope_hash, key_hash),
  UNIQUE KEY uq_checkout_idempotency_order (order_id),
  CONSTRAINT chk_checkout_idempotency_completion CHECK
    ((status = 'processing' AND order_id IS NULL) OR
     (status = 'completed' AND order_id IS NOT NULL)),
  CONSTRAINT fk_checkout_idempotency_order FOREIGN KEY (order_id)
    REFERENCES orders(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NULL,
  product_name VARCHAR(191) NOT NULL,
  brand_name VARCHAR(191) NOT NULL,
  sku VARCHAR(100) NOT NULL,
  size VARCHAR(50) NOT NULL,
  concentration VARCHAR(100) NOT NULL,
  description_snapshot MEDIUMTEXT NULL,
  regular_unit_price DECIMAL(12,2) UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) UNSIGNED NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL,
  line_total DECIMAL(12,2) UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY idx_order_items_order (order_id),
  KEY idx_order_items_variant (variant_id),
  CONSTRAINT chk_order_item_quantity CHECK (quantity BETWEEN 1 AND 99),
  CONSTRAINT chk_order_item_total CHECK
    (line_total = unit_price * quantity),
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
    REFERENCES orders(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_order_items_variant FOREIGN KEY (variant_id)
    REFERENCES product_variants(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_addresses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  address_type ENUM('shipping','billing') NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(32) NOT NULL,
  country_code CHAR(2) NOT NULL,
  region VARCHAR(100) NOT NULL,
  city VARCHAR(100) NOT NULL,
  address_line1 VARCHAR(255) NOT NULL,
  address_line2 VARCHAR(255) NULL,
  postal_code VARCHAR(20) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_order_address_type (order_id, address_type),
  CONSTRAINT fk_order_addresses_order FOREIGN KEY (order_id)
    REFERENCES orders(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending_collection','collected','cancelled','refunded')
    NOT NULL DEFAULT 'pending_collection',
  amount DECIMAL(12,2) UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_order (order_id),
  CONSTRAINT chk_payment_amount CHECK (amount >= 0),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id)
    REFERENCES orders(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE shipments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  carrier VARCHAR(100) NULL,
  tracking_number VARCHAR(191) NULL,
  status ENUM('pending','picked_up','in_transit','out_for_delivery',
              'delivered','failed','returned') NOT NULL DEFAULT 'pending',
  shipped_at DATETIME(6) NULL,
  delivered_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_shipments_tracking (carrier, tracking_number),
  KEY idx_shipments_order_status (order_id, status),
  CONSTRAINT chk_shipment_times CHECK
    (delivered_at IS NULL OR shipped_at IS NULL OR delivered_at >= shipped_at),
  CONSTRAINT fk_shipments_order FOREIGN KEY (order_id)
    REFERENCES orders(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(100) NOT NULL,
  discount_type ENUM('fixed','percentage') NOT NULL,
  discount_value DECIMAL(12,2) UNSIGNED NOT NULL,
  minimum_subtotal DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  usage_limit_total INT UNSIGNED NULL,
  usage_limit_per_customer INT UNSIGNED NULL,
  starts_at DATETIME(6) NULL,
  ends_at DATETIME(6) NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_coupons_code (code),
  KEY idx_coupons_active_dates
    (is_active, starts_at, ends_at),
  CONSTRAINT chk_coupon_value CHECK
    (discount_value > 0 AND
     (discount_type = 'fixed' OR discount_value <= 100)),
  CONSTRAINT chk_coupon_dates CHECK
    (starts_at IS NULL OR ends_at IS NULL OR ends_at >= starts_at)
) ENGINE=InnoDB;

CREATE TABLE coupon_redemptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  coupon_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  redeemed_amount DECIMAL(12,2) UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_coupon_redemption_order (order_id),
  KEY idx_coupon_redemption_customer (customer_id),
  KEY idx_coupon_redemption_coupon (coupon_id),
  CONSTRAINT fk_coupon_redemption_order FOREIGN KEY (order_id)
    REFERENCES orders(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_coupon_redemption_coupon FOREIGN KEY (coupon_id)
    REFERENCES coupons(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_coupon_redemption_customer FOREIGN KEY (customer_id)
    REFERENCES customers(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE wishlist_items (
  customer_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (customer_id, variant_id),
  KEY idx_wishlist_variant (variant_id),
  CONSTRAINT fk_wishlist_customer FOREIGN KEY (customer_id)
    REFERENCES customers(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_variant FOREIGN KEY (variant_id)
    REFERENCES product_variants(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE site_settings (
  setting_key VARCHAR(100) NOT NULL,
  value_json JSON NOT NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
    ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (setting_key),
  CONSTRAINT fk_site_settings_admin FOREIGN KEY (updated_by)
    REFERENCES admin_users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identity_hash CHAR(64) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  success BOOLEAN NOT NULL,
  failure_reason VARCHAR(100) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY idx_login_attempt_identity_created
    (identity_hash, created_at),
  KEY idx_login_attempt_ip_created (ip_hash, created_at)
) ENGINE=InnoDB;

CREATE TABLE security_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_type VARCHAR(100) NOT NULL,
  severity ENUM('info','warning','critical') NOT NULL,
  actor_type ENUM('admin','customer','system','unknown') NOT NULL,
  actor_id BIGINT UNSIGNED NULL,
  ip_hash CHAR(64) NULL,
  user_agent_hash CHAR(64) NULL,
  details_json JSON NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY idx_security_event_type_created (event_type, created_at),
  KEY idx_security_event_actor (actor_type, actor_id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(100) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  old_values_json JSON NULL,
  new_values_json JSON NULL,
  ip_hash CHAR(64) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY idx_audit_admin_created (admin_id, created_at),
  KEY idx_audit_entity (entity_type, entity_id),
  CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id)
    REFERENCES admin_users(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE customer_password_resets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME(6) NOT NULL,
  used_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_customer_reset_token (token_hash),
  KEY idx_customer_reset_expiry (customer_id, expires_at),
  CONSTRAINT fk_customer_reset_customer FOREIGN KEY (customer_id)
    REFERENCES customers(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recovery_codes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id BIGINT UNSIGNED NOT NULL,
  code_hash CHAR(64) NOT NULL,
  used_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_recovery_code_hash (code_hash),
  KEY idx_recovery_admin_used (admin_id, used_at),
  CONSTRAINT fk_recovery_admin FOREIGN KEY (admin_id)
    REFERENCES admin_users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

```
## 18. Security verification checklist

OWASP ASVS 5.0 Level 2 remains the target. A checkbox here records test evidence only; it is not a compliance assertion.

| Security requirement | Implementation location | Testing method | Expected result |
|---|---|---|---|
| Argon2id password hashing | `app/Security/PasswordService.php` | Unit test and hash inspection | Unique salt, Argon2id prefix, no plaintext or legacy MD5/SHA1 |
| Mandatory admin MFA/TOTP replay protection | `app/Middleware/AdminAuthMiddleware.php`, `app/Security/TotpService.php`, `admin_users.totp_last_accepted_step` | Valid/invalid TOTP, duplicate time-step, concurrent replay, recovery flow | A time-step is accepted once; recovery code is one-use and then requires TOTP re-enrollment |
| Session regeneration | `app/Security/SessionManager.php` | Login and privilege-change integration test | Session ID changes; pre-login cookie is unusable |
| PHP session lifecycle | PHP session configuration and auth middleware | Fixation, cookie flags, idle/absolute expiry, logout, password/TOTP-change invalidation | ID rotates, expired sessions are rejected, logout destroys session, invalidated sessions fail next request |
| TOTP replay | `admin_users.totp_last_accepted_step`, `TotpService` | Submit one valid time-step twice and concurrently | First use succeeds; replay and concurrent duplicate are rejected |
| TOTP recovery | `recovery_codes`, PHP session flag and route middleware | Reuse a code and access admin routes before TOTP re-enrollment | Code works once; only re-enrollment/logout is allowed; fresh login is required |
| Route authorization | Route middleware and policies | Cross-role route matrix | Every admin route denies non-admin and missing role |
| Object ownership | Order/address controllers, repositories | Cross-customer ID requests | No unauthorized record is read or mutated |
| SQL injection | PDO repositories | ZAP and SQLMap against local staging | All payloads remain bound parameters; no data disclosure |
| Stored/reflected XSS | Escaping helpers and CSP | ZAP, manual payload review | No payload executes in HTML, attributes, URLs, or JavaScript |
| CSRF | CSRF middleware | Replay and missing/forged-token tests | State-changing request fails before mutation |
| Upload restrictions | `app/Services/ImageUploadService.php` | Polyglot, executable, mismatch-MIME and size tests | Only re-encoded permitted images are stored |
| Upload execution prevention | Web-server configuration and storage permissions | Request known upload files with script extensions | PHP/script execution is denied |
| Session fixation/hijacking | Secure PHP session configuration | ID fixation and cross-browser cookie tests | A supplied/fixed ID cannot authenticate; PHP rotates IDs after authentication |
| PHP session invalidation | `sessions_invalid_before` and auth middleware | Change password/TOTP while a second session is active | Other sessions fail on their next request; current session is destroyed |
| Checkout integrity | `CheckoutService`, order repository | Negative quantity and client-price tests | Server calculates total and rejects invalid input |
| Overselling | Checkout transaction and variant update | Parallel concurrent orders | Total committed quantity never exceeds physical stock |
| Scoped idempotent checkout | `checkout_idempotency` | Same scope/key/same hash; different hash; same key under a different scope; concurrent retries | Same request returns same order, changed request returns 409, separate scopes remain independent, one stock deduction |
| COD pending-order expiry | Scheduled order-expiry worker | Expire COD confirmation, race expiry against confirmation, rerun worker | One cancellation, payment marked cancelled, stock restored exactly once with movement rows |
| Historical order retention | Orders repository and DB grants/FKs | Attempt hard delete of an order with items/addresses | Delete is denied; snapshots remain unchanged |
| Enforced database checks | MySQL 8.0.16+ migration/startup check | Insert invalid values violating each CHECK; test minimum server version | Invalid rows are rejected; older MySQL versions are refused |
| Database least privilege | Database account and migration role | Permission inventory and login test | App account has no file/admin DDL privileges |
| Security headers | HTTP middleware and server | ZAP/header inspection | HSTS, CSP, nosniff, referrer and frame controls are present |
| Secret/log redaction | Logger and exception handlers | Inject credentials and parse logs | No password, cookie, TOTP, card or reset token appears |
| Backup restoration | Backup script and recovery runbook | Restored staging database/upload test | Data and images restore within documented RPO/RTO |

Free verification tools include PHPUnit/Pest, OWASP ZAP, Composer Audit, OWASP ASVS requirements worksheets, Trivy/Grype for applicable containers, and SQLMap only against an authorized local test instance.

## 19. Consistency-audit findings

- Products and categories use only the `product_category` junction table.
- Concentration and size are variant attributes.
- A cart may change quantities but never reserves stock.
- Stock is deducted transactionally at order creation.
- Historical order item names, SKU, concentration, size, price, and description are snapshots.
- Order status and payment status are separate and remain explicit.
- Catalog product or variant deletion uses soft deletion or `RESTRICT`; historical order foreign keys use `SET NULL` where required.
- Admins use secure built-in PHP sessions with regeneration, idle/absolute expiry, logout, and global invalidation after password/TOTP changes.
- Customer and admin passwords use Argon2id; no payment card fields exist.

## 20. Summary of corrections

1. Removed the `products.category_id` conflict and standardized many-to-many categories.
2. Moved concentration to variants while retaining a single product record.
3. Removed reservations and `reserved_quantity`; carts no longer hold stock.
4. Defined atomic, concurrent-safe deduction during order creation.
5. Added exact SQL conventions and a foreign-key deletion matrix.
6. Defined secure PHP session lifecycle and global invalidation behavior.
7. Kept separate Apache and Nginx web-root/security configurations.
8. Added ASVS verification evidence requirements and an implementation-location checklist.

## 21. Remaining unresolved decisions

- Morocco delivery zones, fees, postal code rules, and free-delivery threshold.
- Tax/VAT, invoice, cancellation, and return accounting rules.
- Required languages and Arabic RTL completeness.
- Admin role granularity after the initial `super_admin` role.
- Production image limits and re-encoding settings.
- Hosting provider and backup/RPO/RTO targets.
- Confirmation-window policy for COD orders (24 hours is the proposed default).

## 22. Known technical risks

- Concurrent checkout remains vulnerable unless all variants are locked and stock updates are guarded.
- An overcomplex status model can permit invalid payment/order combinations.
- TOTP secret encryption can create key-management failures if keys are lost.
- A broad CSP or third-party tracking scripts can break functionality.
- Full-text search or read replicas may become needed only after measurement.
- Soft deletion and snapshot rules must be enforced in migration and repository code.

## 23. Implementation readiness checklist

- [x] Category ownership resolved through a many-to-many `product_category` table.
- [x] Concentration placed on `product_variants`, not `products`.
- [x] Stock reservation removed; atomic checkout-time deduction defined.
- [x] Foreign-key actions and exact column conventions documented.
- [x] Secure PHP session lifecycle and global invalidation after password/TOTP changes defined.
- [x] Apache and Nginx deployment rules documented separately.
- [x] TOTP replay protection, one-use recovery flow, and scoped checkout idempotency defined.
- [x] Order snapshot deletion protection and COD expiry/restocking workflow defined.
- [x] MySQL 8.0.16+ minimum specified for enforced `CHECK` constraints.
- [x] Initial payments limited to COD; no webhook or gateway flow is designed.
- [x] Sessions use PHP's built-in handler without an admin session table.
- [x] Caching abstraction and storage are deferred until profiling demonstrates a need.
- [ ] Morocco delivery zones, fees, and free-delivery rules confirmed.
- [ ] Tax/invoice policy confirmed.
- [ ] Language and RTL requirements confirmed.
- [ ] Initial image format/size policy confirmed.
- [ ] Admin role model confirmed.
- [ ] Order status and cancellation/return rules confirmed.
- [ ] RPO/RTO and backup retention confirmed.
- [ ] Hosting, PHP, MySQL, and TLS constraints confirmed.
- [ ] Architecture blueprint reviewed and explicitly approved before Phase 2.

## 24. Implementation recommendation

**Recommendation: Ready for implementation only after the unresolved decisions marked above are confirmed.**

The database, security, inventory, session, server, and verification architecture is internally consistent enough to proceed to implementation design. Delivery/tax rules, localization scope, hosting, and backup targets remain business or environment decisions rather than core architectural blockers. Preserve the Phase 1-to-Phase 2 boundary until these decisions are approved.

## 25. Version 5 correction summary

1. Apache rules now block PHP except `index.php`; Nginx uses an exact `index.php` location and denies all other PHP paths.
2. `product_images` uses a composite `(variant_id, product_id)` foreign key to `product_variants(id, product_id)`.
3. COD order confirmation and payment collection are separate states and transitions.
4. The complete DDL covers catalog, cart, order, COD payment, coupon, security, and audit tables.
5. Admin access requires password plus TOTP, with one-use recovery codes and a simple PHP-session re-enrollment flow.
6. TOTP time-step replay is prevented using `totp_last_accepted_step` and a conditional atomic update.
7. Checkout idempotency is scoped to an authenticated customer or guest session and compares a keyed canonical request hash.
8. Order items, address snapshots, and coupon redemptions cannot cascade-delete with an order; the runtime database account has no delete grants for historical tables.
9. Pending COD confirmation expires after a configurable period (24-hour default) and a transaction-safe worker cancels and restores stock once.
10. MySQL 8.0.16+ is the enforced minimum for `CHECK` constraints.
11. Caching abstractions and storage were removed from the initial implementation scope.
