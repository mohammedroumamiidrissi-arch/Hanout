<div align="center">

# 🛍️ Hanout

**A modern WhatsApp-first shop management system for local stores.**
Laravel 10 · Vue 3 · Tailwind CSS · Pinia · Vue Router · Sanctum

*Storefront → Cart → WhatsApp checkout · Admin dashboard · Offers · Multi-language (EN/FR/AR with RTL)*

</div>

---

## Table of contents

1. [Overview](#overview)
2. [Tech stack](#tech-stack)
3. [Features](#features)
4. [Prerequisites](#prerequisites)
5. [Installation](#installation)
6. [Configuration](#configuration)
7. [Running the app](#running-the-app)
8. [Project structure](#project-structure)
9. [API reference](#api-reference)
10. [Security](#security)
11. [Production deployment](#production-deployment)
12. [Troubleshooting](#troubleshooting)
13. [License](#license)

---

## Overview

**Hanout** is a full-stack e-commerce platform purpose-built for small local shops that take orders through WhatsApp. Customers browse a polished storefront, fill a cart, then send their order as a formatted WhatsApp message in one tap. Shop owners get a complete admin panel with inventory, offers/promotions, low-stock alerts, business analytics, and a remote kill-switch.

It's built mobile-first, supports English, French and Arabic (with proper RTL), and ships with security hardening out of the box (rate-limited login, hidden admin URL, CORS lock-down, security headers).

## Tech stack

| Layer | Technology | Exact version |
|---|---|---|
| **Backend framework** | Laravel | `^10.0` |
| **PHP runtime** | PHP | `^8.1` (tested on 8.2.12) |
| **API authentication** | Laravel Sanctum | `^3.2` |
| **HTTP client (kill-switch)** | Guzzle | `^7.2` |
| **Frontend framework** | Vue.js | `3.5` |
| **Router** | Vue Router | `^4.6.4` |
| **State management** | Pinia | `^3.0.4` |
| **Build tool** | Vite | `^5.4.21` |
| **Laravel-Vite bridge** | laravel-vite-plugin | `^1.3.0` |
| **CSS framework** | Tailwind CSS | `3.4` |
| **HTTP client (frontend)** | Axios | `^1.16.0` |
| **PostCSS** | postcss | `^8.5.14` |
| **Autoprefixer** | autoprefixer | `^10.5.0` |

> ⚠️ **Pin these versions.** The combination of Vite 5 + `laravel-vite-plugin` v1 + ESM (`"type": "module"` in `package.json`) is intentional. Running `npm audit fix --force` will bump to Vite 8 and break the build with ESM-only errors. Decline that suggestion when it appears.

## Features

### Customer storefront
- 🏪 Hero section with promotional bar and trust signals
- 🔍 Live product search with debounced API calls
- 🏷️ Visual category tiles (auto-coloured gradients) with active-state filter
- 🛒 Pinia-backed cart persisted in `localStorage`
- 🎁 **Offers carousel** with auto-advance every 4.5s, snap-scroll, indicator dots, pause-on-hover/touch
- 📱 Mobile-sticky checkout bar
- 💬 WhatsApp checkout (`wa.me/<number>?text=<formatted-order>`)
- 🌐 Live language switcher (EN/FR/AR) with full RTL support and Arabic font
- ♿ Keyboard accessible, focus-ring styled, semantic HTML

### Admin panel
- 🔐 Token-based authentication via Sanctum (24-hour TTL)
- 🚦 Login rate-limiting (5 attempts/min per IP+email)
- 🕶️ Hidden configurable admin URL (e.g. `/mgmt-x7k2/login`)
- 📊 Dashboard with animated count-up KPIs, 7-day orders bar chart, top products ranking, recent orders feed
- 📦 Products CRUD with toggle, search, filter, pagination, stock badges
- 🏷️ Categories CRUD
- 🎁 **Offers/Promotions** CRUD with discount %, schedule, product bundles
- 📸 **Image uploader** (drag-drop, preview, validation 4 MB max, JPG/PNG/WEBP/GIF)
- 🔔 Low-stock notification bell (60s polling, configurable threshold)
- 📈 Business stats endpoint (today/week/month deltas, inventory value, top products 30-day, recent orders)
- 🎯 Toast notifications, animated transitions, skeleton loaders

### Security
- ✅ `CheckAppStatus` remote kill-switch middleware (1-hour cache)
- ✅ `SecurityHeaders` middleware (X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, HSTS in production)
- ✅ Image-URL whitelist (`http://` or `https://` only)
- ✅ Server-side total recomputation on checkout (prices never trusted from client)
- ✅ Strict CORS (no `*` in production)
- ✅ Mass-assignment protection via `$fillable`
- ✅ Eloquent ORM (no raw SQL → no injection)
- ✅ Generic error messages (no email enumeration)
- ✅ Failed login attempts logged

### SEO
- ✅ Dynamic `/robots.txt` (disallows API + admin path)
- ✅ Dynamic `/sitemap.xml` (homepage + every active category + every active product)
- ✅ Open Graph & Twitter Card meta tags
- ✅ Per-route `<title>` and meta description (updated by Vue Router)
- ✅ `LocalBusiness` JSON-LD schema with opening hours
- ✅ Canonical URLs
- ✅ Admin routes auto-marked `noindex, nofollow, noarchive`

## Prerequisites

| Tool | Version | Why |
|---|---|---|
| **PHP** | 8.1 or 8.2 | Backend runtime |
| **Composer** | 2.x | PHP package manager |
| **Node.js** | 18 LTS or 20 LTS | Frontend build (tested on 20.20.1) |
| **npm** | 9+ | Frontend package manager |
| **Database** | SQLite (default), MySQL 8+, or PostgreSQL 14+ | Storage |
| **Git** | any | Source control |

Required PHP extensions (usually bundled): `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_sqlite` (or your DB driver), `tokenizer`, `xml`, `curl`, `gd` or `imagick`.

Verify your versions:
```bash
php --version          # → 8.1+
composer --version     # → 2.x
node --version         # → 18+ or 20+
npm --version          # → 9+
```

## Installation

### 1. Clone the repository

```bash
git clone <repo-url> hanout-app
cd hanout-app
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Install Node dependencies

```bash
npm install
```

> ⚠️ If npm prints "3 vulnerabilities" and suggests `npm audit fix --force`, **decline**. The pinned versions are intentional — see the [Tech stack](#tech-stack) note.

### 4. Set up the environment file

```bash
# Linux/macOS:
cp .env.example .env

# Windows PowerShell:
Copy-Item .env.example .env
```

### 5. Generate the app key

```bash
php artisan key:generate
```

### 6. Configure the database

Default is SQLite (zero-config). Create the database file:

```bash
# Linux/macOS:
touch database/database.sqlite

# Windows PowerShell:
New-Item -ItemType File -Path database/database.sqlite
```

Then in `.env`:
```env
DB_CONNECTION=sqlite
# leave DB_HOST, DB_PORT, etc. commented or empty
```

For MySQL/PostgreSQL, set the standard `DB_*` variables instead.

### 7. Run migrations and seed sample data

```bash
php artisan migrate --seed
```

This creates:
- `users` (with one admin user — see [Default credentials](#default-credentials) below)
- `categories` (3 sample categories)
- `products` (9 sample products)
- `orders` (empty)
- `offers` (empty)
- `personal_access_tokens` (Sanctum)

### 8. Create the storage symlink

```bash
php artisan storage:link
```

This is required for uploaded product/category/offer images to be served publicly.

### 9. Build frontend assets

For **development** (with hot reload):
```bash
npm run dev
```

For **production** (one-time build):
```bash
npm run build
```

## Configuration

Edit `.env` to set the variables below. The first three are mandatory for a functional app; the rest are recommended for production.

### Required

| Variable | Default | Description |
|---|---|---|
| `APP_KEY` | (generated) | Set by `php artisan key:generate` |
| `APP_URL` | `http://localhost:8000` | The public URL of your app |
| `WHATSAPP_NUMBER` | _(empty)_ | Your shop's WhatsApp number, digits only, with country code. Example: `212600000000` for Morocco. Without it, customers land on WhatsApp's contact picker instead of going straight to chat. |

### Security

| Variable | Default | Description |
|---|---|---|
| `ADMIN_PATH` | `mgmt-x7k2` | Secret URL slug for the admin SPA. Set this to something unguessable in production. The legacy `/admin/login` redirects to the storefront. |
| `SESSION_SECURE_COOKIE` | `false` | Set to `true` in production (requires HTTPS). |
| `APP_STATUS_URL` | _(empty)_ | URL of a raw JSON file (e.g. GitHub) returning `{"status":"open"}` or `{"status":"lock"}`. If `lock`, every request to `/api/*` returns 503. Cached for 1 hour. |
| `APP_LOCK_MESSAGE` | `Service temporarily unavailable.` | Message returned when the app is locked. |

### Business logic

| Variable | Default | Description |
|---|---|---|
| `LOW_STOCK_THRESHOLD` | `10` | Products with `stock <= this` trigger the low-stock bell. |
| `APP_FRONTEND_URL` | _(empty)_ | If you host the SPA on a separate domain, add it here for CORS. |

### Database

| Variable | Default | Description |
|---|---|---|
| `DB_CONNECTION` | `sqlite` | One of `sqlite`, `mysql`, `pgsql`. |
| `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | _(varies)_ | Standard Laravel DB config. |

## Running the app

You need **two processes** running simultaneously in development:

### Terminal 1 — Laravel HTTP server

```bash
php artisan serve
```

You should see:
```
INFO  Server running on [http://127.0.0.1:8000].
```

### Terminal 2 — Vite dev server (hot reload)

```bash
npm run dev
```

You should see:
```
VITE v5.4.21  ready in 412 ms
➜  Local:   http://localhost:5173/
```

> ⚠️ **Vite serves only assets.** The actual app is at `http://127.0.0.1:8000`. Visiting `http://localhost:5173` directly shows Vite's welcome placeholder, not your app.

Then open in your browser:

| URL | What it serves |
|---|---|
| `http://127.0.0.1:8000` | Customer storefront |
| `http://127.0.0.1:8000/<ADMIN_PATH>/login` | Admin login (e.g. `/mgmt-x7k2/login`) |
| `http://127.0.0.1:8000/api/products` | Public products API (JSON) |
| `http://127.0.0.1:8000/robots.txt` | Dynamic robots.txt |
| `http://127.0.0.1:8000/sitemap.xml` | Dynamic sitemap |

### Default credentials

The seeder creates one admin user:

```
Email:    admin@hanout.test
Password: password
```

⚠️ **Change this immediately.** Run:

```bash
php artisan tinker
```

Then:
```php
$u = App\Models\User::where('email', 'admin@hanout.test')->first();
$u->email = 'your.real@email.com';
$u->password = Hash::make('your-strong-password-12+chars');
$u->save();
exit
```

Or as a one-liner:
```bash
php artisan tinker --execute="\$u = App\\Models\\User::where('email', 'admin@hanout.test')->first(); \$u->password = Hash::make('YourStrongPass123!'); \$u->save();"
```

## Project structure

```
hanout-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/         # Sanctum-protected admin CRUD + uploads + stats
│   │   │   │   ├── BusinessController.php       # Dashboard business stats
│   │   │   │   ├── CategoryController.php
│   │   │   │   ├── MediaController.php           # Image upload + delete
│   │   │   │   ├── NotificationController.php    # Low-stock + general stats
│   │   │   │   ├── OfferController.php
│   │   │   │   └── ProductController.php
│   │   │   ├── Api/            # Public storefront endpoints
│   │   │   │   ├── CategoryController.php
│   │   │   │   ├── OfferController.php
│   │   │   │   ├── OrderController.php           # /checkout
│   │   │   │   └── ProductController.php
│   │   │   ├── Auth/AuthController.php           # Login (throttled), logout, me
│   │   │   └── Web/SeoController.php             # robots.txt + sitemap.xml
│   │   ├── Middleware/
│   │   │   ├── CheckAppStatus.php   # Remote kill-switch
│   │   │   └── SecurityHeaders.php
│   │   └── Kernel.php
│   ├── Models/
│   │   ├── Category.php
│   │   ├── Offer.php
│   │   ├── Order.php
│   │   ├── Product.php
│   │   └── User.php
│   └── Providers/
│       ├── AppServiceProvider.php   # Forces HTTPS in production
│       └── RouteServiceProvider.php # Rate limiters
├── config/
│   ├── app.php          # admin_path, low_stock_threshold, lock_message
│   ├── cors.php         # Locked-down CORS
│   ├── services.php     # app_status.url
│   └── ...
├── database/
│   ├── migrations/      # users, categories, products, orders, offers, ...
│   └── seeders/DatabaseSeeder.php
├── public/
│   ├── storage/         # Symlink to storage/app/public (created by storage:link)
│   └── ...
├── resources/
│   ├── css/app.css      # Tailwind base + RTL + scrollbar-hide + carousel mask
│   ├── js/
│   │   ├── api.js                  # Axios instance + interceptors
│   │   ├── app.js                  # Vue + Pinia + Router bootstrap
│   │   ├── App.vue
│   │   ├── config.js               # ADMIN_PATH from meta
│   │   ├── router.js               # Vue Router with auth guards + noindex
│   │   ├── composables/
│   │   │   ├── useT.js             # i18n helper
│   │   │   └── useMeta.js          # Per-route head tags + JSON-LD
│   │   ├── components/
│   │   │   ├── Icon.vue            # 40+ Heroicons inline
│   │   │   ├── LanguageSwitcher.vue
│   │   │   ├── CountUp.vue
│   │   │   ├── ProductCard.vue
│   │   │   ├── OffersSection.vue   # Auto-scroll carousel
│   │   │   ├── CartSidebar.vue
│   │   │   ├── ToastContainer.vue
│   │   │   ├── StorefrontGrid.vue
│   │   │   └── admin/
│   │   │       ├── BusinessOverview.vue
│   │   │       ├── ImageUploader.vue   # Drag-drop + preview
│   │   │       ├── Modal.vue
│   │   │       └── NotificationBell.vue
│   │   ├── views/
│   │   │   ├── Storefront.vue
│   │   │   └── admin/
│   │   │       ├── Login.vue
│   │   │       ├── AdminLayout.vue
│   │   │       ├── Dashboard.vue
│   │   │       ├── Categories.vue
│   │   │       ├── Products.vue
│   │   │       └── Offers.vue
│   │   ├── stores/                 # Pinia stores
│   │   │   ├── auth.js
│   │   │   ├── cart.js
│   │   │   ├── i18n.js
│   │   │   ├── notifications.js
│   │   │   └── toast.js
│   │   ├── services/whatsapp.js    # Builds wa.me URL
│   │   └── i18n/                   # Translation dictionaries
│   │       ├── en.js
│   │       ├── fr.js
│   │       └── ar.js
│   └── views/app.blade.php          # Single SPA host page
├── routes/
│   ├── api.php          # All /api/* routes
│   └── web.php          # SPA catch-all + robots.txt + sitemap.xml
├── storage/app/public/
│   ├── products/        # Uploaded product images
│   ├── categories/      # Uploaded category images
│   └── offers/          # Uploaded offer images
├── .env.example
├── composer.json
├── package.json         # ⚠️ "type": "module" is required
├── postcss.config.js    # ESM (`export default`)
├── tailwind.config.js   # ESM (`export default`)
└── vite.config.js
```

## API reference

All endpoints are under `/api`. Admin endpoints require an `Authorization: Bearer <token>` header obtained from `POST /api/auth/login`.

### Public

| Method | Path | Description |
|---|---|---|
| `GET` | `/api/categories` | List active categories (with active product count) |
| `GET` | `/api/categories/{slug}` | Single category with its active products |
| `GET` | `/api/products` | List active products. Query: `category_id`, `category_slug`, `search`, `per_page`, `page` |
| `GET` | `/api/products/{id}` | Single active product |
| `GET` | `/api/offers` | List running offers (active + within date window). Each offer includes expanded product details. |
| `POST` | `/api/checkout` | Record an order. Body: `{ items: [{id, quantity}], offers: [{id, quantity}] }`. Server recomputes totals. Throttled to 20/min/IP. |

### Authentication

| Method | Path | Description |
|---|---|---|
| `POST` | `/api/auth/login` | Body: `{ email, password }` → `{ token, user }`. Throttled to 5/min/IP+email. |
| `POST` | `/api/admin/logout` | Revoke current token. |
| `GET` | `/api/admin/me` | Current authenticated user. |

### Admin (requires Sanctum token, throttled to 60/min)

| Method | Path | Description |
|---|---|---|
| `GET / POST / PUT / DELETE` | `/api/admin/categories[/{id}]` | Categories CRUD |
| `GET / POST / PUT / DELETE` | `/api/admin/products[/{id}]` | Products CRUD |
| `PATCH` | `/api/admin/products/{id}/toggle` | Toggle `is_active` |
| `GET / POST / PUT / DELETE` | `/api/admin/offers[/{id}]` | Offers CRUD |
| `GET` | `/api/admin/stats` | Inventory stats (totals, by category, inventory value) |
| `GET` | `/api/admin/business-stats` | Today/week/month KPIs, 7-day chart, top products, recent orders |
| `GET` | `/api/admin/notifications/low-stock` | Products at/below threshold |
| `POST` | `/api/admin/media/upload` | Multipart upload. Body: `file`, `folder` (`products`\|`categories`\|`offers`). Max 4 MB. |
| `DELETE` | `/api/admin/media` | Delete an uploaded file. Body: `{ path }`. |

## Security

The current security posture (out of the box, after changing the default password):

- ✅ Sanctum bearer tokens with **24-hour expiration**
- ✅ Login throttle: **5 attempts/min** per IP+email (verified)
- ✅ Bcrypt password hashing
- ✅ Generic error messages (no email enumeration)
- ✅ Failed login attempts logged to Laravel log
- ✅ 5 security headers: X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, X-XSS-Protection
- ✅ HSTS auto-enabled when served over HTTPS
- ✅ Secret admin URL (configurable via `ADMIN_PATH`)
- ✅ `noindex, nofollow` on admin routes (SPA-side) + `/robots.txt` Disallow
- ✅ Image-URL whitelist (`http://` / `https://` only — blocks `javascript:`, `data:`)
- ✅ Server-side cart total recomputation (prices never trusted from client)
- ✅ CORS locked to `APP_URL` (+ `APP_FRONTEND_URL` if set); localhost allowed only in non-production
- ✅ Eloquent ORM throughout (no SQL injection vector)
- ✅ Mass-assignment protection via `$fillable`
- ✅ Stricter rate limit on admin endpoints (60/min)

### What's NOT included (room to grow)

- 2-factor authentication (single-factor only)
- Audit log of admin actions
- "Sign out everywhere" / per-session revocation UI
- Idle timeout (tokens last full 24h regardless of activity)
- Password complexity rules (current minimum is 6 chars)

## Production deployment

### 1. Provision a Linux server (Ubuntu 22.04+ recommended)

Install PHP 8.2+, Nginx (or Apache), Node, Composer, and your DB engine.

### 2. Deploy the code

```bash
git clone <repo-url> /var/www/hanout
cd /var/www/hanout
composer install --no-dev --optimize-autoloader
npm install
npm run build
```

### 3. Configure `.env` for production

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com
APP_KEY=  # run php artisan key:generate

ADMIN_PATH=your-real-secret-path-here
WHATSAPP_NUMBER=212600000000
LOW_STOCK_THRESHOLD=10
APP_STATUS_URL=https://raw.githubusercontent.com/you/repo/main/status.json

SESSION_SECURE_COOKIE=true
SESSION_DRIVER=file        # or database/redis
SESSION_LIFETIME=120

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hanout
DB_USERNAME=hanout
DB_PASSWORD=strong-password
```

### 4. Database & symlinks

```bash
php artisan migrate --force
php artisan storage:link
```

### 5. Cache configuration

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 6. Set permissions

```bash
sudo chown -R www-data:www-data /var/www/hanout
sudo chmod -R 755 /var/www/hanout
sudo chmod -R 775 /var/www/hanout/storage /var/www/hanout/bootstrap/cache
```

### 7. HTTPS with Let's Encrypt

```bash
sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com
```

The `AppServiceProvider` already forces HTTPS when `APP_ENV=production`, and the `SecurityHeaders` middleware auto-adds the HSTS header on TLS connections.

### 8. Web server (Nginx example)

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    root /var/www/hanout/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Certbot will turn this into an HTTPS-redirecting block automatically.

### 9. Submit your sitemap to Google

After deployment, sign in to [Google Search Console](https://search.google.com/search-console), add your domain, verify ownership, and submit:
```
https://yourdomain.com/sitemap.xml
```

### Quick checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_URL=https://...`
- [ ] `APP_KEY` regenerated
- [ ] `ADMIN_PATH` changed from default
- [ ] `WHATSAPP_NUMBER` set
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] Default admin password changed
- [ ] `npm run build` ran successfully
- [ ] `storage:link` ran
- [ ] HTTPS via Let's Encrypt
- [ ] Sitemap submitted to Google

## Troubleshooting

### "Vite manifest not found at .../public/build/manifest.json"

Either start the Vite dev server in a second terminal:
```bash
npm run dev
```
…or build the production manifest:
```bash
npm run build
```

### Login page shows "Invalid credentials" with the right password

The rate limiter has locked you out after 5 wrong attempts. Wait 60 seconds, or clear the cache:
```bash
php artisan cache:clear
```

### `/api/categories` returns 404

The running `php artisan serve` is on stale code. Restart it (Ctrl+C, then `php artisan serve` again).

### Vite errors: `"laravel-vite-plugin" resolved to an ESM file. ESM file cannot be loaded by 'require'`

Ensure `package.json` has `"type": "module"` at the top level, and that `postcss.config.js` + `tailwind.config.js` use `export default` (not `module.exports`).

### "Module not found" after pulling new code

```bash
rm -rf node_modules package-lock.json
npm install
```
(On Windows PowerShell: `Remove-Item node_modules -Recurse -Force; Remove-Item package-lock.json -Force; npm install`)

### `bootstrap/cache/packages.php: Access denied (code: 5)` on Windows

The "Laravel Extra Intellisense" VS Code extension is running `php artisan` every 60s and racing your own commands. **Disable that extension for this workspace**, then:
```bash
php artisan optimize:clear
```

### Storefront image upload fails

Did you run `php artisan storage:link`? Without it, uploaded files exist but aren't reachable via HTTP.

### Port conflicts (another project on 8000 or 5173)

Run on a different port:
```bash
php artisan serve --port=8001
npm run dev -- --port=5175
```

Or stop the conflicting process:
```powershell
Get-NetTCPConnection -LocalPort 8000 -State Listen | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force }
```

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT). The Hanout application code in this repository inherits the same license unless stated otherwise.
