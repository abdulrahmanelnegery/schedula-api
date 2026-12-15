# Flows

Each diagram follows the code it names. GitHub draws them from the Mermaid source, so they stay editable as text.

## 1. A guest books a slot

`POST /api/v1/appointments`. The check and the insert run in one transaction that locks the employee row. The email is queued only after the transaction commits.

```mermaid
sequenceDiagram
    autonumber
    actor G as Guest
    participant C as AppointmentController
    participant R as CreateAppointmentRequest
    participant B as BookAppointment
    participant A as SlotAvailability
    participant DB as Database
    participant Q as Queue

    G->>C: POST /appointments {employee_id, service_id, starts_at, name, email}
    C->>R: validate
    alt fields missing or invalid
        R-->>G: 422 with field errors
    end
    R->>B: handle(BookingData)
    B->>DB: BEGIN
    B->>DB: SELECT employee ... FOR UPDATE (with schedules and exclusions)
    B->>DB: does the employee offer the service?
    B->>A: isAvailable(employee, service, starts_at)
    alt not offered, or not free
        B->>DB: ROLLBACK
        B-->>G: SlotUnavailable, mapped to 422 by the exception handler
    else free
        B->>DB: INSERT appointment (status pending, new uuid)
        B->>DB: COMMIT
        B->>Q: AppointmentBooked, QueueAppointmentEmails queues SendBookingConfirmation
        B-->>G: 201 {uuid, status, starts_at, ends_at, employee, service}
    end
```

## 2. How free times are worked out

`ScheduleAvailability` (with [spatie/period](https://github.com/spatie/period)) builds the free periods for a day; `ScheduleSlotAvailability` turns them into start times one service length apart. Booking and rescheduling ask the same class, so the API never accepts a time it would not list.

```mermaid
flowchart TD
    S["Schedule that covers the date<br/>(hours for that weekday)"] --> P["Free period:<br/>opening time to closing time minus the service duration"]
    P --> X["Subtract each schedule exclusion"]
    X --> N["Subtract the time already past today"]
    N --> AP["Subtract every active appointment,<br/>widened by the service duration before it"]
    AP --> F{"Booking or listing?"}
    F -->|"GET availability"| L["Start times every service-length<br/>inside the free periods"]
    F -->|"book or reschedule"| C["Is starts_at inside a free period?"]
    I["Reschedule only:<br/>ignore the appointment being moved"] -.-> AP
```

## 3. Two requests race for the same slot

`LocksEmployee` takes `SELECT ... FOR UPDATE` on the employee row, so the second transaction waits until the first commits and then sees the slot as taken. Measured against MySQL: 10 parallel requests for one slot gave 1 booking and 9 `422`.

```mermaid
sequenceDiagram
    participant R1 as Request 1
    participant DB as MySQL
    participant R2 as Request 2

    R1->>DB: BEGIN, lock employee 1
    R2->>DB: BEGIN, lock employee 1
    Note over R2,DB: waits for the lock
    R1->>DB: slot free, INSERT, COMMIT
    DB-->>R2: lock granted
    R2->>DB: slot now overlaps an appointment
    R2->>DB: ROLLBACK
    Note over R1,R2: one booking (201), one refusal (422)
```

## 4. A customer reschedules

`POST /api/v1/my/appointments/{uuid}/reschedule`. Ownership comes first, then the rules, then the same locked availability check.

```mermaid
sequenceDiagram
    autonumber
    actor U as Customer
    participant M as auth:sanctum
    participant C as MyAppointmentController
    participant RA as RescheduleAppointment
    participant DB as Database

    U->>M: Bearer token
    alt no or bad token
        M-->>U: 401
    end
    M->>C: reschedule(uuid, starts_at)
    C->>DB: the caller's appointments where uuid = ?
    alt not theirs
        C-->>U: 404
    end
    C->>RA: handle(appointment, starts_at)
    alt canceled, past, or same time
        RA-->>U: 422 with the reason
    end
    RA->>DB: BEGIN, lock employee, check the new time (ignoring this appointment)
    alt taken
        RA-->>U: 422 slot not available
    else free
        RA->>DB: UPDATE starts_at, ends_at, rescheduled_at, COMMIT
        RA-->>U: 200, and AppointmentRescheduled queues the email
    end
```

## 5. Appointment status

The customer can only cancel, and only before the start time. The admin endpoint accepts any of the five statuses; the usual path is drawn here.

```mermaid
stateDiagram-v2
    [*] --> pending: booked
    pending --> confirmed: admin confirms
    pending --> canceled: customer or admin
    confirmed --> canceled: customer or admin
    confirmed --> completed: admin, after the visit
    confirmed --> no_show: admin
    canceled --> [*]
    completed --> [*]
    no_show --> [*]
```

A canceled appointment frees its slot at once: the availability query skips canceled rows. Cancelling, by either side, raises `AppointmentCanceled` once and emails the customer.

## 6. Emails and reminders

All email goes through the queue, so no request waits for a mail server.

```mermaid
flowchart LR
    BA["BookAppointment"] -->|AppointmentBooked| L["QueueAppointmentEmails"]
    RA["RescheduleAppointment"] -->|AppointmentRescheduled| L
    CA["CancelAppointment /<br/>ChangeAppointmentStatus"] -->|AppointmentCanceled| L
    L --> J1["SendBookingConfirmation"]
    L --> J2["SendRescheduleNotification"]
    L --> J3["SendCancellationNotification"]
    SCH["Scheduler, daily 08:00"] --> CMD["appointments:send-reminders<br/>pending or confirmed, starting in 23 to 25 h"]
    CMD --> J4["SendReminderNotification"]
    J1 & J2 & J3 & J4 --> Q[("Queue: Redis in Docker")]
    Q --> W["queue:work"] --> MAIL["Mail"]
```

## 7. Who may call what

```mermaid
flowchart TD
    REQ["Request to /api/v1"] --> PUB{"Public route?<br/>services, employees, availability,<br/>book, look up"}
    PUB -->|yes| OK1["Handled; a token, if sent, links a booking to its customer"]
    PUB -->|no| T{"auth:sanctum:<br/>valid token?"}
    T -->|no| E401["401"]
    T -->|yes| AD{"/admin route?"}
    AD -->|no| OWN["/my routes: only the caller's appointments,<br/>anyone else's uuid is 404"]
    AD -->|yes| ISA{"user.is_admin?"}
    ISA -->|no| E403["403 Forbidden."]
    ISA -->|yes| OK2["Admin controllers"]
```

## 8. Password reset

```mermaid
sequenceDiagram
    actor U as User
    participant API as AuthController
    participant PB as Password broker
    participant Mail as Mail

    U->>API: POST /auth/forgot-password {email}
    API->>PB: sendResetLink(email)
    PB-->>Mail: link to FRONTEND_URL/reset-password, at most once a minute
    API-->>U: 200, the same message whether or not the email has an account
    U->>API: POST /auth/reset-password {token, email, password}
    API->>PB: reset
    alt token valid
        PB->>PB: save the new password, delete every API token
        API-->>U: 200 Password reset successfully.
    else wrong or expired
        API-->>U: 422
    end
```
