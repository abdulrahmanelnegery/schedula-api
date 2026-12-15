# User stories

Who uses Schedula and what each of them needs. Each story has the checks that prove it and the tests that cover it. The flows behind them are drawn in [FLOWS.md](FLOWS.md).

## Roles

| Role | Who | How they reach the API |
|------|-----|------------------------|
| **Guest** | Anyone, no account | Public endpoints only |
| **Customer** | A registered user (`is_admin = false`) | Sanctum token from `POST /auth/login` |
| **Admin** | The business owner or staff (`is_admin = true`) | Sanctum token, plus the `admin` middleware |

---

## Guest

### G1. Browse services

> As a **guest**, I want to see every service with its duration and price, so that I can decide what to book.

- `GET /services` returns each service with `duration_minutes`, `price_cents`, `price_formatted` and the employees who offer it.
- `GET /services/{id}` returns one service.

Tests: `ServiceTest` (2).

### G2. Pick an employee

> As a **guest**, I want to see who offers a service, so that I can book the person I want.

- `GET /employees?service_id={id}` lists only the employees who offer that service.
- `GET /employees/{id}` returns one employee with their services.

### G3. See free times

> As a **guest**, I want the free start times for an employee, a service and a date, so that I only pick a time that works.

- `GET /employees/{id}/availability?service_id=&date=` returns `slots`: start times inside the working hours, outside exclusions, after the current time, and not overlapping an active appointment.
- Every slot is long enough for the service: the last one ends at closing time.
- A booked slot disappears from the list; a canceled one comes back.

Tests: `ScheduleAvailabilityTest`, `SlotAvailabilityStrategyTest` ("the availability endpoint lists the strategy's start times"), `DoubleBookingTest` ("availability no longer lists a booked slot", "a canceled appointment frees its slot again").

### G4. Book without an account

> As a **guest**, I want to book with just my name and email, so that I am booked in seconds.

- `POST /appointments` with `employee_id`, `service_id`, `starts_at`, `name`, `email` returns `201` with a `uuid` and status `pending`.
- Missing or invalid fields return `422` with field errors.
- A time that the availability list would not offer returns `422` "The selected time slot is not available."
- An employee who does not offer the service returns `422`.

Tests: `BookingFlowTest`, `SlotAvailabilityStrategyTest`, `DoubleBookingTest`.

### G5. Never get a double booking

> As a **guest**, I want the time I booked to be mine alone, so that I never arrive to find someone else in my slot.

- The same slot booked twice: the second request gets `422`.
- A booking that would overlap an existing one (not the same start time) gets `422`.
- Concurrent requests for one slot are handled one at a time (the employee row is locked), so only one succeeds.

Tests: `DoubleBookingTest` ("the same slot cannot be booked twice", "a booking that would overlap an existing one is rejected"). The concurrency claim was measured against MySQL (10 parallel requests: 1 booking, 9 `422`); the SQLite test suite cannot run parallel writers.

### G6. Get a confirmation email

> As a **guest**, I want an email when I book, so that I know it went through.

- Booking raises `AppointmentBooked`; `QueueAppointmentEmails` queues `SendBookingConfirmation`.
- The queue worker sends it, so the booking request never waits for mail.

### G7. Look up my booking

> As a **guest**, I want to open my booking with its reference and my email, so that I can check it without an account.

- `GET /appointments/{uuid}?email=...` returns the booking when the email matches the one it was booked with.
- Any other email returns `404`, so a reference alone reveals nothing.

---

## Customer

### C1. Register and sign in

> As a **customer**, I want an account, so that my bookings are kept together.

- `POST /auth/register` returns `201` with the user and a token; a taken email returns `422`.
- `POST /auth/login` returns a token; a wrong password returns `422`.
- `POST /auth/logout` revokes the current token; `GET /auth/me` returns the profile.

Tests: `AuthTest` (6).

### C2. Book while signed in

> As a **customer**, I want a booking I make while signed in to be linked to my account, so that I find it under my appointments.

- `POST /appointments` with a customer token stores the customer's `user_id`.
- The booking appears in `GET /my/appointments`.

Tests: `BookingFlowTest` ("a booking made with a customer token is linked to that customer").

### C3. See my appointments

> As a **customer**, I want all my appointments in one list, so that I know what is coming and what is done.

- `GET /my/appointments` returns only the caller's appointments.
- `GET /my/appointments/{uuid}` returns one of them; another customer's uuid returns `404`.

### C4. Cancel

> As a **customer**, I want to cancel an upcoming appointment, so that the slot is free for someone else.

- `POST /my/appointments/{uuid}/cancel` sets status `canceled` and `canceled_at`, and emails a cancellation.
- Canceling twice, or canceling a past appointment, returns `422`.
- Another customer's appointment returns `404`.

Tests: `CancelAppointmentTest` (5).

### C5. Reschedule

> As a **customer**, I want to move my appointment to another free time, so that I do not have to cancel and book again.

- `POST /my/appointments/{uuid}/reschedule` with `starts_at` moves it, sets `rescheduled_at` and emails the new time.
- The new time goes through the same availability check as a booking, ignoring the appointment being moved.
- Refused with `422`: a taken slot, the same time as now, a canceled or past appointment, a new time in the past.
- No token returns `401`; another customer's appointment returns `404`.

Tests: `RescheduleAppointmentTest` (8), `DoubleBookingTest` ("rescheduling into a taken slot is rejected").

### C6. Get a reminder

> As a **customer**, I want a reminder the day before, so that I do not forget.

- `appointments:send-reminders` runs daily at 08:00 and queues a reminder for every pending or confirmed appointment starting 23 to 25 hours later.

### C7. Reset a forgotten password

> As a **customer**, I want to reset my password by email, so that I can get back in.

- `POST /auth/forgot-password` emails a link to the frontend, and answers the same for known, unknown and throttled emails.
- `POST /auth/reset-password` sets the new password and revokes every existing token; a wrong token returns `422`.

Tests: `PasswordResetTest` (4).

---

## Admin

### A1. Manage services

> As an **admin**, I want to create, edit and delete services, so that the catalogue matches what we offer.

- `POST /admin/services` creates a service; its slug comes from the title.
- A service with appointments cannot be deleted: `409` with the reason. Without appointments it is deleted, even if employees offer it.

Tests: `AdminCatalogTest`, `AdminDeleteTest`.

### A2. Manage employees

> As an **admin**, I want to add, edit and remove employees and choose the services each one offers, so that customers book the right person.

- `POST` and `PUT /admin/employees` accept `service_ids`; leaving `service_ids` out of an update keeps the current services.
- An employee with appointments cannot be deleted: `409`. Without appointments, their schedules, exclusions and service links go with them.

Tests: `AdminCatalogTest`, `AdminDeleteTest`.

### A3. Set working hours

> As an **admin**, I want to set each employee's hours per weekday for a date range, so that only real working time is offered.

- `/admin/employees/{id}/schedules` lists, creates, updates and deletes schedules (one start and end time per weekday, valid from `starts_at` to `ends_at`).

### A4. Block time off

> As an **admin**, I want to block a period for an employee (leave, a break, training), so that nobody books it.

- `/admin/employees/{id}/exclusions` lists, creates and deletes exclusions; the availability engine subtracts them.

### A5. Run the day's appointments

> As an **admin**, I want to filter all appointments and change their status, so that the book stays true.

- `GET /admin/appointments` filters by `status`, `employee_id` and `date`, 20 per page.
- `PATCH /admin/appointments/{uuid}/status` sets `pending`, `confirmed`, `completed`, `no_show` or `canceled`; an unknown status returns `422`.
- Canceling this way emails the customer, once.

Tests: `AdminCatalogTest` ("an unknown status is rejected"), `DoubleBookingTest` ("an admin cancellation emails the customer", "admins address appointments by the uuid the API returns").

### A6. See the dashboard

> As an **admin**, I want today's count, this week's bookings and revenue, the pending count and the busiest employees, so that I see how the business is doing.

- `GET /admin/stats` returns `today_count`, `this_week_count`, `this_week_revenue_cents` (completed appointments only), `pending_count` and `busiest_employees_this_month`.
- A customer token gets `403`; no token gets `401`.

Tests: `AdminCatalogTest` ("dashboard stats count today, the week, pending and completed revenue").

---

## Not built yet

These were in the first list of stories, but the API has no endpoint for them:

- A customer changing their own name or email.
- Linking a guest's earlier bookings to an account created later with the same email.
- Uploading an employee photo (the API stores a `profile_photo_url` but does not accept files).
