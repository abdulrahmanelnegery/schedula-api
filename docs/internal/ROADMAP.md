# Roadmap — Booking to Production

---

## Current State (Done)

- Laravel 12 REST API, versioned at `/api/v1/`
- Auth: register, login, logout, me (Sanctum tokens)
- Public booking: list services, list employees by service, availability slots, create appointment
- Customer area: my appointments, cancel appointment
- Admin: CRUD employees, CRUD services, list/view/update appointment status
- Availability engine: `ScheduleAvailability` handles schedules, exclusions, past-time filtering and existing appointments
- Double booking blocked: booking and reschedule check availability inside a transaction with a row lock
- Phase 1 items below are done (schedules, exclusions, guest lookup, password reset, stats, seeders with 20 demo appointments, CORS from env)
- 51 tests passing, Pint style check in CI
- Code split into Booking, Staff, Catalog and Reporting modules (see README, Architecture)

---

## Phase 1 — Backend Complete

*Goal: every user story from `USER-STORIES.md` has a working API endpoint.*

### 1.1 Admin schedule management
- `GET/POST /api/v1/admin/employees/{employee}/schedules`
- `PUT /api/v1/admin/employees/{employee}/schedules/{schedule}`
- `DELETE /api/v1/admin/employees/{employee}/schedules/{schedule}`
- `GET/POST /api/v1/admin/employees/{employee}/exclusions`
- `DELETE /api/v1/admin/employees/{employee}/exclusions/{exclusion}`

### 1.2 Guest appointment lookup
- `GET /api/v1/appointments/{uuid}?email={email}` — verify email matches, return appointment details

### 1.3 Password reset
- `POST /api/v1/auth/forgot-password`
- `POST /api/v1/auth/reset-password`

### 1.4 Admin dashboard stats
- `GET /api/v1/admin/stats` — today's count, week revenue, busiest employees

### 1.5 Database seeders
- Realistic demo data: 3 employees, 5 services, working schedules, 20 sample appointments

### 1.6 Consistent error responses
- Unified JSON error format across all endpoints: `{ message, errors?, code }`

### 1.7 CORS
- Configure allowed origins for the Angular frontend domain

---

## Phase 2 — Notifications

*Goal: customers receive emails at key moments.*

### 2.1 Email on booking confirmation
- Queue job: send to customer email when appointment is created

### 2.2 Email on cancellation
- Queue job: triggered when appointment is canceled (by customer or admin)

### 2.3 Reminder email
- Scheduled command: runs daily, sends reminder 24h before each appointment
- Queue-based, not blocking

### 2.4 Queue setup
- Switch `QUEUE_CONNECTION` from `sync` to `database` or `redis`
- `php artisan queue:work` in production via supervisor

---

## Phase 3 — DevOps

*Goal: automated, repeatable production deployment.*

### 3.1 Docker
- `Dockerfile` for the Laravel app (PHP-FPM + Nginx in one or separate)
- `docker-compose.yml` for local dev: app + MySQL + Redis + Mailpit

### 3.2 GitHub Actions CI
- Run `php artisan test` on every push to `main`
- Fail the pipeline if any test fails

### 3.3 GitHub Actions CD
- On push to `main`: SSH into DigitalOcean droplet, pull, migrate, restart queue

### 3.4 Production environment
- MySQL instead of SQLite
- Redis for queues and cache
- SSL via Let's Encrypt + Nginx
- `.env.production` template documented in `DEPLOYMENT.md`

---

## Phase 4 — API Documentation

*Goal: the API is self-documenting and testable without reading source code.*

### 4.1 Scribe
- Install `knuckleswtf/scribe`
- Annotate all controllers with request/response examples
- Auto-generate HTML docs at `/docs`
- Export Postman collection

---

## Phase 5 — Frontend (Angular)

*Goal: working web app connected to this API, deployed alongside the backend.*

See `schedula` repository for the frontend roadmap.

### Pages
- Home / service listing
- Employee selection (filtered by service)
- Availability calendar + time slot picker
- Booking form (name, email) + confirmation
- My appointments (authenticated)
- Cancel appointment flow
- Admin dashboard
- Admin: manage employees, services, schedules

---

## Phase 6 — Production Launch

*Goal: live URL, real data, shareable.*

- Custom domain
- SSL certificate
- Monitoring (UptimeRobot or similar)
- Seed with demo business data
- Record a short demo video for CV/portfolio

---

## Milestone Summary

| Phase | Description | Status |
|-------|-------------|--------|
| Phase 1 | Backend complete | ✅ Done |
| Phase 2 | Email notifications | ✅ Done |
| Phase 3 | DevOps — Docker, CI/CD | ✅ Done |
| Phase 4 | API documentation | ⏳ Pending |
| Phase 5 | Angular frontend | ✅ Done |
| Phase 6 | Production launch | ⏳ Pending |
