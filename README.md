# CargoTrace — Global Shipment Visibility & Tracking Platform

Laravel 12 + MySQL web application and REST API for tracking shipments from origin to destination.
Operators manage shipments and tracking events, customers follow their own cargo on a timeline and map,
and the system detects delays with deterministic rules and surfaces exceptions on a dashboard.

*Web Programming 2 — UAS final project.*

## Problem & solution

| Problem | CargoTrace |
|---|---|
| Shipment information is scattered | One place for shipments, carriers, locations, tracking events |
| Customers can't see the latest status/history | Per-customer shipment list, timeline, ETA and route map |
| Delays and exceptions are invisible | Rule-based delay detection (LOW / MEDIUM / HIGH) + exception management |
| Operators need priorities | Dashboard with KPIs, charts and a "Priority follow-up" table |

## Features

- **Roles & permissions** (enforced on the server by policies, middleware and form requests): Administrator, Logistics Operator, Customer.
- **Transport modes** *(extension beyond the brief)* — each shipment travels by **sea, air or land**. Carriers belong to one mode and the shipment form only offers carriers and locations (ports / airports / depots) that fit the chosen mode; the server enforces the carrier–mode match.
- **Shipment lifecycle** `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (+ `CANCELLED` before pickup). Transitions are validated in `ShipmentStatus` / `TrackingService`; status can never be set through the shipment form or API payload.
- **Tracking events & timeline** — historical, never overwritten; chronology validation; exception events are styled differently; current location = newest event with coordinates.
- **ETA / delay rules** — `delay = ETA − expected arrival`; `0 < d ≤ 6h` LOW, `≤ 24h` MEDIUM, `> 24h` HIGH. Bands are configurable (`DELAY_LOW_MAX_HOURS`, `DELAY_MEDIUM_MAX_HOURS`) so each group scenario can use its own thresholds (e.g. 12 / 18 / 24 h). The shipment page shows the reason and the values used.
- **Exception management** — types `CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE`, severity, status `OPEN → INVESTIGATING → RESOLVED`, detection and resolution timestamps.
- **Map** — Leaflet + OpenStreetMap, markers for origin, destination and tracking points with popups, OSM attribution shown.
- **External API** — Open-Meteo **geocoding** (location form: look up coordinates) and **weather** (current weather at the shipment's location; informational only, *not* a delay prediction). Uses Laravel HTTP Client, handles timeouts, error responses and empty data. No API key needed; URLs/timeouts live in `.env`.
- **Dashboard** — total, in transit, delivered, delayed, open exceptions, on-time rate; charts by status / carrier / weekly delay & exception rate; all computed from the database.
- **Search, filter, sort, server-side pagination** on shipments (number, status, carrier, origin, destination, date range, delay status).
- **Notifications** (in-app) for new shipments, status changes, delays and exceptions; **audit log** of important changes (actor, action, time, entity, old/new values).
- **REST API** with Sanctum tokens, JSON validation errors, consistent error format and pagination.

## Tech stack

PHP 8.2+ (8.3 recommended) · Laravel 12 · MySQL 8 (SQLite for tests) · Blade · custom CSS (green design system in `public/css/app.css`) · vanilla JS + Fetch · Chart.js · Leaflet + OpenStreetMap · Sanctum · Laravel HTTP Client · PHPUnit.

## Setup

```bash
git clone <your-repo-url> cargotrace && cd cargotrace
composer install
cp .env.example .env
php artisan key:generate

# create an empty MySQL database named "cargotrace", then set DB_* in .env
php artisan migrate --seed
php artisan serve              # http://localhost:8000
```

### Demo accounts (seeded, password `password`)

| Role | Email |
|---|---|
| Administrator | `admin@cargotrace.test` |
| Logistics Operator | `operator@cargotrace.test` |
| Customer | `customer@cargotrace.test` |

Seed data is **synthetic but consistent**: ~86 shipments in three modes — **sea** (Southeast Asia → Europe, the Group A scenario, via Colombo–Suez–Gibraltar), **air** (Jakarta/Singapore/Bangkok → Amsterdam/Frankfurt/London/Paris via Dubai) and **land** (Jakarta/Bandung → Surabaya/Malang trucking) — with everyday cargo such as laptops, batik shirts, Gayo coffee beans and teak tables, delays calculated by the same `EtaService`, and exceptions linked to real timeline events.
Re-run with `php artisan migrate:fresh --seed`.

## Running the tests

```bash
php artisan test
```

Tests use an in-memory SQLite database (see `phpunit.xml`), so they need no MySQL. Coverage:

| Area | Test file |
|---|---|
| Login valid/invalid, access without login, API tokens, mass-assignment of role | `tests/Feature/AuthTest.php` |
| Shipment CRUD, validation, authorization (customer vs staff vs admin), filters/pagination, pages per role | `tests/Feature/ShipmentTest.php` |
| Tracking lifecycle, invalid status transitions, chronology, ETA → delay, current location | `tests/Feature/TrackingTest.php` |
| Exceptions: create, lifecycle, authorization | `tests/Feature/ExceptionTest.php` |
| Master data permissions, dashboard numbers from DB, notifications privacy, geocoding/weather failure handling | `tests/Feature/MasterDataAndDashboardTest.php` |
| ETA / delay rules incl. boundaries and configurable thresholds | `tests/Unit/EtaServiceTest.php` |
| Status transition table | `tests/Unit/ShipmentStatusTest.php` |

CI: `.github/workflows/tests.yml` runs the suite on every push.

## Architecture

```
Browser → Routes + Middleware → Controllers → Service layer → Eloquent models → MySQL
                                     │              └─→ HTTP Client → Open-Meteo (geocoding / weather)
                                     └─ FormRequests (validation + authorization), Policies
```

- Controllers only handle HTTP; business rules live in `app/Services`:
  `ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`, `DashboardService`, `GeocodingService`, `WeatherService`, `AuditService`, `NotificationService`.
- `app/Enums` hold the state machines (`ShipmentStatus`, `ExceptionStatus`) and fixed vocabularies.
- Multi-step writes run inside DB transactions; the shipment row is locked while a tracking event is added.
- More diagrams: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md), [`docs/ERD.md`](docs/ERD.md) (+ data dictionary), [`docs/API.md`](docs/API.md).

## REST API

Base URL `/api` · JSON · `Authorization: Bearer <token>` (Sanctum). Import `docs/CargoTrace.postman_collection.json` into Postman — the *Login* request stores the token automatically.

| Method | Endpoint | Notes |
|---|---|---|
| POST | `/api/register` · `/api/login` | register creates a *customer* and returns a token |
| POST | `/api/logout` · GET `/api/user` | |
| GET | `/api/shipments` | filters `q,status,carrier_id,origin_id,destination_id,from,to,delayed`, `sort`, `dir`, `per_page`, `page` |
| POST | `/api/shipments` | staff only |
| GET/PUT/PATCH/DELETE | `/api/shipments/{id}` | customers: own only; delete: admin, CREATED/CANCELLED only |
| GET/POST | `/api/shipments/{id}/tracking` | POST staff only; validates transition & chronology |
| GET/POST | `/api/shipments/{id}/exceptions` | POST staff only |
| PATCH | `/api/exceptions/{id}` | staff only |
| GET/POST | `/api/carriers` · `/api/locations` | POST admin only |

Status codes: `200/201` success · `401` unauthenticated · `403` forbidden · `404` not found · `422` validation (`{"message": "...", "errors": {...}}`). Errors never include stack traces.

## Security

Password hashing (bcrypt) · session + token auth · login throttling · authorization in policies/middleware/form requests (not just hidden buttons) · FormRequest validation · CSRF (Blade `@csrf`) · XSS (Blade escaping, JS `esc()` in popups) · Eloquent/query builder only (no raw user input in SQL) · `$fillable` whitelists and `role`/`status` are never mass-assignable · `.env` is git-ignored; only `.env.example` is committed.

## Deployment (Docker / Railway / Render / VPS)

> **Live demo:** _add your URL here_ · Demo accounts: see *Setup* above.

A production `Dockerfile` (PHP 8.3 + Apache, auto-migrate on start, optional one-time demo seed), `railway.json` and `render.yaml` are included.
Step-by-step instructions, the GitHub push commands and Google indexing tips are in [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).
Netlify is **not** suitable: it only hosts static sites, while CargoTrace needs PHP and MySQL.

### Manual VPS install

1. PHP 8.3 + extensions (`mbstring, xml, pdo_mysql, curl`), MySQL 8, Nginx/Apache with document root `public/`.
2. `composer install --no-dev --optimize-autoloader`, copy `.env` (set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, DB credentials), `php artisan key:generate`.
3. `php artisan migrate --force` (+ `--seed` once if you want the demo data and accounts — change the demo passwords!).
4. `php artisan config:cache route:cache view:cache`; make `storage/` and `bootstrap/cache/` writable by the web server.

## Known limitations & future work

- Tailwind is not used; styling is a small hand-written stylesheet (no Node build step required).
- Leaflet, Chart.js and fonts are loaded from CDNs; self-host them for offline/air-gapped use.
- Email notifications and CI/CD deployment are not included (advanced items). Docker support is provided for deployment.
- Weather is informational and deliberately not used for delay prediction.
- Open-Meteo free tier is for non-commercial use; OpenStreetMap tiles are not meant for heavy production traffic.

See [`ATTRIBUTION.md`](ATTRIBUTION.md) for libraries, services and AI-assistance notes.
