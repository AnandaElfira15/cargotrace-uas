# Architecture

```mermaid
flowchart LR
    B[Browser / Postman] --> R[Routes + Middleware<br/>auth, role, throttle]
    R --> C[Controllers<br/>web + Api]
    C --> V[FormRequests<br/>validation + authorization]
    C --> P[Policies]
    C --> S[Service layer]
    S --> M[Eloquent models]
    M --> DB[(MySQL)]
    S --> H[HTTP Client]
    H --> X[Open-Meteo<br/>geocoding / weather]
    S --> A[AuditService]
    S --> N[NotificationService]
```

## Adding a tracking event (sequence)

```mermaid
sequenceDiagram
    participant U as Operator
    participant C as TrackingController
    participant R as TrackingEventRequest
    participant T as TrackingService
    participant E as EtaService
    U->>C: POST /shipments/{id}/tracking
    C->>R: validate + authorize(track)
    R-->>C: validated data
    C->>T: addEvent()
    T->>T: lock shipment, check terminal / transition / chronology
    T->>T: insert tracking_event, update status
    T->>E: apply() recompute delay
    T->>T: audit log + notifications
    T-->>C: event
    C-->>U: redirect to timeline
```
