# Don Perfumes

Arabic and English perfume storefront built with Laravel 12, Livewire Volt, and MySQL. The storefront and its hand-built admin panel use Laravel and Livewire; Filament is not used.

## Local development

Development work is pushed to the `development` branch. Changes enter `main` through a pull request from `development`; merging that pull request is the production release point.

Requirements: PHP 8.2+, Composer, Node.js, and MySQL. Configure `.env` from `.env.example`, including database credentials and a unique `ADMIN_PASSWORD` (at least 16 characters), then run:

```sh
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm ci
npm run build
php artisan app:bootstrap-admin
php artisan serve --host=127.0.0.1 --port=6060
```

Open `http://127.0.0.1:6060`. Admin access is at `/login`; the command provisions the configured admin account without printing its password.

## Included features

- RTL Arabic and LTR English catalog with search, categories, product details, variants, responsive product cards, cart, and add-to-cart feedback.
- Guest checkout with delivery-area selection, configurable payment methods, server-side pricing, active offers, consent capture, payment proof upload, idempotency, and order snapshots.
- Protected administration for products and galleries, categories, brands, orders, payment review, returns, delivery, offers, store identity, homepage, policies, dashboard reporting, print layouts, and audit history.
- Customer order history, order tracking, cancellation requests, and return requests for eligible delivered orders.
- Read-only catalog APIs, localized metadata, sitemap, robots rules, rate limits, and a conservative static-asset service worker.

## First-run configuration

Sign in as the provisioned administrator. Configure delivery areas and fees, payment destinations, contact/social links, store identity, policies, and homepage content before accepting orders. Add and publish real products and variants; no merchant inventory, delivery pricing, or payment destinations are fabricated by the seed data.

## Verification

```sh
php artisan test --compact
vendor/bin/pint --dirty --format agent
npm run build
```

Run the migrations and verification against a disposable test/development database first. The checked-in test configuration uses in-memory SQLite; production MySQL compatibility and a real deployment still need verification in the target environment. Before launch, set `APP_ENV=production`, `APP_DEBUG=false`, HTTPS and secure cookies, configure mail and queue/cache/session storage, backups with restore drills, monitoring, log retention, and a rollback procedure. Keep credentials outside source control.
