# Tenant guide (subdomain multi-tenancy)

This project is multi-tenant using subdomains. The backend resolves the active tenant based on the request hostname and then applies it to API routes via middleware.

## How tenant resolution works

### 1) What the app considers a “tenant”
A tenant is a `Tenant` record identified by a `slug` (for example: `demo`, `acme`, `pizzaria-x`).

### 2) How the current tenant is detected (host -> slug)
The `ResolveTenant` middleware reads:

- `APP_DOMAIN` (from `config/tenancy.php` -> `tenancy.domain`)
- the request host from `Request::getHost()`

It then computes the tenant slug as:

`slug = host substring before "." + APP_DOMAIN`

Examples (when `APP_DOMAIN=app.test`):

- `demo.app.test` -> slug `demo`
- `acme.app.test` -> slug `acme`
- `app.test` (no subdomain part) -> tenant not found (404)

Once the tenant is found, the middleware sets it in `TenantContext` and shares it with views.

### 3) Tenant must be active
For “customer-facing” routes, `EnsureTenantIsActive` checks the tenant `status`.
If the tenant is not `active`, API calls return:

- `503` (JSON) for `Accept: application/json`
- `503` (HTTP error) for browser requests

## The relevant environment variables

In `.env`:

- `APP_DOMAIN=app.test`
- `MASTER_DOMAIN=admin.app.test`

In `config/tenancy.php`:

- `tenancy.domain` comes from `APP_DOMAIN`
- `tenancy.master_domain` comes from `MASTER_DOMAIN`

### Why these values matter
- Every restaurant must live on `{tenant_slug}.{APP_DOMAIN}`
- The SaaS master admin lives on `{MASTER_DOMAIN}` (no tenant subdomain required)

## What the SaaS owner does (master admin)

The SaaS owner logs into the Master Admin UI (SPA) and provisions new tenants (restaurants).

### 1) Master admin login
- Open the Master Admin SPA on the master domain (for local dev): `http://admin.app.test:8002/master/login`
- The frontend calls the API endpoint that authenticates the master user:
  - `POST /api/v1/auth/master-login`

### 2) Creating a new “customer” (restaurant) tenant
When the owner creates a tenant in the UI, the backend provisions:

- the `tenants` record (name, slug, plan, and an initial status)
- an initial tenant admin user (role: `tenant_admin`)
- an `initial_password` returned once (shown by the UI / returned by API)

API endpoint used by the master UI:
- `POST /api/v1/master/tenants`

Important: choose a `slug` that will become the restaurant subdomain:

- slug: `demo` -> restaurant base URL: `http://demo.app.test:8002/`

### 3) Activating / suspending customers
The owner can suspend or activate tenants via the Master Admin API:

- `POST /api/v1/master/tenants/{tenant}/suspend`
- `POST /api/v1/master/tenants/{tenant}/activate`

If a tenant is suspended, kiosk/admin/kds/display endpoints guarded by `tenant.active` will return `503`.

## What a restaurant customer does (tenant)

After the SaaS owner provisions the restaurant tenant, the restaurant team uses the tenant subdomain for login and operations.

### 1) Restaurant admin login
- Open: `http://{tenant_slug}.{APP_DOMAIN}:8002/admin/login`
  - example: `http://demo.app.test:8002/admin/login`

Backend behavior:
- The API login endpoint is tenant-aware (`ResolveTenant` runs on the API route group).
- Login will only succeed for users that belong to the tenant context derived from the host.

API endpoint used:
- `POST /api/v1/auth/login`

### 2) Managing menu/products/categories
Once authenticated, the restaurant admin uses tenant-scoped admin APIs:

- `GET/POST/PUT/DELETE /api/v1/admin/products`
- `GET/POST/PUT/DELETE /api/v1/admin/categories`
- `GET /api/v1/admin/orders`
- `GET /api/v1/admin/reports/*`

These are protected by:
- tenant resolution (`tenant`)
- tenant active check (`tenant.active`)
- Sanctum token auth (`auth:sanctum`)
- role checks (`role:tenant_admin,manager`)

### 3) Kiosk usage (end-users)
The kiosk is operational on:

- `http://{tenant_slug}.{APP_DOMAIN}:8002/kiosk`

The kiosk API routes use tenant resolution + tenant active check, but do not require Sanctum auth.

### 4) KDS (kitchen display) usage (staff)
KDS is on:

- `http://{tenant_slug}.{APP_DOMAIN}:8002/kds`

KDS APIs require:
- tenant + tenant.active
- Sanctum token auth
- staff/manager/tenant_admin role

### 5) Display (TV board)
TV display is on:

- `http://{tenant_slug}.{APP_DOMAIN}:8002/display`

The display UI can log in to subscribe to updates and also fetch initial orders.

## Local development: /etc/hosts setup

To test locally, you must map the subdomains to `127.0.0.1`.

Example (based on your current `.env`):

```txt
APP_DOMAIN=app.test
MASTER_DOMAIN=admin.app.test
```

Add these lines to `/etc/hosts`:

```txt
127.0.0.1 demo.app.test
127.0.0.1 admin.app.test
127.0.0.1 app.test
127.0.0.1 localhost
```

Then test:

- Master admin:
  - `http://admin.app.test:8002/master/login`
- Restaurant tenant admin:
  - `http://demo.app.test:8002/admin/login`
- Kiosk:
  - `http://demo.app.test:8002/kiosk`
- Display:
  - `http://demo.app.test:8002/display`

## Quick mental model

- **Master domain** (`MASTER_DOMAIN`) is only for the SaaS owner UI.
- **Tenant domains** are `{tenant_slug}.{APP_DOMAIN}` and drive all tenant-scoped APIs.
- If the hostname doesn’t match the expected subdomain format, tenant resolution fails with `404 Tenant not found`.

