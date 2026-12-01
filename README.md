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

## Global coverage and group scenarios

CargoTrace is designed as a global shipment visibility platform. Demo data covers intercontinental corridors across Asia, Europe, North America and Australia, with sea, air and land transport modes. Locations store country, ISO country code, continent, IANA timezone and coordinates; Leaflet opens at a world view and plots shipment routes across regions.

All three UAS group scenarios are supported in the same application. Each shipment stores its own `scenario_group`, and the backend uses that group's threshold to trigger delayed status, notifications, filters and dashboard counts. A separate `REGIONAL` profile is used only for local land-freight demo records, so domestic road routes are not mislabeled as intercontinental corridors.

| Scenario | Corridor | Threshold | Main exception | Scenario KPI |
|---|---|---:|---|---|
| Group A | Southeast Asia → Europe | 12 hours | `CUSTOMS_HOLD` | On-time delivery rate |
| Group B | Asia → North America | 18 hours | `WEATHER_DELAY` | Average delay duration |
| Group C | Southeast Asia → Australia | 24 hours | `DOCUMENTATION_ISSUE` | Exception resolution time |

Delay bands are deterministic: 0–6 hours = LOW; above 6 hours through the selected group's threshold = MEDIUM; above that threshold = HIGH. The threshold is selected per shipment, not by one global `.env` value. Full API create/update requests and the web form require an explicit scenario selection; partial PATCH requests may retain the current group.

## Features

- **Global display preferences** — topbar country profile, EN/ID language switch, display-currency selector and live clock using the selected IANA timezone. Currency selection is display metadata only; financial transactions/conversion are outside UAS scope.
- **Roles & permissions** (enforced on the server by policies, middleware and form requests): Administrator, Logistics Operator, Customer.
- **Transport modes** *(extension beyond the brief)* — each shipment travels by **sea, air or land**. Carriers belong to one mode and the shipment form only offers carriers and locations (ports / airports / depots) that fit the chosen mode; the server enforces the carrier–mode match.
- **Shipment lifecycle** `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (+ `CANCELLED` before pickup). Transitions are validated in `ShipmentStatus` / `TrackingService`; status can never be set through the shipment form or API payload.
- **Tracking events & timeline** — historical, never overwritten; chronology validation; exception events are styled differently; current location = newest event with coordinates.
- **ETA / delay rules** — `delay = ETA − expected arrival`; 0–6h LOW, >6h through the selected scenario threshold MEDIUM, above threshold HIGH. Group thresholds are 12/18/24 hours for A/B/C. A shipment is counted as delayed at or above its selected 12/18/24-hour threshold; a positive delay below that threshold is still stored but does not trigger a delayed status. The shipment page shows the reason and values used.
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
# Fresh installation only: migrate the schema and add optional demo records
php artisan migrate --seed
php artisan serve              # http://localhost:8000
```

### Demo accounts (seeded, password `password`)

| Role | Email |
|---|---|
| Administrator | `admin@cargotrace.test` |
| Logistics Operator | `operator@cargotrace.test` |
| Customer | `customer@cargotrace.test` |

Seed data is **synthetic but consistent**: around 86 shipments across sea, air and land modes for all three corridors. It includes route locations in Europe, North America and Australia, plus global directory entries in Africa, South America, the Middle East and South Asia. Shipment scenario, route, delay threshold and main exception are connected; timeline events and demo notifications are generated from the same schedule.

**Existing installation:** run `php artisan migrate` only. Do not run `migrate:fresh`, `migrate:refresh`, or `db:seed` against a database containing your own records. The new migration adds the approved Port of Los Angeles location, keeps existing locations, and classifies scenario metadata from existing shipment routes without deleting shipments, tracking events, items, users or exceptions. Use `--seed` only for a brand-new empty demo database.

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
- More diagrams: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md), [`docs/ERD.md`](docs/ERD.md) (+ data dictionary), [`docs/API.md`](docs/API.md), and [`docs/SCENARIOS.md`](docs/SCENARIOS.md).

## REST API

Base URL `/api` · JSON · `Authorization: Bearer <token>` (Sanctum). Import `docs/CargoTrace.postman_collection.json` into Postman — the *Login* request stores the token automatically.

| Method | Endpoint | Notes |
|---|---|---|
| POST | `/api/register` · `/api/login` | register creates a *customer* and returns a token |
| POST | `/api/logout` · GET `/api/user` | |
| GET | `/api/shipments` | filters `q,status,transport_mode,scenario_group,carrier_id,origin_id,destination_id,from,to,delayed`, `sort`, `dir`, `per_page`, `page` |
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
3. `php artisan migrate --force`. Only use `--seed` once on a brand-new empty demo database; never seed over an existing production database.
4. `php artisan config:cache route:cache view:cache`; make `storage/` and `bootstrap/cache/` writable by the web server.

## Known limitations & future work

- Tailwind is not used; styling is a small hand-written stylesheet (no Node build step required).
- Leaflet, Chart.js and fonts are loaded from CDNs; self-host them for offline/air-gapped use.
- Email notifications and CI/CD deployment are not included (advanced items). Docker support is provided for deployment.
- Weather is informational and deliberately not used for delay prediction.
- Open-Meteo free tier is for non-commercial use; OpenStreetMap tiles are not meant for heavy production traffic.

See [`ATTRIBUTION.md`](ATTRIBUTION.md) for libraries, services and AI-assistance notes.
