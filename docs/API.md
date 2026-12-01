# API reference

See the endpoint table in the README and import `CargoTrace.postman_collection.json`.

## Example

```bash
# login
curl -s -X POST http://localhost:8000/api/login -H 'Content-Type: application/json' \
  -d '{"email":"operator@cargotrace.test","password":"password"}'

# add a tracking event
curl -s -X POST http://localhost:8000/api/shipments/1/tracking \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"event_type":"CHECKPOINT","occurred_at":"2026-11-20 08:00:00","location_name":"Colombo","latitude":6.93,"longitude":79.84,"estimated_arrival":"2026-12-20 10:00:00"}'
```

## Error format

```json
{ "message": "The given data was invalid.", "errors": { "event_type": ["Invalid status transition CREATED -> DELIVERED. Allowed: BOOKED, CANCELLED."] } }
```

| Code | Meaning |
|---|---|
| 401 | Missing/invalid token |
| 403 | Authenticated but not allowed (e.g. customer creating a shipment, or reading another customer's shipment) |
| 404 | Resource not found |
| 422 | Validation or business-rule violation (invalid transition, event earlier than the last event, terminal shipment) |

`transport_mode` (`SEA|AIR|LAND`, default `SEA`) is optional on `POST /api/shipments`; the carrier must operate that mode (422 otherwise). `scenario_group` (`GROUP_A|GROUP_B|GROUP_C|REGIONAL`) is required for full create/update requests; partial `PATCH` requests may omit it to retain the current group. `REGIONAL` is reserved for local land-freight demo records. It selects the corridor and delay trigger (a shipment is delayed at or above 12/18/24 hours for A/B/C). Exact delay hours are still returned separately from the trigger status. `GET /api/shipments?transport_mode=AIR&scenario_group=GROUP_C` filters by mode and scenario. Location resources accept `country_code`, `continent` and IANA `timezone` metadata.

## Tracking event types

`BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED, CANCELLED` (status changes, validated) and `CHECKPOINT` (location update while PICKED_UP/IN_TRANSIT).
`EXCEPTION` events are created through the exceptions endpoints. Optional `estimated_arrival` updates the ETA and re-runs the delay rule.
