# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a Laravel 12 + MySQL web application and REST API for tracking shipments from origin to destination. Administrators and logistics operators manage shipments and tracking events, while customers monitor their own cargo through shipment details, timelines, ETA information, and route maps.

The system evaluates shipment delays using deterministic business rules and helps operators monitor shipment exceptions through a centralized dashboard.

*Web Programming 2 — UAS Final Project.*

**Live application:** [CargoTrace on Railway](https://cargotrace-production-ae8bbb68.up.railway.app) | **Source repository:** [GitHub](https://github.com/AnandaElfira15/cargotrace-uas)

## Problem & Solution

| Problem                                                    | CargoTrace Solution                                                                   |
| ---------------------------------------------------------- | ------------------------------------------------------------------------------------- |
| Shipment information is scattered across different systems | Centralized shipment, carrier, location, and tracking-event management                |
| Customers cannot easily see the latest status and history  | Customer-specific shipment lists, tracking timelines, ETA information, and route maps |
| Delays and exceptions are difficult to monitor             | Rule-based delay detection (LOW / MEDIUM / HIGH) and exception management             |
| Operators need to identify shipments requiring attention   | Dashboard with KPIs, charts, and a priority follow-up table                           |

## Global Coverage & Group Scenarios

CargoTrace is designed as a global shipment visibility platform. Its demonstration data covers intercontinental shipping corridors across Southeast Asia, Europe, North America, and Australia, with a focus on sea freight.

Locations store country information, ISO country codes, continents, IANA timezones, and geographical coordinates. The tracking map uses Leaflet and OpenStreetMap to display shipment routes and tracking points.

The application supports three UAS group scenarios in one system. Each shipment stores its own `scenario_group`, and the backend reports the corresponding group delay threshold.

| Scenario | Corridor                   | Group Threshold | Main Exception        | Scenario KPI              |
| -------- | -------------------------- | --------------: | --------------------- | ------------------------- |
| Group A  | Southeast Asia → Europe    |        12 hours | `CUSTOMS_HOLD`        | On-time delivery rate     |
| Group B  | Asia → North America       |        18 hours | `WEATHER_DELAY`       | Average delay duration    |
| Group C  | Southeast Asia → Australia |        24 hours | `DOCUMENTATION_ISSUE` | Exception resolution time |

There is no separate Regional scenario in the current application.

### Delay Calculation

CargoTrace calculates shipment delay using:

`Delay = ETA - Expected Arrival`

A shipment is considered delayed when its ETA is later than its expected arrival time (`delay > 0`).

Delay severity is classified as follows:

| Delay Duration               | Severity |
| ---------------------------- | -------- |
| 0-6 hours                    | LOW      |
| More than 6 through 24 hours | MEDIUM   |
| More than 24 hours           | HIGH     |

The group threshold is a separate scenario-specific reference:

- Group A: 12 hours
- Group B: 18 hours
- Group C: 24 hours

The selected group threshold is stored and evaluated per shipment, rather than being controlled by one global `.env` value. The API reports the applicable threshold through `threshold_hours` and `exceeds_threshold`.

The shipment's delay status, severity, notifications, filters, and dashboard statistics are based on the application's delay rules. The group threshold is also reported so that the shipment can be evaluated against its assigned UAS scenario.

Full API create/update requests and the web shipment form require an explicit scenario selection. Partial PATCH requests may retain the shipment's existing scenario.

## Features

- **Bilingual Interface** — Switch the application interface between English and Indonesian. Shipment status codes, identifiers, and user-entered data remain unchanged.
- **Roles & Permissions** — Administrator, Logistics Operator, and Customer roles. Access is enforced on the server through policies, middleware, and form requests.
- **Sea Freight Scope** — All current shipments use sea transportation. Carriers operate sea routes, and shipment forms offer sea carriers and ports. The server validates the supported transport mode. The `transport_mode` database column allows other modes to be considered in future development.
- **Shipment Lifecycle** — `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`, with `CANCELLED` allowed before pickup. Transitions are validated through `ShipmentStatus` and `TrackingService`. Shipment status cannot be changed directly through the shipment form or API payload.
- **Tracking Events & Timeline** — Historical tracking events are preserved, with chronology validation. Exception events are visually distinguished, and the current shipment location is determined from the latest tracking event containing coordinates.
- **ETA & Delay Monitoring** — Calculates the difference between ETA and expected arrival, classifies delay severity, and displays the values used in the calculation.
- **Exception Management** — Supports `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE`, with severity, status, detection time, and resolution time. Exception statuses follow `OPEN → INVESTIGATING → RESOLVED`.
- **Tracking Map** — Leaflet and OpenStreetMap display origin, destination, and tracking points with map markers and popups. OpenStreetMap attribution is displayed.
- **External API Integration** — Open-Meteo geocoding is used to look up location coordinates and assist with coordinate entry for locations and tracking events. Its weather endpoint provides current weather information for a shipment location. Weather data is informational and is not used to predict shipment delays. Integration uses Laravel HTTP Client and handles timeouts, error responses, and empty data. No API key is required; URLs and timeouts are configurable through `.env`.
- **Dashboard & KPIs** — Displays shipment totals, in-transit shipments, delivered shipments, delayed shipments, open exceptions, and on-time delivery rate. Charts summarize shipment status, carriers, weekly delays, and exception rates using database records.
- **Search, Filtering & Sorting** — Server-side shipment search and filtering by shipment number, status, carrier, origin, destination, date range, and delay status, with pagination.
- **Notifications** — In-app notifications for new shipments, status changes, delays, and exceptions.
- **Audit Logs** — Records important activities, including actor, action, time, entity, and old/new values.
- **REST API** — Sanctum token authentication, JSON validation errors, consistent error responses, and pagination.

## Application Screenshots

The following screenshots document the main CargoTrace pages and workflows.


<table>
<tr>
<td align="center">
<img src="docs/screenshots/01-login-cargotrace.png" width="420">
<br><strong>01. Login</strong>
</td>
<td align="center">
<img src="docs/screenshots/02-admin-dashboard-cargotrace.png" width="420">
<br><strong>02. Admin Dashboard</strong>
</td>
</tr>
<tr>
<td align="center">
<img src="docs/screenshots/03-user-management-cargotrace.png" width="420">
<br><strong>03. User Management</strong>
</td>
<td align="center">
<img src="docs/screenshots/04-carrier-management-cargotrace.png" width="420">
<br><strong>04. Carrier Management</strong>
</td>
</tr>
<tr>
<td align="center">
<img src="docs/screenshots/05-location-management-cargotrace.png" width="420">
<br><strong>05. Location Management</strong>
</td>
<td align="center">
<img src="docs/screenshots/06-shipment-list-cargotrace.png" width="420">
<br><strong>06. Shipment List</strong>
</td>
</tr>
<tr>
<td align="center">
<img src="docs/screenshots/07-shipment-form-cargotrace.png" width="420">
<br><strong>07. Shipment Form</strong>
</td>
<td align="center">
<img src="docs/screenshots/08-shipment-detail-cargotrace.png" width="420">
<br><strong>08. Shipment Detail</strong>
</td>
</tr>
<tr>
<td align="center">
<img src="docs/screenshots/09-tracking-timeline-cargotrace.png" width="420">
<br><strong>09. Tracking Timeline</strong>
</td>
<td align="center">
<img src="docs/screenshots/10-tracking-map-cargotrace.png" width="420">
<br><strong>10. Tracking Map</strong>
</td>
</tr>
<tr>
<td align="center">
<img src="docs/screenshots/11-eta-delay-cargotrace.png" width="420">
<br><strong>11. ETA &amp; Delay</strong>
</td>
<td align="center">
<img src="docs/screenshots/12-exception-detail-cargotrace.png" width="420">
<br><strong>12. Exception Detail</strong>
</td>
</tr>
<tr>
<td align="center">
<img src="docs/screenshots/13-notifications-cargotrace.png" width="420">
<br><strong>13. Notifications</strong>
</td>
<td align="center">
<img src="docs/screenshots/14-audit-log-cargotrace.png" width="420">
<br><strong>14. Audit Log</strong>
</td>
</tr>
<tr>
<td align="center">
<img src="docs/screenshots/15-api-postman-cargotrace.png" width="420">
<br><strong>15. API Testing - Postman</strong>
</td>
<td align="center">
<img src="docs/screenshots/16-automated-tests-cargotrace.png" width="420">
<br><strong>16. Automated Tests</strong>
</td>
</tr>
</table>


## Tech Stack

- **Backend:** PHP 8.3+, Laravel 12
- **Database:** MySQL 8 (SQLite for automated tests)
- **Frontend:** Blade, HTML, custom CSS, and vanilla JavaScript
- **JavaScript:** Fetch API
- **Charts:** Chart.js
- **Mapping:** Leaflet and OpenStreetMap
- **API Authentication:** Laravel Sanctum
- **External Integration:** Laravel HTTP Client and Open-Meteo
- **Testing:** PHPUnit and Laravel Testing

## Setup

### Requirements

- PHP 8.3 or newer with `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, and `xmlwriter` extensions
- Composer 2
- MySQL 8
- `pdo_sqlite` for the automated test suite
- A web browser

### Installation

Clone the repository:

```bash
git clone https://github.com/AnandaElfira15/cargotrace-uas.git cargotrace
cd cargotrace
```

Install PHP dependencies:

```bash
composer install
```

Create the environment file:

```bash
cp .env.example .env
```

On Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Configure the database connection in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```

Create an empty MySQL database named `cargotrace` before running the migrations.

For a **brand-new demo installation only**, run:

```bash
php artisan migrate --seed
```

Start the development server:

```bash
php artisan serve
```

Open the application at:

```text
http://localhost:8000
```

### Demo Accounts

The seeded demo database provides accounts for the following roles:

| Role               | Email                      |
| ------------------ | -------------------------- |
| Administrator      | `admin@cargotrace.test`    |
| Logistics Operator | `operator@cargotrace.test` |
| Customer           | `customer@cargotrace.test` |

The demo seeder uses the password `password` for these sample accounts. This shared credential is intended only for the public demonstration environment; never reuse it for real users or production data. Disable `SHOW_DEMO_ACCOUNTS` and replace demo passwords before repurposing the deployment.

Seed data is synthetic but consistent. It includes sea-freight shipments for the three UAS corridors, global location directory entries, and related shipment records, tracking events, and demo notifications.

**For an existing installation:** run only:

```bash
php artisan migrate
```

Do not run `migrate:fresh`, `migrate:refresh`, or `db:seed` against a database containing records you want to preserve. Use `migrate --seed` only for a new, empty demo database.

## Running the Tests

Run the test suite:

```bash
php artisan test
```

The latest recorded test evidence reports **57 passing tests and 320 assertions** (`docs/test-results.txt`). Rerun the suite in an environment with the required PHP extensions before making a new release.

Tests use an in-memory SQLite database configured in `phpunit.xml`, so they do not require a separate MySQL test database.

### Test Coverage

| Area                                                                                             | Test File                                      |
| ------------------------------------------------------------------------------------------------ | ---------------------------------------------- |
| Login, authentication, API tokens, and role mass-assignment protection                           | `tests/Feature/AuthTest.php`                   |
| Shipment CRUD, validation, authorization, filters, pagination, and role-specific pages           | `tests/Feature/ShipmentTest.php`               |
| Tracking lifecycle, invalid status transitions, chronology, ETA, delay, and current location     | `tests/Feature/TrackingTest.php`               |
| Exception creation, lifecycle, and authorization                                                 | `tests/Feature/ExceptionTest.php`              |
| Master data permissions, dashboard data, notification privacy, and external API failure handling | `tests/Feature/MasterDataAndDashboardTest.php` |
| ETA and delay rules, boundaries, and configurable thresholds                                     | `tests/Unit/EtaServiceTest.php`                |
| Shipment status transition rules                                                                 | `tests/Unit/ShipmentStatusTest.php`            |

### Continuous Integration

The GitHub Actions workflow at `.github/workflows/tests.yml` runs the test suite when changes are pushed to the repository.

## Architecture

CargoTrace follows the Laravel MVC architecture with a service layer:

```text
Browser
   |
   v
Routes + Middleware
   |
   v
Controllers
   |
   +---- Form Requests (validation and authorization)
   |
   v
Service Layer
   |
   +---- Eloquent Models
   |        |
   |        v
   |      MySQL
   |
   +---- Laravel HTTP Client
            |
            v
       Open-Meteo API
```

Business logic is organized into reusable services, including:

- `ShipmentService`
- `TrackingService`
- `EtaService`
- `ExceptionService`
- `DashboardService`
- `GeocodingService`
- `WeatherService`
- `AuditService`
- `NotificationService`

Other architecture details:

- `app/Enums` contains state machines and fixed vocabularies, including `ShipmentStatus` and `ExceptionStatus`.
- Controllers handle HTTP requests while reusable business rules are handled by services.
- Form Requests and Policies provide input validation and authorization.
- Multi-step database writes use transactions. The shipment row is locked while a tracking event is added.

Additional documentation:

- [Architecture](docs/ARCHITECTURE.md)
- [ERD and Data Dictionary](docs/ERD.md)
- [API Documentation](docs/API.md)
- [UAS Scenarios](docs/SCENARIOS.md)

## REST API

The API uses `/api` as its base path and returns JSON responses.

Authentication uses Laravel Sanctum bearer tokens:

```http
Authorization: Bearer <token>
```

Import `docs/CargoTrace.postman_collection.json` into Postman. The Login request stores the authentication token automatically.

### API Endpoints

| Method    | Endpoint                         | Description                                    |
| --------- | -------------------------------- | ---------------------------------------------- |
| POST      | `/api/register`                  | Register a customer account and return a token |
| POST      | `/api/login`                     | Authenticate and return a token                |
| POST      | `/api/logout`                    | Revoke the current token                       |
| GET       | `/api/user`                      | Get the authenticated user                     |
| GET       | `/api/shipments`                 | List shipments with filters and pagination     |
| POST      | `/api/shipments`                 | Create a shipment (staff only)                 |
| GET       | `/api/shipments/{id}`            | View shipment details                          |
| PUT/PATCH | `/api/shipments/{id}`            | Update shipment information                    |
| DELETE    | `/api/shipments/{id}`            | Delete eligible shipments (admin only)         |
| GET/POST  | `/api/shipments/{id}/tracking`   | View or add tracking events                    |
| GET/POST  | `/api/shipments/{id}/exceptions` | View or create shipment exceptions             |
| PATCH     | `/api/exceptions/{id}`           | Update an exception (staff only)               |
| GET       | `/api/carriers`                  | List carriers                                  |
| POST      | `/api/carriers`                  | Create a carrier (admin only)                  |
| GET       | `/api/locations`                 | List locations                                 |
| POST      | `/api/locations`                 | Create a location (admin only)                 |

Shipment list filters include `q`, `status`, `transport_mode`, `scenario_group`, `carrier_id`, `origin_id`, `destination_id`, `from`, `to`, and `delayed`. Sorting and pagination are supported through `sort`, `dir`, `per_page`, and `page`.

### API Response Codes

| Code  | Meaning            |
| ----- | ------------------ |
| `200` | Successful request |
| `201` | Resource created   |
| `401` | Unauthenticated    |
| `403` | Forbidden          |
| `404` | Resource not found |
| `422` | Validation error   |

Validation errors use a consistent JSON structure:

```json
{
  "message": "The given data was invalid.",
  "errors": {}
}
```

Error responses do not expose application stack traces.

## Security

CargoTrace implements the following security measures:

- Password hashing using bcrypt.
- Session authentication and Sanctum token authentication.
- Login rate limiting.
- Role-based authorization through policies, middleware, and form requests.
- Server-side input validation.
- CSRF protection for web forms.
- Blade output escaping and JavaScript escaping for map popups.
- Eloquent and query builder usage for database operations.
- `$fillable` protection against unwanted mass assignment.
- Sensitive fields such as user roles and shipment statuses are not directly mass-assignable.
- `.env` is excluded from Git; only `.env.example` is committed.

Never publish `.env` files, database passwords, API tokens, or other private credentials.

## Deployment

CargoTrace is designed for Laravel-compatible hosting environments, including Docker-based hosting, Railway, Render, and VPS deployment.

**Live Demo:**

[https://cargotrace-production-ae8bbb68.up.railway.app](https://cargotrace-production-ae8bbb68.up.railway.app)

Deployment-related files include:

- `Dockerfile`
- `railway.json`
- `render.yaml`

Step-by-step deployment instructions, GitHub push guidance, and Google indexing information are available in [Deployment Documentation](docs/DEPLOYMENT.md).

Netlify is not suitable for hosting the Laravel backend because it primarily hosts static sites, while CargoTrace requires PHP and a database.

### Manual VPS Installation

1. Install PHP 8.3 and required extensions, including `mbstring`, `xml`, `pdo_mysql`, and `curl`, together with MySQL 8 and Nginx or Apache.

2. Configure the web server document root to point to the Laravel `public/` directory.

3. Install production dependencies:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

4. Configure `.env` with production values, including:

   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.example
   ```

5. Generate the application key if this is a new installation:

   ```bash
   php artisan key:generate
   ```

6. Run migrations:

   ```bash
   php artisan migrate --force
   ```

7. Cache application configuration and routes:

   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

8. Ensure `storage/` and `bootstrap/cache/` are writable by the web server.

Only run seeders when intentionally preparing a brand-new demo database. Do not seed over an existing production database.

## Known Limitations & Future Work

- The current application focuses on sea freight. Additional transportation modes may be considered in future development.
- Shipment location updates depend on available tracking events and location data.
- Leaflet, Chart.js, and fonts are loaded from external CDNs. Self-hosting these assets would improve offline or restricted-network support.
- Weather information is informational and is not used to predict shipment delays.
- Open-Meteo's free tier is subject to its usage terms and is intended for non-commercial use.
- OpenStreetMap tile services have usage policies and are not intended for unrestricted heavy production traffic.
- Email notifications and automated deployment pipelines are not included in the current UAS scope.

See [ATTRIBUTION.md](ATTRIBUTION.md) for libraries, external services, and AI-assistance notes.

## Author

Developed as a **Web Programming 2 Final Project (UAS)**.

**Project:** CargoTrace — Global Shipment Visibility & Tracking Platform


## AI Assistance & Development Tools

- **ChatGPT (OpenAI):** Used to assist with planning, understanding requirements, debugging, code review, and documentation.
- **CloudAI:** Used as an additional AI-assisted development and problem-solving tool.

These tools supported the development process and are not integrated runtime features of CargoTrace.
