# Ecommerce MVP — Design Spec

**Date:** 2026-08-07
**Project:** `D:\laravel-ecommerce` → `github.com/al-zami12/EDGE_Laravel_Ecommerce`
**Stack:** Laravel 11.41.3, PHP 8.4.1, SQLite (dev), Bootstrap 5 via `laravel/ui`, Vite

## Context

The repository contained only root-level config files; the application tree was
never pushed. The working copy on `D:` holds a stock Laravel 11 install with
`laravel/ui` auth scaffolding and no ecommerce domain: one model (`User`), three
framework migrations, three routes, and two generated test stubs.

"Improving" this project therefore means building the ecommerce application. The
existing auth scaffolding is kept as-is and built upon.

## Goals

Deliver a working storefront: browse a catalog, add to cart, check out, pay, and
manage products and orders as an admin. Every phase ships with tests.

## Non-goals

Explicitly out of scope for this MVP:

- Product search, reviews, ratings, wishlists
- Discount codes, coupons, tax rules
- Shipping-rate calculation (flat rate only)
- Multi-currency, internationalisation
- Guest checkout (checkout requires an account)
- Product variants (size/colour). One product = one SKU.
- Order cancellation and refunds

## Architecture

Standard Laravel MVC with a thin service layer for the two operations that carry
real invariants:

| Layer | Responsibility |
|---|---|
| Controllers | HTTP concerns only: resolve input, delegate, return a response |
| Form Requests | All validation and authorization of input shape |
| Services | `CartService`, `OrderService` — multi-step operations with invariants |
| Policies / Middleware | Authorization (`EnsureUserIsAdmin`, `ProductPolicy`) |
| Models | Eloquent relations, casts, scopes |

Controllers never contain business rules; services never touch `Request`. This
keeps the checkout logic testable without an HTTP layer.

## Data model

### `categories`
| Column | Type | Notes |
|---|---|---|
| `id` | bigint pk | |
| `name` | string | |
| `slug` | string unique | route key |
| `timestamps` | | |

### `products`
| Column | Type | Notes |
|---|---|---|
| `id` | bigint pk | |
| `category_id` | fk → categories | `cascadeOnDelete` |
| `name` | string | |
| `slug` | string unique | route key |
| `description` | text nullable | |
| `price_cents` | unsigned integer | minor units, never a float |
| `stock` | unsigned integer | default 0 |
| `image_path` | string nullable | relative to `storage/app/public` |
| `is_active` | boolean | default true; inactive products are hidden from the storefront |
| `timestamps` | | |

### `orders`
| Column | Type | Notes |
|---|---|---|
| `id` | bigint pk | |
| `user_id` | fk → users | `restrictOnDelete` |
| `status` | string | `pending`, `paid`, `failed`, `shipped`, `completed` |
| `subtotal_cents` | unsigned integer | |
| `shipping_cents` | unsigned integer | flat rate |
| `total_cents` | unsigned integer | `subtotal + shipping` |
| `shipping_name` | string | |
| `shipping_phone` | string | |
| `shipping_address` | text | |
| `shipping_city` | string | |
| `payment_ref` | string nullable | gateway transaction id |
| `timestamps` | | |

### `order_items`
| Column | Type | Notes |
|---|---|---|
| `id` | bigint pk | |
| `order_id` | fk → orders | `cascadeOnDelete` |
| `product_id` | fk → products nullable | `nullOnDelete` |
| `product_name` | string | **snapshot at purchase time** |
| `unit_price_cents` | unsigned integer | **snapshot at purchase time** |
| `quantity` | unsigned integer | |
| `line_total_cents` | unsigned integer | `unit_price × quantity` |

### `users` (modified)
Add `role` — string, default `customer`, one of `customer` \| `admin`.

### Design decisions

**Money is stored as integer minor units (`price_cents`).** PHP floats cannot
represent 0.1 exactly, so decimal arithmetic accumulates error across cart lines.
Laravel's `decimal:2` cast returns a string, which silently becomes a float on
first arithmetic operation. Integers make every total exact. Division by 100
happens only at display time, via a `price` accessor.

**Order items snapshot `product_name` and `unit_price_cents`.** An order line is
a historical record, not a live join. Storing only `product_id` means a price
change rewrites what past customers were charged, and a product deletion erases
their receipt. `product_id` is nullable with `nullOnDelete()` so the convenience
link can break without destroying the record.

## Phases

Each phase ends with a green test suite and a commit.

### Phase 0 — Environment ✅ complete

- Created `php.ini` enabling `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`,
  `fileinfo`, `curl`, `zip`, `gd`, `intl`, `pdo_mysql`.
- Switched `.env` to SQLite; MySQL settings retained, commented.
- Fixed `welcome.blade.php`, which referenced the Tailwind Vite entry
  `resources/css/app.css` after `laravel/ui` repointed Vite at
  `resources/sass/app.scss`. The homepage returned 500.
- Rebuilt assets. `php artisan test` → 2 passed.

### Phase 0.5 — Repository ✅ complete (push pending)

- Attached the repo's `.git` to the real working tree; committed all 63 source files.
- Untracked `.env`, rotated the publicly exposed `APP_KEY`, ignored the local
  SQLite database. History left intact — no force-push.

### Phase 1 — Schema and models ✅ complete

Migrations, models, factories, seeders for `Category`, `Product`, `Order`,
`OrderItem`, plus the `users.role` migration.

- `Product` gets `active()` and `inStock()` scopes and a `price` accessor.
- Factories produce realistic data; `DatabaseSeeder` creates categories,
  ~30 products, one admin, one customer.

**Tests:** relations resolve, scopes filter correctly, `price` accessor formats.

Delivered as specified, plus two things worth recording:

- `phpunit.xml` shipped with `DB_CONNECTION`/`DB_DATABASE` commented out, so the
  suite inherited `.env` and ran against the real SQLite file. The first
  `RefreshDatabase` test would have dropped the developer's data. Both are now
  set to `sqlite` / `:memory:`.
- `users.role` is deliberately **not** in `User::$fillable`. `RegisterController`
  passes request input straight to `User::create()`, so a fillable `role` would
  let anyone POST `role=admin` to the public registration route. A test asserts
  this.

Seeded accounts: `admin@example.com` and `customer@example.com`, password
`password`.

Phase 1 adds 24 tests; the full suite is 26 passing, 41 assertions.

### Phase 2 — Catalog ✅ complete

- `CatalogController`: `index` (paginated, optional `?category=` filter),
  `show` (by slug, 404 on inactive).
- Views extend `layouts/app`. `/` becomes the product listing, replacing the
  stock welcome page.
- Tailwind is removed at this point — the project carries both Tailwind and
  Bootstrap, and only Bootstrap is used.

**Tests:** listing paginates, category filter narrows results, inactive products
404 and are absent from listings.

### Phase 3 — Cart and checkout ✅ complete

**Cart is session-backed** — no `carts` table. `CartService` stores
`[product_id => quantity]` and resolves prices from the database on every read.

The cart stores **quantities only, never prices**. Prices are looked up
server-side at render *and* again at order placement, so a tampered form field
has no price to attack.

`OrderService::place()` runs in a DB transaction:
1. `lockForUpdate()` on the product rows
2. Re-read prices and stock
3. Fail if any line exceeds available stock
4. Write `Order` + `OrderItem` rows with snapshotted values
5. Decrement stock
6. Clear the cart

Checkout requires `auth`. Shipping details validated by a Form Request.

**Tests:** add/update/remove cart lines; totals correct; **a submitted price
field is ignored**; ordering beyond stock fails and writes nothing; concurrent
stock exhaustion; guests are redirected from checkout.

### Phase 4 — Admin ✅ complete

- `EnsureUserIsAdmin` middleware and `ProductPolicy`. The `users.role` column
  itself ships in Phase 1 with the rest of the schema.
- `/admin` area: product CRUD (with image upload), category CRUD, order list
  with status transitions.

**Tests:** customer receives 403 on every admin route; guest is redirected;
admin can CRUD; validation rejects bad input.

### Phase 5 — Payments (SSLCOMMERZ) ✅ complete

Gateway-agnostic seam:

```php
interface PaymentGateway {
    public function initiate(Order $order): PaymentRedirect;
    public function verify(array $payload): PaymentResult;
}
```

- `FakeGateway` — marks the order paid, no network. Bound by default in local
  and test environments. Keeps checkout fully testable offline.
- `SslcommerzGateway` — hosted-checkout redirect flow:
  1. `initiate()` POSTs to the session API, returns the gateway redirect URL
  2. Customer pays on SSLCOMMERZ
  3. Gateway POSTs to our IPN/success callback
  4. `verify()` calls the validation API with `val_id` and confirms the amount
     and currency match the order before marking it paid

**The callback is CSRF-exempt** (it comes from SSLCOMMERZ, not a browser
session), so it MUST validate server-side via the validation API. Trusting the
POST payload alone would let anyone mark any order paid.

Requires from the user: `SSLCZ_STORE_ID`, `SSLCZ_STORE_PASSWORD`, and sandbox
mode flag in `.env`. Blocked until then, but Phases 0–4 do not depend on it.

**Tests:** `FakeGateway` completes checkout; `verify()` rejects a mismatched
amount; an unverified callback does not mark an order paid.

### Phase 6 — Review ✅ complete

Run `./vendor/bin/pint`, full suite, and a manual pass over the storefront.

## Testing strategy

Feature tests against SQLite with `RefreshDatabase`. Beyond happy paths, each
phase asserts its failure modes — price tampering, stock exhaustion, unauthorized
access, unverified payment callbacks. These are the tests that matter; the happy
path is the easy half.

## Risks

| Risk | Mitigation |
|---|---|
| SSLCOMMERZ credentials unavailable | `FakeGateway` keeps checkout shippable and tested |
| SQLite/MySQL behavioural differences | Avoid raw SQL; keep MySQL config ready to verify later |
| No queue worker running | Send mail synchronously in MVP; no queued jobs |

## Outcome — 2026-09-12

All phases delivered. Suite: **140 passing, 312 assertions**, Pint clean.

Phase 6 checks performed:

- `./vendor/bin/pint` — clean (it also fixed two pre-existing files,
  `RegisterController` and `HomeController`).
- Full suite green.
- Manual pass on a seeded database: storefront listing paginates at 12,
  category filter narrows, product pages render, add-to-cart appears only for
  in-stock products, admin area reachable only by an admin, and a complete
  purchase from login through payment.

The manual pass produced one useful result. A callback submitted with an empty
amount was rejected and the order moved to `failed` — the amount check doing
its job against a malformed payload. Re-paying the failed order from the order
page succeeded, confirming the retry path. Final state of the sample order:
stock 15 → 13, subtotal 235900 + shipping 6000 = total 241900, unit price
snapshotted at 117950, `payment_ref` recorded.

### Deviations from the spec as written

- **Payment is reached from the order confirmation, not from checkout.**
  Checkout places the order and redirects to it; a "Pay now" button then starts
  the gateway session. The order is therefore durable before any gateway hop,
  and an abandoned payment leaves a retryable pending order rather than a lost
  cart.
- **`price` is entered in major units in the admin form** and converted with
  `round()` before the int cast. A bare `(int)` cast stores 1998 for 19.99.
- **`ExampleTest` now uses `RefreshDatabase`.** `/` became database-backed, and
  the stock stub shipped with the trait commented out. It is kept rather than
  deleted because it covers rendering `/` with no rows at all.

### Still outstanding

- **Push to `github.com/al-zami12/EDGE_Laravel_Ecommerce`.** Phase 0.5 was
  marked "push pending" and the commits are still local only.
- **SSLCOMMERZ credentials.** `SSLCZ_STORE_ID` and `SSLCZ_STORE_PASSWORD` are
  documented in `.env.example` but unset, so `PAYMENT_DRIVER` stays `fake`.
  `SslcommerzGateway` is implemented and tested against a faked HTTP client;
  it has never been run against the real sandbox.
