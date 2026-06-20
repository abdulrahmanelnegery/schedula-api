# Schedula — Backend

REST API for Schedula, a full-stack appointment booking platform. Built with Laravel 12, designed to support any service-based business — clinics, salons, consultancies, fitness studios.

**Stack:** Laravel 12 · PHP 8.2 · MySQL (production) · SQLite (dev) · Sanctum · Pest

**Frontend:** [schedula-frontend](https://github.com/abdulrahman-muhammed-07/schedula-frontend) — Angular 20

---

## What It Does

- Employees offer services with defined durations and prices
- Each employee has a working schedule (per-day hours) and can block time via exclusions
- Customers browse services, pick an employee, and see real available slots
- Guests can book without an account (name + email only)
- Authenticated customers can view and cancel their appointments
- Admins manage everything — employees, services, schedules, and appointments

---

## API Overview

All endpoints are versioned under `/api/v1/`.

| Group | Endpoints | Auth |
|-------|-----------|------|
| Auth | register, login, logout, me, password reset | mixed |
| Public | services, employees, availability, book, lookup | none |
| Customer | my appointments, cancel | Sanctum token |
| Admin | employees CRUD, services CRUD, schedules, appointments, stats | Sanctum + admin |

Full endpoint reference → [`docs/API.md`](docs/API.md)

---

## Local Setup

```bash
git clone git@github-personal:abdulrahman-muhammed-07/schedula-backend.git
cd schedula-backend

composer install
cp .env.example .env
php artisan key:generate

# SQLite for local dev
touch database/database.sqlite
php artisan migrate --seed

php artisan serve
```

**Demo credentials:** `admin@demo.com` / `password` · `customer@demo.com` / `password`

---

## Testing

```bash
php artisan test
```

14 tests, 29 assertions. All passing.

---

## Branching Strategy

| Branch | Purpose |
|--------|---------|
| `master` | Production — only merges from `staging` |
| `staging` | Pre-production testing |
| `develop` | Integration branch — feature branches merge here |
| `feat/*` | New features |
| `fix/*` | Bug fixes |
| `hotfix/*` | Emergency production fixes (branch from `master`) |

---

## Project Docs

| File | What it covers |
|------|---------------|
| [`docs/USER-STORIES.md`](docs/USER-STORIES.md) | All user stories by role |
| [`docs/ROADMAP.md`](docs/ROADMAP.md) | Phases from current state to production |
| [`docs/API.md`](docs/API.md) | Full endpoint reference |
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | Production deployment guide |

---

## Current Status

| Area | Status |
|------|--------|
| Auth (register/login/logout/password reset) | ✅ Done |
| Public booking flow | ✅ Done |
| Availability calculation | ✅ Done |
| Customer appointment management | ✅ Done |
| Admin employees & services | ✅ Done |
| Admin appointment management | ✅ Done |
| Schedule management (admin) | ✅ Done |
| Schedule exclusions (admin) | ✅ Done |
| Guest appointment lookup | ✅ Done |
| Email notifications (confirm/cancel/reminder) | ✅ Done |
| Database seeders | ✅ Done |
| Docker + CI/CD | ✅ Done |
| API documentation (Scribe) | ⏳ Pending |
| Angular frontend | ⏳ Pending |
| Production deployment | ⏳ Pending |
