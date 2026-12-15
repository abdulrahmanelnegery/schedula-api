# Schedula — API

REST API for Schedula, a full-stack appointment booking platform. Supports any service-based business — clinics, salons, consultancies, fitness studios.

[![CI](https://github.com/abdulrahmanelnegery/schedula-api/actions/workflows/ci.yml/badge.svg)](https://github.com/abdulrahmanelnegery/schedula-api/actions/workflows/ci.yml)

**Stack:** Laravel 12 · PHP 8.2 · MySQL (production) · SQLite (dev and tests) · Redis queue · Sanctum · Pest

**Frontend:** [schedula](https://github.com/abdulrahmanelnegery/schedula) — Angular 20

---

## What It Does

- Employees offer services with defined durations and prices
- Each employee has a working schedule (per-day hours) and blockable time exclusions
- Customers browse services, pick an employee, and see real available time slots
- Guests can book without an account (name + email only)
- Authenticated customers can view and cancel their appointments
- Admins manage employees, services, schedules, exclusions, and all appointments
- Email notifications sent on booking, cancellation, and 24h before the appointment
- Admin stats dashboard — today's count, week revenue, busiest employees

---

## Screenshots

Captured from the API running locally on the seeded demo data. The commands are the ones that ran (`$API` is `http://localhost:8000/api/v1`; the `Accept: application/json` header is left out to keep lines short), and the responses are real.

**A guest checks free times, books, and the same slot is then refused and gone from the list.**

![Guest booking and a refused second booking](docs/screenshots/api-booking-and-conflict.png)

**A customer sees only their own appointments, a customer token cannot open the admin stats, the admin can, and a booking reference needs the right email.**

![Customer, admin and guest lookup](docs/screenshots/api-roles-and-lookup.png)

There are no screenshots of the web screens here: the frontend lives in the [schedula](https://github.com/abdulrahmanelnegery/schedula) repository.

---

## Documentation

| Document | What is in it |
|----------|---------------|
| [User stories](docs/USER-STORIES.md) | Guest, customer and admin stories, each with acceptance checks and the tests behind it |
| [Flows](docs/FLOWS.md) | Diagrams: booking, how free times are worked out, the race for one slot, reschedule, status changes, emails, access rules, password reset |
| [Architecture](docs/ARCHITECTURE.md) | The running system, the modules and how they call each other, the patterns, the request lifecycle |
| [Data model](docs/DATA-MODEL.md) | ER diagram from the migrations and what each key and index is for |
| [Tests](docs/TESTS.md) | What the 52 tests prove, measured, plus a concurrency run against MySQL |
| [API reference](docs/API.md) | Every endpoint with request and response examples |
| [Deployment](docs/DEPLOYMENT.md) | Production stack, Nginx, Supervisor, CI/CD |
| [Roadmap](docs/ROADMAP.md) | Phases from current state to production |

---

## How Booking Stays Correct

- **Availability is computed, not stored.** For a day, the engine starts from the employee's working hours, subtracts schedule exclusions, the time already past, and every active appointment, using [spatie/period](https://github.com/spatie/period). What is left are the valid start times for the chosen service's duration.
- **One check for every write.** Booking and rescheduling go through the same availability check as the slot list, so the API never accepts a time it would not have offered. A reschedule ignores the appointment being moved.
- **No double booking under load.** The check and the insert run in one transaction that locks the employee row (`SELECT ... FOR UPDATE`), so concurrent requests for the same slot are handled one at a time. Against MySQL, 10 parallel requests for one slot gave 1 booking and 9 `422` answers, five rounds out of five ([measured](docs/TESTS.md#concurrent-bookings-against-mysql)).
- **Emails never block a request.** Confirmation, cancellation, reschedule and 24 hour reminder emails are queued jobs (Redis in Docker), sent by a separate worker.
- **Password reset does not reveal accounts.** `forgot-password` gives the same answer for known, unknown and throttled emails, and a reset revokes every existing token.

---

## Architecture

The code is split by business area. Each module under `app/Domain` owns its rules, and the HTTP layer only translates requests and responses.

```
app/
├── Domain/
│   ├── Booking/          book, reschedule, cancel, change status, availability
│   │   ├── Actions/      BookAppointment, RescheduleAppointment, CancelAppointment, ChangeAppointmentStatus
│   │   ├── Availability/ ScheduleAvailability (period maths), ScheduleSlotAvailability
│   │   ├── Contracts/    SlotAvailability (the interface the rest of the app uses)
│   │   ├── Data/         BookingData (validated booking request)
│   │   ├── Enums/        AppointmentStatus
│   │   ├── Events/       AppointmentBooked, AppointmentRescheduled, AppointmentCanceled
│   │   ├── Exceptions/   SlotUnavailable
│   │   └── Listeners/    QueueAppointmentEmails
│   ├── Staff/            SaveEmployee, DeleteEmployee
│   ├── Catalog/          SaveService, DeleteService
│   ├── Reporting/        DashboardStats (read only)
│   └── Shared/           BusinessRuleViolation (422), ResourceInUse (409)
├── Http/                 controllers, form requests, resources: input and output only
├── Models/               Eloquent models shared by the modules
├── Jobs/ and Mail/       queued emails
```

**How the modules talk to each other**

- **Controllers call one action and return a resource.** A form request turns input into a typed object (`BookingData`), the action applies the rules, and the controller shapes the JSON. Controllers hold no business logic.
- **Booking asks an interface, not the maths.** Actions and the slot endpoint depend on `SlotAvailability`. `AppServiceProvider` binds it to `ScheduleSlotAvailability`, so a different rule set (buffers between bookings, holidays) is one new class and one binding. A test swaps in a fake strategy to prove it.
- **Side effects go through events.** Actions raise `AppointmentBooked`, `AppointmentRescheduled` or `AppointmentCanceled` after the transaction commits. `QueueAppointmentEmails` listens and queues the email jobs, so booking code never touches mail.
- **Rules fail with domain exceptions.** Actions throw `BusinessRuleViolation` or `ResourceInUse`; `app/Exceptions/Handler.php` is the one place that maps them to `422` and `409`.
- **Reporting only reads.** `DashboardStats` queries booking data and never writes it.

**Design patterns used, and where**

| Pattern | Where | Why |
|---------|-------|-----|
| Action (command) | `Domain/*/Actions` | One class per use case, easy to test and reuse from a controller, a job or a command |
| Strategy + dependency injection | `SlotAvailability` → `ScheduleSlotAvailability` | Availability rules can change without touching booking |
| Observer (events and a subscriber) | `Domain/Booking/Events`, `QueueAppointmentEmails` | Emails stay out of the booking rules |
| Data transfer object | `BookingData`, built by `CreateAppointmentRequest::toBookingData()` | A typed, immutable input instead of a raw array |
| Query object | `DashboardStats` | Read logic kept apart from writes |
| Pessimistic lock in a transaction | `LocksEmployee` | No double booking under concurrent requests |

Models stay in `app/Models` because Laravel's factories and relations expect them there, and every module reads them. Style is enforced by [Pint](https://laravel.com/docs/pint) in CI.

---

## API Overview

All endpoints are versioned under `/api/v1/`.

| Group | Endpoints | Auth |
|-------|-----------|------|
| Auth | register, login, logout, me, forgot-password, reset-password | mixed |
| Public | services, employees, availability, book appointment, guest lookup | none |
| Customer | my appointments (list, view, cancel, reschedule) | Sanctum token |
| Admin | employees CRUD, services CRUD, schedules CRUD, exclusions CRUD, appointments, stats | Sanctum + admin |

Full endpoint reference → [`docs/API.md`](docs/API.md)

---

## Run It

### Without Docker (SQLite)

Needs PHP 8.2+ and Composer.

```bash
git clone https://github.com/abdulrahmanelnegery/schedula-api.git
cd schedula-api

composer install
cp .env.example .env
php artisan key:generate

# SQLite for local dev (the default in .env.example)
touch database/database.sqlite
php artisan migrate --seed   # 3 employees, 5 services, 20 demo appointments

php artisan serve            # http://localhost:8000
php artisan queue:work       # in a second shell, to send the queued emails
```

**Demo logins** (local seed data only): `admin@demo.com` and `customer@demo.com`, both with the password `password`.

### With Docker (MySQL, Redis, worker, scheduler, Mailpit)

Set `DOCKER_DB_USERNAME`, `DOCKER_DB_PASSWORD` and `DOCKER_DB_ROOT_PASSWORD` in `.env` first; the compose file holds no credentials and stops if they are missing.

```bash
composer install            # the compose file mounts this folder, vendor/ included
cp .env.example .env && php artisan key:generate
docker compose up --build
docker compose exec app php artisan migrate --seed
```

API on `http://localhost:8000`, mail UI on `http://localhost:8025`. CI builds the image on every push (the `Docker image` job).

### Environment

From `.env.example`. Docker Compose overrides the database, queue, cache and mail settings for its own services.

| Variable | Default | Used for |
|----------|---------|----------|
| `APP_KEY` | empty, set by `php artisan key:generate` | Encryption key |
| `APP_URL` | `http://localhost` | Base URL of the API |
| `FRONTEND_URL` | `http://localhost:4200` | Links in emails, such as the password reset link |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:4200` | Origins the browser may call the API from |
| `DB_CONNECTION` | `sqlite` | `mysql` in Docker and production |
| `DOCKER_DB_USERNAME`, `DOCKER_DB_PASSWORD`, `DOCKER_DB_ROOT_PASSWORD` | empty, required by Compose | MySQL user and root for the Docker stack |
| `QUEUE_CONNECTION` | `database` | Where email jobs wait; `redis` in Docker |
| `CACHE_DRIVER` | `file` | `redis` in Docker |
| `REDIS_HOST`, `REDIS_PORT` | `127.0.0.1`, `6379` | Redis |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT` | `smtp`, `mailpit`, `1025` | Outgoing mail; Mailpit catches it locally |
| `MAIL_FROM_ADDRESS` | `hello@example.com` | Sender of every email |

---

## Testing

```bash
php artisan test
```

52 tests · 142 assertions · all passing ([what each file proves](docs/TESTS.md)). Tests run on an in-memory SQLite database, so they never touch your local data. CI runs them on every push and pull request; they also pass against MySQL 8.

Covered: auth, the booking flow, availability and its swappable strategy, double booking and overlapping slots, rescheduling, cancelling, admin services, employees, deletes and stats, emails, and password reset.

Style check: `vendor/bin/pint --test`

---

## Branching Strategy

| Branch | Purpose |
|--------|---------|
| `master` | Production — merges from `staging` only |
| `staging` | Pre-production testing |
| `develop` | Integration — feature branches merge here |
| `feat/*` | New features |
| `fix/*` | Bug fixes |
| `hotfix/*` | Emergency fixes branched from `master` |

---

## Current Status

| Area | Status |
|------|--------|
| Auth — register, login, logout, me | ✅ Done |
| Password reset — forgot + reset | ✅ Done |
| Public booking flow | ✅ Done |
| Availability slot calculation | ✅ Done |
| Guest appointment lookup | ✅ Done |
| Customer appointment management | ✅ Done |
| Admin — employees & services CRUD | ✅ Done |
| Admin — appointment management | ✅ Done |
| Admin — schedule CRUD | ✅ Done |
| Admin — schedule exclusion CRUD | ✅ Done |
| Admin — stats dashboard | ✅ Done |
| Email notifications — confirm, cancel, reminder | ✅ Done |
| Database seeders | ✅ Done |
| Docker + docker-compose | ✅ Done |
| GitHub Actions CI | ✅ Done |
| GitHub Actions CD | ✅ Done |
| API reference ([`docs/API.md`](docs/API.md)) | ✅ Done |
| Double booking protection | ✅ Done |
| Angular frontend | ✅ Done ([schedula](https://github.com/abdulrahmanelnegery/schedula)) |
| Production deployment | ⏳ Pending |
