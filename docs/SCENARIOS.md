# Global scenarios and route configuration

CargoTrace keeps all three assignment scenarios in one deployment. Every shipment carries a `scenario_group` value (`GROUP_A`, `GROUP_B`, or `GROUP_C`). The value determines the route corridor, the group delay threshold and the dashboard KPI.

| Field | Group A | Group B | Group C |
|---|---|---|---|
| Corridor | Southeast Asia → Europe | Asia → North America | Southeast Asia → Australia |
| Group delay threshold (parameter) | 12 hours | 18 hours | 24 hours |
| Main exception | `CUSTOMS_HOLD` | `WEATHER_DELAY` | `DOCUMENTATION_ISSUE` |
| KPI | On-time delivery rate | Average delay duration | Exception resolution time |

## Delay calculation

`delay_hours = max(0, ETA - expected_arrival)`

The exact delay is always stored. Following the project brief, a shipment is **delayed as soon as its ETA is later than its expected arrival** (`delay_hours > 0`). Cancelled shipments are never delayed.

**Severity bands** (global, configurable with `DELAY_LOW_MAX_HOURS` and `DELAY_MEDIUM_MAX_HOURS`):

| Delay | Severity |
|---|---|
| 0 – 6 hours | `LOW` |
| above 6 hours, up to 24 hours | `MEDIUM` |
| above 24 hours | `HIGH` |

**Group threshold.** Each scenario group has its own threshold parameter (Group A: 12 h, Group B: 18 h, Group C: 24 h), defined in `config/cargotrace.php`. It does not decide whether a shipment is delayed. It is stored per group and reported by the API as `threshold_hours`, together with `exceeds_threshold`, which is `true` once `delay_hours >= threshold_hours`.

Dashboard totals, filters, priority lists, API `is_delayed`, and delay notifications all use the same trigger (ETA later than expected arrival). The reason text on the shipment page shows the values used: ETA, expected arrival, delay hours, severity band and the group threshold.

The rule is deterministic and implemented in `app/Services/EtaService.php` and `app/Models/Shipment.php`. Route validation checks the selected corridor for known geographic locations. The primary exception type is preselected from the selected scenario, while other exception types remain available for additional real-world issues.

## Global location directory

Locations store:
- `country` and ISO 3166-1 alpha-2 `country_code`
- `continent`
- IANA `timezone` (for example `Asia/Jakarta`, `Europe/Amsterdam`)
- `latitude` and `longitude`
- location type (`PORT`, `AIRPORT`, `WAREHOUSE`, `CITY`); the shipment form currently offers sea ports only

Seed data includes the three required corridors and additional directory examples across Africa, South America, the Middle East and South Asia. The map uses a world-scale initial view; actual route geometry remains demonstrative between recorded origin, destination and tracking points.

## API

Shipment create/update requires `scenario_group` on full requests; `PATCH` may omit it to keep the existing group. The shipment list endpoint accepts `scenario_group=GROUP_A|GROUP_B|GROUP_C` as a server-side filter. API delay data includes the exact `hours`, `is_delayed`, `severity`, the group `threshold_hours` and `exceeds_threshold`.