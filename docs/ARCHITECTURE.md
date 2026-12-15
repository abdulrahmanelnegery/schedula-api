# Architecture

## The system

How the pieces run with `docker compose up` (see the README for the steps). The Angular frontend lives in its own repository, [schedula](https://github.com/abdulrahmanelnegery/schedula).

```mermaid
flowchart LR
    WEB["Angular frontend<br/>(schedula repo)"] -->|"JSON over HTTP, Bearer token"| APP
    subgraph Docker Compose
        APP["app<br/>php artisan serve :8000"]
        WORKER["worker<br/>queue:work"]
        SCHED["scheduler<br/>schedule:work"]
        MYSQL[("MySQL 8")]
        REDIS[("Redis<br/>queue and cache")]
        MAILPIT["Mailpit<br/>SMTP 1025, UI 8025"]
    end
    APP --> MYSQL
    APP -->|"queue email jobs"| REDIS
    SCHED -->|"daily 08:00: reminders"| REDIS
    REDIS --> WORKER
    WORKER --> MYSQL
    WORKER -->|SMTP| MAILPIT
```

Locally without Docker the same code runs on SQLite with `php artisan serve`; tests always use in-memory SQLite.

## The modules and how they talk

Code is split by business area under `app/Domain`. The HTTP layer only turns requests into typed input and models into JSON.

```mermaid
flowchart TD
    subgraph HTTP["app/Http: input and output only"]
        MW["Middleware<br/>auth:sanctum, EnsureUserIsAdmin"]
        FR["Form requests<br/>CreateAppointmentRequest, Upsert*Request"]
        CT["Controllers<br/>Booking, Customer, Admin, Auth"]
        RS["API resources<br/>AppointmentResource, ServiceResource, ..."]
    end

    subgraph Booking["Domain/Booking"]
        ACT["Actions<br/>BookAppointment, RescheduleAppointment,<br/>CancelAppointment, ChangeAppointmentStatus"]
        LK["LocksEmployee<br/>(SELECT ... FOR UPDATE)"]
        IF["Contracts/SlotAvailability<br/>(interface)"]
        IMP["ScheduleSlotAvailability<br/>uses ScheduleAvailability"]
        EV["Events<br/>AppointmentBooked, Rescheduled, Canceled"]
        LS["QueueAppointmentEmails<br/>(event subscriber)"]
    end

    subgraph Others["Other modules"]
        STAFF["Domain/Staff<br/>SaveEmployee, DeleteEmployee"]
        CAT["Domain/Catalog<br/>SaveService, DeleteService"]
        REP["Domain/Reporting<br/>DashboardStats (read only)"]
        SH["Domain/Shared<br/>BusinessRuleViolation 422, ResourceInUse 409"]
    end

    MODELS[("app/Models<br/>Eloquent")]
    JOBS["app/Jobs + app/Mail<br/>queued emails"]
    HANDLER["app/Exceptions/Handler<br/>maps domain exceptions to 422 / 409"]

    MW --> CT
    FR -->|"BookingData DTO"| CT
    CT --> ACT
    CT --> STAFF
    CT --> CAT
    CT --> REP
    CT -->|"slot list"| IF
    CT --> RS
    ACT --> LK
    ACT --> IF
    IF -.->|"bound in AppServiceProvider"| IMP
    ACT --> EV
    EV --> LS
    LS --> JOBS
    ACT --> MODELS
    STAFF --> MODELS
    CAT --> MODELS
    REP --> MODELS
    IMP --> MODELS
    ACT -.->|throws| SH
    STAFF -.->|throws| SH
    CAT -.->|throws| SH
    SH -.-> HANDLER
```

Rules the code keeps:

- **A controller calls one action or query and returns a resource.** No business rules live in controllers. The two exceptions are schedule and exclusion CRUD, which have no rules beyond validation, so their controllers write the models directly.
- **Booking depends on an interface.** `BookAppointment`, `RescheduleAppointment` and `AvailabilityController` ask `SlotAvailability`; swapping the rules (buffers, holidays) is one new class and one binding. `SlotAvailabilityStrategyTest` swaps in a fake to prove it.
- **Side effects go through events.** Actions raise an event after the write commits, and the subscriber queues the email. Booking code never touches mail.
- **Failures are typed.** Actions throw `BusinessRuleViolation` (422) or `ResourceInUse` (409); the exception handler is the one place that turns them into HTTP.
- **Reporting only reads.**

## Patterns and where they live

| Pattern | Where | Why |
|---------|-------|-----|
| Action (command) | `app/Domain/*/Actions` | One class per use case, callable from a controller, a job or a command |
| Strategy + dependency injection | `SlotAvailability` → `ScheduleSlotAvailability`, bound in `AppServiceProvider` | Availability rules change without touching booking |
| Observer (events + subscriber) | `Domain/Booking/Events`, `QueueAppointmentEmails`, registered in `EventServiceProvider` | Email stays out of the booking rules |
| Data transfer object | `BookingData`, built by `CreateAppointmentRequest::toBookingData()` | Typed, immutable input instead of an array |
| Query object | `DashboardStats` | Reads kept apart from writes |
| Pessimistic lock in a transaction | `LocksEmployee` | No double booking under concurrent requests |
| Exception hierarchy | `Domain/Shared/Exceptions`, `SlotUnavailable extends BusinessRuleViolation` | Each failure carries its own HTTP meaning |

## Request lifecycle

```mermaid
flowchart LR
    R["HTTP request"] --> K["Kernel: api middleware group"]
    K --> RT["routes/api.php<br/>prefix v1"]
    RT --> MW["auth:sanctum / admin<br/>where the route needs it"]
    MW --> FR["Form request validates<br/>422 on bad input"]
    FR --> C["Controller"]
    C --> D["Domain action or query"]
    D --> RES["API resource → JSON"]
    D -.->|"domain exception"| H["Handler → 422 / 409"]
```
