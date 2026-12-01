# ERD & data dictionary

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id (1:N)"
    users ||--o{ shipments : "created_by (1:N)"
    carriers ||--o{ shipments : "carrier_id (1:N)"
    locations ||--o{ shipments : "origin_id (1:N)"
    locations ||--o{ shipments : "destination_id (1:N)"
    shipments ||--o{ shipment_items : "has many"
    shipments ||--o{ tracking_events : "has many (history)"
    shipments ||--o{ shipment_exceptions : "has many"
    locations ||--o{ tracking_events : "location_id (optional)"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ notifications : "has many"
    shipments ||--o{ notifications : "optional"
    users ||--o{ audit_logs : "actor"
```

## Design decisions

- **shipments → tracking_events is 1:N** and append-only: history is never overwritten, so the timeline can be rebuilt and audited. Current location/status are derived from the newest valid event.
- **Two FKs from shipments to locations** (origin/destination) and to users (customer/creator) keep roles explicit.
- **Delay columns on shipments** (`delay_hours`, `delay_severity`, `delay_reason`) are a denormalised cache recomputed by `EtaService` on every relevant change, so list filters and the dashboard stay fast and sortable.
- **Foreign keys use `restrict`** for master data (carriers, locations, customers) so referenced data cannot be deleted; child rows (items, events, exceptions) cascade with the shipment.
- **No soft deletes**: deletion is limited to CREATED/CANCELLED shipments and is recorded in `audit_logs`.
- **Indexes**: `shipments(status)`, `(expected_arrival)`, `(customer_id,status)`, `(delay_hours)`, unique `shipment_number`; `tracking_events(shipment_id, occurred_at)`; `shipment_exceptions(status, severity)`; `notifications(user_id, read_at)`; `audit_logs(entity_type, entity_id)`.

## Data dictionary

**users** — `id`, `name`, `email` (unique), `password` (hashed), `role` (`admin|operator|customer`), `company`, timestamps.
**carriers** — `id`, `name`, `code` (unique), `transport_mode` (`SEA|AIR|LAND`), `contact_email`, `is_active`, timestamps.
**locations** — `id`, `name`, `city`, `country`, `country_code` (ISO alpha-2), `continent`, `timezone` (IANA), `type` (`PORT|AIRPORT|WAREHOUSE|CITY`), `latitude` / `longitude` (decimal 10,7), unique(`name`,`country`).
**shipments** — `shipment_number` (unique, `CT-YYMM-NNNN`), `scenario_group` (`GROUP_A|GROUP_B|GROUP_C`), `transport_mode` (`SEA|AIR|LAND`), `customer_id`, `carrier_id`, `origin_id`, `destination_id`, `created_by`, `cargo_type`, `weight_kg`, `volume_cbm`, `expected_departure`, `expected_arrival`, `estimated_arrival` (ETA), `actual_arrival`, `status`, `delay_hours`, `delay_severity`, `delay_reason`.
**shipment_items** — `shipment_id`, `description`, `quantity`, `weight_kg`.
**tracking_events** — `shipment_id`, `event_type` (`CREATED|BOOKED|PICKED_UP|IN_TRANSIT|DELIVERED|CANCELLED|CHECKPOINT|EXCEPTION`), `occurred_at`, `location_id?`, `location_name?`, `latitude?`, `longitude?`, `description`, `is_exception`, `created_by`.
**shipment_exceptions** — `shipment_id`, `type`, `severity` (`LOW|MEDIUM|HIGH`), `status` (`OPEN|INVESTIGATING|RESOLVED`), `description`, `detected_at`, `resolved_at?`, `resolution_note`, `reported_by`.
**notifications** — `user_id`, `shipment_id?`, `type` (`status|delay|exception|shipment`), `title`, `message`, `read_at?`.
**audit_logs** — `user_id?`, `action` (e.g. `shipment.created`), `entity_type`, `entity_id`, `old_values` (json), `new_values` (json), `ip_address`, `created_at`.
**personal_access_tokens** — Sanctum API tokens.
