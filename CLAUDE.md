# Restaurant SaaS — Claude Context

Multi-tenant SaaS platform for restaurant self-service kiosks. Laravel 12 backend + Vue 3 frontend.
Full architecture plan: `~/.claude/plans/sorted-leaping-fox.md`

---

## Stack

| Layer | Tech |
|---|---|
| Backend | Laravel 12, PHP 8.3, MySQL 8 |
| Auth | Laravel Sanctum (8h token expiry) |
| Real-time | Soketi (self-hosted Pusher-compatible) + Laravel Echo |
| Queue | Database (Redis/Horizon not yet configured) |
| Frontend | Vue 3 + Pinia + Vue Router + Tailwind 4 |
| Build | Vite 7 |
| Tests | PHPUnit via `php artisan test` — **65 tests, 255 assertions** |
| Docker | `docker-compose.yml` — MySQL 8, Redis 7, Soketi |

---

## Multi-Tenancy

Single database + `tenant_id` on every table + subdomain resolution.

- `app/Support/Traits/BelongsToTenant.php` — auto-injects `tenant_id` on create, registers `TenantScope`
- `app/Scopes/TenantScope.php` — global Eloquent scope filtering by `TenantContext::getId()`
- `app/Support/Helpers/TenantContext.php` — static store for current request tenant
- `app/Http/Middleware/ResolveTenant.php` — extracts slug from subdomain, sets TenantContext
- `app/Http/Middleware/EnsureTenantIsActive.php` — 503 if tenant suspended/cancelled

**Critical rule:** After any `withoutGlobalScopes()` call in admin controllers, always re-add:
```php
->where('tenant_id', TenantContext::getId())
```

---

## Domain Structure

```
app/Domain/
├── Order/      Services/OrderService, OrderIdentifierService
│               Repositories/EloquentOrderRepository (lockForUpdate on updateStatus)
│               Events/OrderCreated (ShouldBroadcast), OrderStatusUpdated (ShouldBroadcast)
├── Payment/    Services/PaymentService (gateway registry), WebhookProcessorService (HMAC)
│               Gateways/MercadoPagoPixGateway (sandbox: TEST- prefix)
│               Repositories/EloquentPaymentRepository
├── Catalog/    Services/CatalogService, MenuScheduleService (wired to MenuController)
└── Tenant/     Services/TenantService (provision + initial_password)
```

---

## API Routes

```
/api/v1/
  kiosk/        tenant + tenant.active — menu (schedule-filtered), orders (throttle:20,1), payment PIX (throttle:10,1)
  kds/          tenant + auth:sanctum + role:staff+ — orders, PATCH status
  admin/        tenant + auth:sanctum + role:manager+ — categories, products, orders, reports
  master/        auth:sanctum + role:master_admin — tenants, users, stats
  webhooks/{gw}  throttle:60,1, mercadopago|pagseguro only
```

---

## Frontend SPAs

```
resources/js/
├── kiosk/   Full order flow + PIX QR + ConnectionBlocker + idle timer (2min)
├── kds/     3-column board + Echo subscription tenant.{id}.kds
├── display/ Countdown timers + green blink on ready + Echo tenant.{id}.display
├── admin/   CRUD + orders real-time (Echo tenant.{id}.admin) + reports
├── master/  Tenant lifecycle (create/suspend/activate/stats)
└── shared/  useEcho.js (createEcho/getEcho/disconnectEcho), api.js
```

---

## Tests

Run: `php artisan test`

**Rules for feature tests:**
- Always use full class names in `withoutMiddleware()`:
  ```php
  ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
  ```
- Always call `TenantContext::set($tenant)` in `setUp()` and `TenantContext::clear()` in `tearDown()`

---

## Key Patterns

**Domain events OUTSIDE transactions:**
```php
// OrderService::placeOrder()
$order = DB::transaction(function () { ... return $order; });
event(new OrderCreated($order)); // AFTER transaction — never inside
```

**Monetary values as strings (bcadd):**
```php
$total = bcadd((string) $total, (string) $subtotal, 2); // never float arithmetic
```

**Repository for locked reads (not direct Eloquent):**
```php
// PaymentRepositoryInterface has findByGatewayTransactionIdForUpdate()
// so it stays mockable in unit tests
$payment = $this->payments->findByGatewayTransactionIdForUpdate($txId);
```

---

## What's Not Done Yet

- Image upload for products (S3 / Cloudflare R2)
- Redis Horizon dashboard
- Nginx wildcard subdomain + SSL config
- CI/CD
- Load tests (k6/Artillery)
