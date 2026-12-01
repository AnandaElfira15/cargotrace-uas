# Global scenarios and route configuration

CargoTrace keeps all three assignment scenarios in one deployment. Every shipment carries a `scenario_group` value (`GROUP_A`, `GROUP_B`, or `GROUP_C`). The value determines the route corridor, delay threshold and dashboard KPI. The additional `REGIONAL` profile is reserved for domestic land-freight demo records and does not replace any of the three assessed scenarios.

| Field | Group A | Group B | Group C |
|---|---|---|---|
| Corridor | Southeast Asia → Europe | Asia → North America | Southeast Asia → Australia |
| Threshold | 12 hours | 18 hours | 24 hours |
| Main exception | `CUSTOMS_HOLD` | `WEATHER_DELAY` | `DOCUMENTATION_ISSUE` |
| KPI | On-time delivery rate | Average delay duration | Exception resolution time |

**Additional profile:** Regional / domestic land freight uses an 18-hour threshold, `PORT_CONGESTION` as its sample exception, and average delay duration as its dashboard KPI.

## Delay calculation

`delay_hours = max(0, ETA - expected_arrival)`

The exact delay is always stored. A shipment is considered **delayed only when `delay_hours >= threshold_hours`** for its selected scenario:

- Group A: delayed at 12 hours or more.
- Group B: delayed at 18 hours or more.
- Group C: delayed at 24 hours or more.

Severity is a separate descriptive band: 0–6 hours is `LOW`; above 6 hours through the scenario threshold is `MEDIUM`; above the threshold is `HIGH`. Therefore, a shipment can have a positive delay without yet being counted as delayed. Dashboard totals, filters, priority lists, API `is_delayed`, and delay notifications all use the same threshold trigger.

The rule is deterministic and implemented in `app/Services/EtaService.php` and `app/Models/Shipment.php`. Route validation checks the selected corridor for known geographic locations. The primary exception type is preselected from the selected scenario, while other exception types remain available for additional real-world issues.

## Global location directory

Locations store:
- `country` and ISO 3166-1 alpha-2 `country_code`
- `continent`
- IANA `timezone` (for example `Asia/Jakarta`, `Europe/Amsterdam`)
- `latitude` and `longitude`
- location type (`PORT`, `AIRPORT`, `WAREHOUSE`, `CITY`)

Seed data includes the three required corridors and additional directory examples across Africa, South America, the Middle East and South Asia. The map uses a world-scale initial view; actual route geometry remains demonstrative between recorded origin, destination and tracking points.

## API

Shipment create/update requires `scenario_group` on full requests; `PATCH` may omit it to keep the existing group. The shipment list endpoint accepts `scenario_group=GROUP_A|GROUP_B|GROUP_C|REGIONAL` as a server-side filter. API delay data includes the exact `hours`, the selected `threshold_hours`, and `is_delayed`.
