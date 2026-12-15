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

## How Booking Stays Correct

- **Availability is computed, not stored.** For a day, the engine starts from the employee's working hours, subtracts schedule exclusions, the time already past, and every active appointment, using [spatie/period](https://github.com/spatie/period). What is left are the valid start times for the chosen service's duration.
- **One check for every write.** Booking and rescheduling go through the same availability check as the slot list, so the API never accepts a time it would not have offered. A reschedule ignores the appointment being moved.
- **No double booking under load.** The check and the insert run in one transaction that locks the employee row (`SELECT ... FOR UPDATE`), so concurrent requests for the same slot are handled one at a time. Against MySQL, 10 parallel requests for one slot gave 1 booking and 9 `422` answers.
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

## Local Setup

```bash
git clone https://github.com/abdulrahmanelnegery/schedula-api.git
cd schedula-api

composer install
cp .env.example .env
php artisan key:generate

# SQLite for local dev (the default in .env.example)
touch database/database.sqlite
php artisan migrate --seed   # 3 employees, 5 services, 20 demo appointments

php artisan serve
```

**Demo credentials:** `admin@demo.com` / `password` · `customer@demo.com` / `password`

Or with Docker (API, queue worker, scheduler, MySQL, Redis, Mailpit). Set `DOCKER_DB_USERNAME`, `DOCKER_DB_PASSWORD` and `DOCKER_DB_ROOT_PASSWORD` in `.env` first; the compose file holds no credentials and stops if they are missing.

```bash
docker compose up --build
docker compose exec app php artisan migrate --seed
```

Mail UI available at `http://localhost:8025`

---

## Testing

```bash
php artisan test
```

51 tests · 138 assertions · all passing. Tests run on an in-memory SQLite database, so they never touch your local data. CI runs them on every push and pull request; they also pass against MySQL 8.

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

## Project Docs

| File | What it covers |
|------|---------------|
| [`docs/USER-STORIES.md`](docs/USER-STORIES.md) | All user stories — Guest, Customer, Admin |
| [`docs/ROADMAP.md`](docs/ROADMAP.md) | Phases from current state to production |
| [`docs/API.md`](docs/API.md) | Full endpoint reference with request/response examples |
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | Production stack, Nginx, Supervisor, CI/CD |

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
