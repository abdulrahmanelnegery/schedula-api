# Schedula — API

REST API for Schedula, a full-stack appointment booking platform. Supports any service-based business — clinics, salons, consultancies, fitness studios.

**Stack:** Laravel 12 · PHP 8.2 · MySQL (production) · SQLite (dev) · Sanctum · Pest

**Frontend:** [schedula](https://github.com/abdulrahman-muhammed-07/schedula) — Angular 20

**Local workspace:** `~/Apps/personal/Schedula/`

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

## API Overview

All endpoints are versioned under `/api/v1/`.

| Group | Endpoints | Auth |
|-------|-----------|------|
| Auth | register, login, logout, me, forgot-password, reset-password | mixed |
| Public | services, employees, availability, book appointment, guest lookup | none |
| Customer | my appointments (list, view, cancel) | Sanctum token |
| Admin | employees CRUD, services CRUD, schedules CRUD, exclusions CRUD, appointments, stats | Sanctum + admin |

Full endpoint reference → [`docs/API.md`](docs/API.md)

---

## Local Setup

```bash
git clone git@github-personal:abdulrahman-muhammed-07/schedula-api.git
cd schedula-api

composer install
cp .env.example .env
php artisan key:generate

# SQLite for local dev
touch database/database.sqlite
php artisan migrate --seed

php artisan serve
```

**Demo credentials:** `admin@demo.com` / `password` · `customer@demo.com` / `password`

Or with Docker (full stack — MySQL, Redis, Mailpit):

```bash
docker-compose up
```

Mail UI available at `http://localhost:8025`

---

## Testing

```bash
php artisan test
```

14 tests · 29 assertions · all passing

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
| API documentation (Scribe) | ⏳ Pending |
| Angular frontend | ⏳ Pending |
| Production deployment | ⏳ Pending |
