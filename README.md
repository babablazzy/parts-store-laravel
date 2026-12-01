# Femi Store — Electronics Spare Parts E-commerce

A single-vendor online store for electronics spare parts (TV screens, backlight strips, power boards, mainboards, capacitors, ICs and LED drivers), built with Laravel, Blade, Tailwind CSS v4 and Alpine.js.

The project is delivered in phases (see `docs/phase1.md` … `docs/phase6.md`). **Phases 1–3 are implemented:** foundation and storefront, catalogue and admin management, and customer accounts, cart and wishlist.

## Requirements

- PHP 8.3+ with `pdo_mysql` (the `intl` extension is optional)
- Composer 2
- Node.js 20+ and npm
- MySQL 8+ (or compatible)

## Installation

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

## Environment configuration

Database (MySQL) — set in `.env`; never commit real credentials:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=femi_store
DB_USERNAME=root
DB_PASSWORD=
```

Create the database first, for example:

```sql
CREATE DATABASE femi_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Business details are read from `config/store.php`. Leave a value empty until it is confirmed — empty values are hidden on the site rather than showing invented contact details:

| Variable | Purpose |
| --- | --- |
| `STORE_NAME` | Store name (defaults to `APP_NAME`) |
| `STORE_TAGLINE` | Short tagline used in titles and the header |
| `STORE_EMAIL`, `STORE_PHONE`, `STORE_WHATSAPP` | Contact channels (header, footer, contact page) |
| `STORE_ADDRESS`, `STORE_BUSINESS_HOURS` | Shown on the contact page and footer |
| `STORE_CURRENCY` | Base currency code (`NGN`): catalogue prices, shipping rates and coupons are entered in it |
| `STORE_NGN_PER_USD` | Exchange rate used for customers outside Nigeria (naira per US dollar, e.g. `1600`) |
| `STORE_TAX_RATE`, `STORE_TAX_LABEL` | Tax percentage added at checkout (`0` = none) and its label |
| `ORDER_RESERVATION_MINUTES` | How long stock is held for an unpaid order (default 60) |
| `FLUTTERWAVE_PUBLIC_KEY`, `FLUTTERWAVE_SECRET_KEY` | Flutterwave API keys. Use `FLWPUBK_TEST-…`/`FLWSECK_TEST-…` keys for sandbox |
| `FLUTTERWAVE_SECRET_HASH` | The “secret hash” set under Flutterwave → Settings → Webhooks; webhooks without it are rejected |
| `STORE_LOW_STOCK_THRESHOLD` | Quantity at or below which a product shows “Low stock” |

### Admin account and product media

```dotenv
# Optional: owner account created by `php artisan db:seed` (password min. 12 characters)
ADMIN_NAME="Store Owner"
ADMIN_EMAIL=
ADMIN_PASSWORD=

# Product images. Leave blank to store uploads in storage/app/public (run `php artisan storage:link`).
CLOUDINARY_CLOUD_NAME=
CLOUDINARY_API_KEY=
CLOUDINARY_API_SECRET=
CLOUDINARY_FOLDER=femi-store
```

Or create the admin account at any time:

```bash
php artisan admin:create owner@example.com
```

The store has **exactly one admin** (the Super Admin), who can do everything: products and stock, orders and refunds, shipping, coupons, customers, content, reports, support chat and settings (including the exchange rate). A second admin cannot be created. To hand the admin role to another account, run `php artisan admin:create new-owner@example.com --transfer`; the previous admin becomes a regular customer account.

### Setup page (`https://your-domain/setup.php`)

For hosts without SSH, `/setup.php` runs migrations, loads data, sets the admin account (email, name, password) and clears caches from the browser. In production it also rebuilds the config, route, view and event caches. Optionally it wipes the database first.

1. Add a random secret of at least 32 characters to `.env`, for example the output of `php -r "echo bin2hex(random_bytes(24));"`:
   ```dotenv
   SETUP_TOKEN=paste-the-secret-here
   ```
2. Open `https://your-domain/setup.php`, enter the token and choose the options.
3. After a successful run the page locks itself and returns 404. Remove `SETUP_TOKEN` from `.env`. To run setup again, set a **new** token.

Safeguards:
- Without `SETUP_TOKEN` (or with one shorter than 32 characters) the page returns a plain 404.
- The token is sent in the form, never in the URL. Five wrong tokens from one IP lock it out for 15 minutes.
- A wipe requires typing the database name. On MySQL it backs up first (always in production), and a failed backup stops the wipe.
- Admin details are checked before anything changes: at least 12 characters with upper and lower case and a number, the two entries must match, and in production known-leaked passwords are refused. Leave the password empty to keep an existing admin's password; a different email hands the admin role to that account.
- The demo catalogue is refused in production because it includes a test account with a known password.
- The page uses no sessions, cookies or database cache, so it works on a brand-new server before any tables exist. Responses are `no-store` and `noindex`.

The same steps are available on the command line: `php artisan app:setup` (options: `--fresh`, `--seed=none|essentials|demo`, `--skip-admin`, `--admin-email=`, `--admin-name=`, `--force` to allow a production wipe). For scripted runs, add `--no-interaction` and pass the password in the `ADMIN_PASSWORD` environment variable.

Everyone signs in on the same page, `/login`. The admin is taken to `/admin`; customers go to their account. The old `/admin/login` address forwards to `/login`.

## Database migrations and seeders

```bash
php artisan migrate            # create tables
php artisan db:seed            # load demo catalogue (safe to re-run)
php artisan migrate:fresh --seed   # rebuild everything from scratch
```

Individual seeders: `CategorySeeder`, `BrandSeeder`, `ProductSeeder`, `ProductSpecificationSeeder`, `ProductImageSeeder` (run them in that order, e.g. `php artisan db:seed --class=BrandSeeder`). Demo data lives in `database/seeders/data/catalogue.php`. Prices, stock and part numbers in it are illustrative.

## Development server

```bash
composer run dev     # Laravel server, queue, logs and Vite together
# or separately:
php artisan serve
npm run dev
```

Production assets: `npm run build`.

## Tests and code style

```bash
php artisan test --compact
vendor/bin/pint
```

Tests run against in-memory SQLite (see `phpunit.xml`), so they do not touch the MySQL database.

## Project structure

```
app/
  Contracts/ProductSearch.php        Search interface (swap for Scout/Meilisearch later)
  Data/ProductFilters.php            Immutable search/filter criteria
  Enums/                             ProductStatus, ProductCondition, RecordStatus, StockStatus, ProductSort
  Http/Controllers/Storefront/       Home, Shop, Category, Brand, Product, Sitemap, Robots
  Http/Requests/ProductListingRequest.php   Validates listing query strings
  Models/                            Category, Brand, Product, ProductSpecification, ProductCompatibility, ProductImage
  Policies/ProductPolicy.php         Only published products are visible
  Services/Search/DatabaseProductSearch.php MySQL LIKE search implementation
  Services/Catalogue/FilterOptions.php      Filter sidebar options
  Support/Money.php                  Price formatting (no intl dependency)
  View/Composers/                    Header/footer category navigation
config/store.php                     Business details and catalogue settings
routes/
  web.php                            Loads the route files below
  storefront.php                     Public routes (Phase 1)
  customer.php                       Reserved for customer area (Phase 3)
  admin.php                          Reserved for admin dashboard (Phase 2)
resources/views/
  components/ui/                     Design-system primitives
  components/store/                  Storefront components
  components/layouts/                store, page, auth, admin layouts
  storefront/                        Page templates
  pagination/storefront.blade.php    Default pagination view
```

## Phase 1 implementation details

### Routes

| Route | Name |
| --- | --- |
| `/` | `home` |
| `/shop` (`q`, `category[]`, `brand[]`, `min_price`, `max_price`, `in_stock`, `sort`) | `shop` |
| `/category/{slug}` | `categories.show` |
| `/brand/{slug}` | `brands.show` |
| `/product/{slug}` | `products.show` |
| `/about`, `/contact`, `/faq`, `/shipping`, `/returns`, `/privacy`, `/terms` | `pages.*` |
| `/sitemap.xml` | `sitemap` |
| `/robots.txt` | `robots` (blocks all crawlers outside production) |

### Database

- `categories` — self-referencing `parent_id`, unique `slug`, `status`, `sort_order`
- `brands` — unique `slug`, `status`, `is_featured`
- `products` — `decimal(12,2)` price, unique `sku` and `slug`, indexed `mpn` and `product_type`, physical dimensions for shipping, `status`, `is_featured`
- `product_specifications` — one row per attribute (`group`, `key`, `label`, `value`, `unit`, `sort_order`), unique per product and key. New product types need no new columns; Phase 2 can link rows to product-type field definitions.
- `product_compatibilities` — manufacturer, equipment type, model, panel, chassis and board numbers, notes
- `product_images` — URL, nullable `cloudinary_public_id`, alt text, sort order

### Components

- UI: `button`, `input`, `select`, `textarea`, `checkbox`, `badge`, `card`, `modal`, `dropdown`, `alert`, `toast`, `breadcrumbs`, `pagination`, `empty-state`, `skeleton`, `search-bar`, plus `icon`
- Store: `header`, `footer`, `logo`, `product-card`, `product-grid`, `product-gallery`, `price`, `stock-status`, `spec-table`, `compatibility-table`, `product-filters`, `product-listing`, `section-heading`, `newsletter`, `coming-soon-action`

### Design system

The storefront follows a restrained, product-first style (see `docs/final.md`). Tokens live in the `@theme` block of `resources/css/app.css`:

- Colours: white, light grey surface `#F5F6F8` (`bg-surface`), hairline borders `#E3E6EB` (`border-line`), charcoal text `#20252D` (`text-ink-900`), muted text `#687385` (`text-muted`), one brand blue `#1769AA` (`brand-600`) for actions and links, and green for stock and success. `electric` and `accent` are kept as aliases of brand blue for older markup.
- Type: Inter (400–700). Radii: 6px for controls, 8px for cards. Shadows are hairline-subtle; inputs have a faint inset shadow.
- No gradients, glows, blurred shapes or decorative animation. `bg-circuit` and `text-gradient` remain only as no-ops. Reduced-motion preferences are respected globally.
- Product placeholder images in `public/images/placeholders` are neutral grey line drawings.
- The homepage hero photo is a free Unsplash image (Robin Glauser, `unsplash.com/photos/zP7X_B86xOg`) served resized from `images.unsplash.com` (about 40–85 KB). To self-host it or swap it, change `$heroPhoto` in `resources/views/storefront/home.blade.php`. `public/images/og-default.png` is the default social share image.

### SEO

Per-page titles, meta descriptions and canonical URLs; Open Graph and Twitter tags; BreadcrumbList, WebSite search and FAQPage JSON-LD; `noindex` on filtered listing URLs; dynamic `sitemap.xml` and `robots.txt`. Product structured data is planned for Phase 6.

## Phase 2 implementation details

### Admin (`/admin`)

- **Authentication**: the admin signs in on the shared `/login` page (rate limiting, session regeneration, CSRF). The `admin` middleware admits only the active admin account.
- **Permissions**: `App\Enums\Permission` cases are registered as gates; the single Super Admin (`App\Enums\AdminRole`) holds all of them, and a model guard prevents a second admin. `ProductPolicy` covers product actions.
- **Dashboard**: product, status, stock, category and brand counts, plus inventory value at **cost price** (products without a cost are listed separately, never valued at retail). Shows low-stock, recently added and recently updated products. No sales figures.
- **Products**: server-side search, filters, sorting and pagination. Create, edit, publish/unpublish, archive/restore, duplicate (as a draft with a new SKU), delete, and bulk actions.
- **Product form**: sections for general information, pricing (selling, sale and cost price), inventory, dynamic specifications, compatibility, images, shipping, warranty, SEO and publishing. All validation runs on the server.
- **Product types**: admins define types and specification fields (text, number, decimal, yes/no, select, multi-select, measurement with unit, long text) with units, groups, required flag, order, options and status. Removing a field that products use deactivates it instead.
- **Categories and brands**: CRUD, archive/restore, nested categories with circular-parent prevention, image/logo upload, SEO fields. A category or brand with products can't be deleted until its products are explicitly reassigned.
- **Inventory**: every stock change goes through `InventoryService` and writes an `inventory_movements` row (type, change, before/after, reason, user, time). The ledger has `variant_id` and a polymorphic reference reserved for future variants, orders and purchase orders.
- **CSV import/export**: template download, upload → preview (per-row errors, duplicate SKUs in the file, existing SKUs) → explicit confirm. Updating existing SKUs only happens when chosen; invalid rows must be explicitly skipped. Exports stream in chunks and escape spreadsheet formulas.
- **Audit log**: sign-ins, product, category, brand, type, stock and import actions.

### Specification storage

`product_types` → `product_type_specifications` → `product_specification_options` define fields. Values stay in the Phase 1 `product_specifications` table (now linked by `product_type_specification_id`), with label, group and unit stored alongside so the storefront is unaffected if a field is later renamed.

### Media

`App\Contracts\MediaStorage` has a Cloudinary driver (signed server-side REST calls; the secret never reaches the browser; delivery URLs use `c_limit,w_…,f_auto,q_auto` with `srcset`) and a local fallback. `product_images` stores disk, public ID/path, URL, resource type, width, height, format, bytes, alt text and order. Files are only deleted when no other image row (e.g. a duplicated product) still uses them.

### Storefront and SEO additions

- Search also matches specification values and highlights matched terms. The search box shows live suggestions (`/search/suggestions`, rate-limited).
- Sale prices are shown, filtered and sorted using the price customers actually pay. Stock status respects per-product thresholds and backorders.
- Product JSON-LD is built only from values the product actually has: SKU, MPN, brand, images, price, currency, availability and condition.
- SEO title, meta description and canonical URL overrides for products, plus SEO fields for categories and brands.
- Changing a product slug keeps the old URL working with a 301 redirect (`slug_redirects`). Unpublished, archived and unknown slugs return 404.

## Phase 3 implementation details

### Customer accounts

- `/register`, `/login`, `/logout`, `/forgot-password`, `/reset-password/{token}` and email verification (`/email/verify`). Customers use the existing `users` table (with `first_name`, `last_name`, `phone` and `pending_email` columns added). `role` is never mass assignable, so registration cannot create staff.
- Sign-in and sign-up are rate limited. Deactivated accounts are refused at sign-in and signed out by the `active` middleware. Reset links expire after 60 minutes, and reset requests never reveal whether an account exists.
- `/account` (overview with an empty orders state; no orders are invented), `/account/profile`, `/account/security` (password change) and `/account/addresses`.
- Changing an email address stores it as pending and emails a signed confirmation link to the new address. The email only changes once that link is opened.
- Emails go to the `log` mailer until Resend is configured in Phase 5 (see `storage/logs/laravel.log`).

### Address book

International addresses: ISO country codes (`config/countries.php` lists every country), a free-text region, and postal codes required and format-checked only where a country uses them. Each customer has one default shipping and one default billing address (`AddressBookService`). Deleting a default passes it to the most recently updated remaining address. `AddressPolicy` enforces ownership.

### Cart

- Stored in the database (`carts`, `cart_items`) for guests (a random token in the session) and customers. A unique `active_user_id` column guarantees one active cart per customer.
- `CartService` re-reads prices and stock on every change, rejects unpublished, archived and out-of-stock products and invalid quantities, respects backorders, and totals with bcmath. Stock is reserved when an order is placed (see Phase 4).
- Signing in or registering merges the guest cart in a transaction: matching items are combined and capped at stock, unavailable items are skipped, and the guest cart is marked `merged`, so it can't be merged twice.
- `/cart` page, header mini cart (slide-over), and cart counts in the header and mobile tab bar. Alpine (`resources/js/cart.js`) only displays the totals the server returns.
- `/checkout` is a clearly marked placeholder: no orders or payments are created.

### Wishlists

Several lists per customer with one undeletable default, no duplicate products in a list, and items kept when a product goes out of stock. Also: move to cart, and a heart toggle on product pages (guests get a sign-in prompt that returns them to the product). `WishlistPolicy` enforces ownership.

## Sign-in security

### Google sign-in

“Continue with Google” is the first option on the customer sign-in and sign-up pages (Laravel Socialite). Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, and add `{APP_URL}/auth/google/callback` as an authorised redirect URI in Google Cloud. The button is hidden until both values are set.

- Google must confirm the email address is verified. An existing account with that email is linked to Google.
- The admin account and deactivated accounts are refused (the admin signs in with email and password).
- New Google accounts are sent to `/account/complete-profile` to add a phone number and country before using the account area. Google accounts can add a password later under Account → Security.

### Security check before sign-in (production only)

When `APP_ENV=production`, every sign-in page (customer, staff, password reset, Google) and its form submissions require a Cloudflare Turnstile check at `/verify-human`. The page shows the Ray ID (Cloudflare’s `CF-Ray` when behind Cloudflare, otherwise a generated ID), the visitor’s IP, the time in UTC and the browser, plus a Refresh button. Tokens are verified server-side (action and hostname checked). A pass lasts `TURNSTILE_LIFETIME` minutes. Without `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` in production, sign-in stays locked (fails closed). Behind Cloudflare or a load balancer, set `TRUSTED_PROXIES` so the real visitor IP is used.

### Hardening

- Security headers on every page: a nonce-based Content Security Policy (no inline scripts without the nonce; `frame-ancestors 'none'`), `X-Frame-Options: DENY`, `nosniff`, a strict referrer policy, a permissions policy, and HSTS over HTTPS in production.
- Sign-in, account and admin pages are sent with `Cache-Control: no-store`.
- Every auth form has a honeypot field, and all auth endpoints are rate limited.
- Passwords: 8+ characters with upper and lower case letters and a number; in production, passwords found in data breaches are also refused. Names may only contain letters, spaces, apostrophes, dots and hyphens.
- Session cookies are `HttpOnly` and `SameSite=Lax`, and `Secure` by default in production.
- SQL injection: all queries use Eloquent or query-builder bindings, including the raw price expressions. Search input escapes `LIKE` wildcards. Tests cover injection and XSS payloads.

## Phase 4: checkout, payments and orders

### Checkout (`/checkout`)
- Guests and signed-in customers can check out. There are four steps on one page: contact, address (saved addresses for customers; billing can differ), delivery method, then review and pay. Delivery instructions and coupon codes are supported.
- Every amount comes from `CheckoutPricing` on the server, both for the live summary (`POST /checkout/quote`) and when the order is placed. Totals sent by the browser are ignored.
- Each checkout page carries a one-time `checkout_key`, so a double click or refresh never creates two orders.

### Currencies
- Nigerian delivery addresses pay in **naira**; every other country pays in **US dollars** at `STORE_NGN_PER_USD`.
- Each order stores its currency, the base currency (NGN) and the rate used.
- While browsing, prices show in the visitor's currency: the header/footer switcher first, then Cloudflare's `CF-IPCountry` header, then the customer's account country.
- Coupons, free-shipping thresholds and shipping rates are set in naira and converted for USD customers.

### Shipping (Admin → Shipping)
- Zones list their destinations, one per line: `NG` (whole country), `NG:Lagos` (one state) or `*` (everywhere else). The most specific matching zone wins.
- Each method is priced as base rate + rate per kg × parcel weight, can be free above a threshold, and is shown as an estimate.
- `ShippingSeeder` adds starter zones (Lagos, rest of Nigeria, international) with placeholder rates. Adjust them before launch.
- The `App\Contracts\ShippingRateProvider` interface lets a courier API replace the manual calculator later.

### Payments (Flutterwave)
- Customers pay on Flutterwave's hosted page (card, bank transfer, USSD), so card details never touch this server.
- After payment, the return URL (`/payments/flutterwave/callback`) only identifies the payment. The result is always verified server-to-server: status, reference, amount and currency must all match.
- The webhook is at `POST /webhooks/flutterwave` (set this URL in the Flutterwave dashboard). It is CSRF-exempt but must carry the `verif-hash` header. Each event is stored once and re-verified, and applying the same result twice does nothing.
- Failed payments keep the order and its reservation so the customer can retry from the order page.
- `App\Contracts\PaymentGateway` keeps the gateway swappable.

### Stock reservation
- Placing an order reserves stock (`products.reserved_quantity`). Shoppers can only buy the available quantity: stock minus reserved.
- Payment turns the reservation into a sale. Cancelling releases it, or returns the stock if the order was already paid.
- Every change is written to the stock ledger.
- Unpaid orders are cancelled after `ORDER_RESERVATION_MINUTES` by `orders:release-expired`. The scheduler runs it every 5 minutes, and it checks Flutterwave first in case a payment arrived. On the server, run `php artisan schedule:work` (or a cron entry for `schedule:run`).
- If a payment arrives after the order expired and the stock is still there, the order is reinstated. Otherwise it is flagged for a refund.

### Orders
- Customers: **My orders** lists their orders and opens each one, with progress, a PDF invoice/receipt, "Pay now" while unpaid and "Buy again".
- Guests: the confirmation email links to a private order page (`/orders/{number}/track/{token}`). `/orders/lookup` emails that link again; it gives the same answer whether or not the order exists.
- Admin → Orders: search and filters, allowed status changes only (each with history), internal or customer-visible notes, cancellation, and refunds through Flutterwave or recorded as manual. These actions are audit-logged.
- Order emails (`OrderUpdate`) are queued: run `php artisan queue:work`.

### Coupons (Admin → Coupons)
- Percentage or fixed discounts.
- Options: minimum order, maximum discount, start/end dates, total and per-customer limits (matched by account and email), and restriction to products or categories.
- Limits are checked again under a lock when the order is placed. Used coupons are switched off rather than deleted.

### Floating contact button
A small "Contact us" button sits at the bottom right of storefront pages, above the tab bar on phones. It offers WhatsApp, phone and email from `STORE_*` settings when they are filled in, plus the contact page. It steps aside while the product page's mobile purchase bar is showing.

## Phase 5: GIG Logistics, email and support chat

### Running it
Besides the web server, run these three processes:
- `php artisan queue:work`: emails, broadcasts and tracking jobs
- `php artisan reverb:start`: the chat WebSocket server on `REVERB_PORT`, default 8080
- `php artisan schedule:work`, or a cron entry for `schedule:run`

### Settings (Admin → Settings, super admins only)
- Covers GIG credentials, the shipping origin, the default package, blocked countries, email sender and Resend keys, support contacts, and chat on/off.
- Saved values override `.env`.
- Secrets (GIG password, Resend key, webhook secret) are encrypted with `APP_KEY`, stay encrypted in the cache, and only their last four characters are ever shown.
- "Test GIG connection" signs in and loads the station list. "Send test email" sends a message through the current mailer.

### GIG Logistics
- **Source:** built from GIG's published OpenAPI spec (`dev-thirdpartynode.theagilitysystems.com/docs`).
- **Endpoints used:**
  - Sign-in: `POST /login`, with the `access-token` header on later calls.
  - Quotes: `POST /price/v3` (domestic) and `POST /intlShipment/price` (international).
  - Bookings: `POST /capture/preshipment` (domestic) and `POST /intlShipment/create` (international).
  - Tracking: `GET /track/mobileShipment`.
  - Stations: `GET /localstations/get`.
- **Production URL:** only a development server is published, so get the live base URL from GIG.
- **Coordinates:** domestic quotes need GIG station IDs and map coordinates for both ends. The origin comes from Settings. Staff choose the destination station and paste the coordinates on the order's fulfilment panel.
- **Not yet verified:** the response payloads are untyped in the spec, so token, price, waybill and tracking fields are read defensively and anything unrecognised fails loudly. Status wording is mapped only where unambiguous. All of this needs checking against a sandbox account. The defaults for `VehicleType`, `PickUpOptions` and `ShipmentType` come from GIG's own examples (`GIG_VEHICLE_TYPE` etc.); confirm their meanings with GIG.
- **International bookings:** need two account-specific values from GIG, `LogisticsCompany` and `DeliveryType`, plus a country of origin on every product. HS codes are sent only when entered; they are never guessed.
- **Products:** have new packaging fields (parcels, fragile, handling notes) and export fields (can ship abroad, HS code, country of origin). Domestic-only products are blocked at checkout for foreign addresses.

### Fulfilment (admin order page)
- Paid orders only. Staff confirm the package weight and size, get a live GIG price (stored for 12 hours), and create the shipment.
- **Manual courier:** a parcel booked elsewhere can be recorded with its waybill instead.
- **One booking per order:** an active shipment blocks a second one.
- **Timeouts:** booking is never retried automatically. If GIG doesn't answer in time, the shipment stays "pending" until staff attach the waybill they find on GIG's dashboard, or discard the attempt.
- **Tracking:** GIG has no webhooks, so `shipments:sync-tracking` runs every 30 minutes and refreshes each due shipment every 2 hours until it is delivered, returned or 30 days old.
- **History and status:** tracking history is kept as separate events, not overwritten. Shipment status stays separate from order status.
- **Customer emails:** sent once each for shipped, out for delivery, delivered, failed delivery and returned. Customers see progress, history, the waybill and the carrier's tracking link (only when one is configured).
- **API log:** every carrier call is recorded in `shipping_provider_requests`, with credentials, tokens and personal details redacted.

### Email (Resend)
- **Setup:** set `RESEND_API_KEY`, `RESEND_FROM_EMAIL` and `MAIL_MAILER=resend` after verifying your sending domain in Resend (add the DNS records it lists).
- **Webhook:** point Resend's webhook at `POST /webhooks/resend` and set `RESEND_WEBHOOK_SECRET`. Svix signatures and timestamps are checked, and each event is processed once.
- **Queued and branded:** every customer email is queued and uses branded, mobile-friendly templates (`resources/views/vendor/mail`, `resources/views/mail`). This includes order, payment, shipping, refund, verification and password-reset emails.
- **Delivery log:** `email_messages` records each send. "Sent" only means Resend accepted it; webhooks move it to delivered, bounced or complained.
- **Duplicates:** the same order or shipment update is never emailed twice, and failed sends are retried with backoff and recorded.

### Support chat (Reverb)
- **Customers:** signed-in customers chat from **My account → Support chat**. The floating Contact button links there; guests are asked to sign in.
- **Staff:** staff with the support role use **Admin → Support inbox**. They can filter, search, assign, resolve and reopen conversations, and see unread counts, customer details and recent orders.
- **Privacy:** messages are broadcast only on private channels (`conversations.{id}`, `support.inbox`). Customers can join only their own conversations.
- **Read receipts and online status:** read receipts show as "Seen". "Support online" shows while a staff member has the inbox open.
- **Reconnects:** after a dropped connection the chat reloads missed messages, falls back to polling, and never duplicates a resent message.
- **Attachments:** JPG, PNG, WebP or PDF up to 5 MB, checked by both extension and file contents. Images go to Cloudinary (or the public disk); PDFs stay private and download only after an access check.

## Phase 6: SEO, CMS, performance, security and launch

### SEO
- **Metadata:** every public page has a title, description, canonical URL, Open Graph and X card tags. Admin → Settings → "SEO and analytics" sets the homepage title and description, the default sharing image and the Search Console verification code. Categories, brands, products, pages and articles have their own SEO fields.
- **Structured data:** Product with Offer (price, currency, availability, condition; never invented ratings), BreadcrumbList, Organization and WebSite (homepage), Article (blog), FAQPage (FAQ).
- **Compatibility pages:** `/compatible/{brand-model}` lists the parts that fit a TV model, with its panel, board and chassis numbers. A page is indexed and listed in the sitemap only when at least `SEO_COMPATIBILITY_MIN_PRODUCTS` (default 2) published products fit, so the site doesn't grow thin pages. Product pages link their model numbers to these pages.
- **Clean URLs:** changed product slugs redirect with 301. Retired (archived) products answer **410 Gone**; drafts and unknown pages show a helpful 404. Sorted, filtered and searched listings are `noindex, follow` and point their canonical at the clean URL.
- **Sitemap:** `/sitemap.xml` lists home, shop, information pages, categories, brands, products, blog and populated compatibility pages. Above 5,000 URLs it becomes an index of `/sitemaps/{section}-{n}.xml` files. It is cached until catalogue or content changes.
- **robots.txt:** in production it blocks admin, account, cart, checkout, order, payment, webhook and support paths, plus sorted, searched and filtered listings, while allowing `/build` and `/storage`. Outside production the whole site is blocked.
- **Submit to Google:** in Search Console add the https property, verify it with the code from Settings, then submit `https://your-domain/sitemap.xml` under Sitemaps.

### Search
- Every word must match one of: name, SKU, MPN, brand, category, a specification, or a compatible model / panel / board / chassis number.
- Part numbers match with dashes, spaces, dots and slashes ignored (`EAX-6720 9001` finds `EAX67209001`).
- "Best match" sorting (the default when searching) puts exact part numbers first.
- Searches are counted per term in `search_terms` (no user or IP stored; emails and phone numbers are skipped). Admin → Reports shows top searches and **searches with no results** (catalogue gaps).
- MySQL remains the search engine; `App\Contracts\ProductSearch` allows Scout/Meilisearch later.

### CMS (Admin → Pages, Admin → Blog)
- **Built-in pages:** About, Contact, FAQ, Shipping, Returns, Privacy, Terms and Warranty keep their template text until a published version is saved. Contact and FAQ keep their contact channels and questions, and show the edited text as an introduction. The Warranty page only exists once published. Custom pages live at `/pages/{slug}`.
- **Blog:** drafts, scheduling (published with a future date), categories, tags, featured image with alt text, author name, SEO fields, and "Parts mentioned" (linked products) for internal linking. Tag pages are `noindex`.
- **Safe Markdown:** content is written in Markdown with a live preview. Raw HTML is escaped and `javascript:` links are removed (`App\Support\SafeMarkdown`), which prevents stored XSS.

### Analytics
- **Setup:** set a GA4 measurement ID *or* a GTM container ID in Settings (not both, to avoid double counting). Nothing loads until the visitor accepts analytics cookies in the banner.
- **Events:** `view_item`, `view_item_list`, `search`, `add_to_cart`, `remove_from_cart`, `begin_checkout`, `add_shipping_info`, `add_payment_info`, `purchase`.
- **No double counting:** `purchase` is sent once per order (`orders.analytics_purchase_sent_at`). Events carry product ids, names, prices and quantities only; no names, emails, addresses or payment data.

### Reports (Admin → Reports)
- **Figures:** gross sales (orders whose payment was confirmed in the range), refunds (money refunded in the range) and net revenue, all in NGN using each order's stored exchange rate. Unpaid orders are never counted as revenue.
- **Also shown:** order counts, average order value, orders waiting to be dispatched, low and out-of-stock products, best-selling products, categories and brands, new customers, and search insights.
- **Date ranges and exports:** filter by date range; CSV exports of orders and product sales are protected against spreadsheet formula injection. Results are cached for 10 minutes.

### Performance
- **Caching:** navigation categories, the warranty-page flag, compatibility page lists and sitemaps are cached and cleared automatically when catalogue or CMS content changes (`App\Services\Seo\PublicContentCache`). Prices, stock and anything personal are never cached in shared keys.
- **Indexes and queries:** new indexes on compatibility model, panel and board numbers and the model slug. Related products no longer use random ordering.
- **Measured locally** (median of 5–7 runs, debug on, no OPcache, database cache store): page timings stayed in the same 200–400 ms range before and after, so no speed-up is claimed for pages. The cached sitemap dropped from about 100 ms to about 50 ms. Measure the live site with Lighthouse / PageSpeed Insights after deployment.

### Security audit (results)
- **Dependencies:** `composer audit` and `npm audit` found no known vulnerabilities.
- **Access control:**
  - Every admin page refuses guests and customers (an automated sweep tests all of them).
  - Each admin area is gated by its own permission.
  - Customers cannot reach other customers' orders, invoices, addresses, conversations or attachments.
  - Guest order links require a secret token.
  - Broadcast channels are private and authorised.
- **Injection and XSS:**
  - All queries use bindings.
  - Unescaped output is limited to SafeMarkdown and the sitemap XML header.
  - The search highlighter escapes before marking matches.
  - Uploads are checked by both extension and file contents.
- **Payments, webhooks and secrets:**
  - Payments are verified server-to-server.
  - Flutterwave, Resend and GIG secrets are encrypted at rest or kept in `.env`, and never logged.
  - Webhooks are signature-checked and processed once.
- **Sessions and headers:** sessions are HttpOnly, SameSite=Lax and Secure in production. Security headers include a nonce-based CSP, HSTS over HTTPS and `X-Frame-Options: DENY`. The CSP now also allows the Reverb WebSocket, Google Analytics (only when configured) and Flutterwave's payment page.
- **Fixed during the audit:**
  - Chrome would have blocked the checkout redirect to Flutterwave (the CSP `form-action` rule).
  - Cached navigation broke on real cache stores because Laravel refuses to unserialize objects; it is now cached as arrays.
- **Production check:** `php artisan app:check-production` reports debug mode, HTTPS, cookies, queue, mail, live keys, Turnstile, Cloudinary, the off-site backup disk, `mysqldump` and caches.

### Deployment
Run these server processes and keep them running (Supervisor, systemd or Laravel Forge daemons):

| Process | Command |
| --- | --- |
| Web | PHP-FPM behind Nginx/Apache serving `public/` over HTTPS |
| Queue worker | `php artisan queue:work --tries=3 --max-time=3600` |
| WebSockets (chat) | `php artisan reverb:start --host=127.0.0.1 --port=8080`, with Nginx proxying `wss://your-domain/app` to it |
| Scheduler | cron: `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1` |

Compression and caching: `public/.htaccess` gzips text responses and caches the content-hashed files in `public/build` for a year. On Nginx, the equivalent is `gzip on; gzip_types text/css application/javascript application/json image/svg+xml;` plus `location /build/ { expires max; add_header Cache-Control "public, immutable"; }`. Also set `expose_php = Off` in `php.ini`. Pages are about 15–20 KB gzipped.

On each deployment:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan reverb:restart
php artisan app:check-production
```

Set at least the following in production `.env`:
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES` (when behind Cloudflare or a load balancer)
- The database settings
- `QUEUE_CONNECTION=database` (or redis)
- The Flutterwave live keys and hash
- `MAIL_MAILER=resend`, `RESEND_*`
- `CLOUDINARY_*`, `TURNSTILE_*`
- `REVERB_*` and `VITE_REVERB_*` (`REVERB_HOST` = your domain, `REVERB_SCHEME=https`, `REVERB_PORT=443`, then rebuild assets)
- The `GIG_*` values
- `BACKUP_DISK`

**Shared hosting** often cannot run Reverb or a long-running queue worker. In that case:
- Set `BROADCAST_CONNECTION=log`. The support chat keeps working by polling every 15 seconds.
- Run the queue from cron instead: `php artisan queue:work --stop-when-empty` every minute.
- Redis is optional everywhere; the database cache and queue drivers work without it.

Errors go to `storage/logs` (set `LOG_CHANNEL=daily` and `LOG_LEVEL=warning`). Optionally add an error tracker such as Sentry or Flare.

### Backups and recovery
- **What:** `php artisan backup:database` writes a gzipped `mysqldump` (single transaction, so the store stays online) and a manifest of every table's row count to `storage/app/private/backups`. If `BACKUP_DISK` is set, it also copies both off-site. That covers orders, payments, customers, settings (secrets stay encrypted with `APP_KEY`) and media references. The media files themselves live in Cloudinary when configured; otherwise back up `storage/app/public` as well.
- **Keep off-site:** store the `.env` file (especially `APP_KEY`) in a password manager. Without `APP_KEY`, encrypted settings can't be read.
- **When:** daily at 02:30, kept for `BACKUP_RETENTION_DAYS` (14), always keeping at least the 3 newest.
- **Verification:** `php artisan backup:verify` runs every Sunday at 03:30. It restores the newest backup into a scratch database (`<db>_restore_check`), compares every table's row count with the manifest, then drops it. The database user needs CREATE/DROP DATABASE rights. Tested locally: 60 tables restored with matching counts.
- **Restore procedure:**
  1. Put the site in maintenance mode: `php artisan down`.
  2. Unpack the chosen backup: `gunzip -k femi_store-YYYYMMDD-HHMMSS.sql.gz`.
  3. Load it: `mysql -u USER -p DATABASE < femi_store-YYYYMMDD-HHMMSS.sql`.
  4. Check the row counts against the matching `.json` manifest.
  5. Run `php artisan migrate --force` if the code is newer than the backup.
  6. Then `php artisan optimize` and `php artisan up`.

### Not yet implemented (by design)

Live carrier quotes at checkout (checkout still shows the zone estimates, because GIG prices need map coordinates the store does not collect yet) and the newsletter are **not functional** yet. Email goes to the log until `MAIL_MAILER=resend` is set. Their buttons show a “coming soon” message instead of pretending to work. The contact form is displayed but disabled. Policy pages contain draft text that must be reviewed before launch (a notice appears in the local environment).
