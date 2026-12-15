# Data model

Drawn from `database/migrations/`. Times are stored in UTC.

```mermaid
erDiagram
    USERS ||--o{ APPOINTMENTS : "books (optional)"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "holds"
    EMPLOYEES ||--o{ EMPLOYEE_SERVICE : "offers"
    SERVICES ||--o{ EMPLOYEE_SERVICE : "is offered by"
    EMPLOYEES ||--o{ SCHEDULES : "works"
    EMPLOYEES ||--o{ SCHEDULE_EXCLUSIONS : "is off"
    EMPLOYEES ||--o{ APPOINTMENTS : "serves"
    SERVICES ||--o{ APPOINTMENTS : "is booked as"

    USERS {
        bigint id PK
        string name
        string email UK
        boolean is_admin "default false"
        string password "hashed"
        timestamps created_updated
    }
    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        morphs tokenable "Sanctum: the user"
        string token UK "SHA-256 of the token"
        timestamp expires_at
    }
    EMPLOYEES {
        bigint id PK
        string name
        string slug UK
        string profile_photo_url "nullable URL"
    }
    SERVICES {
        bigint id PK
        string title
        string slug UK
        bigint duration "minutes"
        bigint price "cents"
    }
    EMPLOYEE_SERVICE {
        bigint id PK
        bigint employee_id FK
        bigint service_id FK
    }
    SCHEDULES {
        bigint id PK
        bigint employee_id FK
        date starts_at "valid from"
        date ends_at "valid to"
        time monday_starts_at "one pair per weekday, null = off"
        time monday_ends_at
        time sunday_starts_at "tuesday to saturday the same"
        time sunday_ends_at
    }
    SCHEDULE_EXCLUSIONS {
        bigint id PK
        bigint employee_id FK
        timestamp starts_at
        timestamp ends_at
    }
    APPOINTMENTS {
        bigint id PK
        uuid uuid "public reference, indexed"
        bigint employee_id FK
        bigint service_id FK
        bigint user_id FK "null for guests"
        datetime starts_at
        datetime ends_at "starts_at + service duration"
        string name
        string email "indexed"
        string status "pending, confirmed, canceled, completed, no_show"
        timestamp canceled_at
        timestamp rescheduled_at
    }
```

## What the keys and indexes are for

| Table | Key or index | Why |
|-------|--------------|-----|
| `appointments` | `uuid` (index) | The public reference. Integer ids never leave the API, so bookings cannot be counted or guessed |
| `appointments` | `email`, `status`, `starts_at` (indexes) | Guest lookup by email, admin filters, and the reminder query on `starts_at` |
| `appointments` | `user_id` nullable, `nullOnDelete` | Guests book with no account; deleting a user keeps their bookings |
| `schedules`, `schedule_exclusions` | `(employee_id, starts_at, ends_at)` | The availability query reads them by employee and date range |
| `employees`, `services` | `slug` unique | Readable URLs for the frontend |
| `users` | `email` unique | One account per email |

Double booking is prevented by the employee row lock in `LocksEmployee`, not by a unique key: overlapping appointments can start at different times, which a unique `(employee_id, starts_at)` would not catch. See [FLOWS.md](FLOWS.md#3-two-requests-race-for-the-same-slot).

Laravel's own `password_reset_tokens`, `failed_jobs` and `jobs` tables exist too and are left out of the diagram.
