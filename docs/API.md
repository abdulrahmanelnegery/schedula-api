# API Reference

Base URL: `http://localhost:8000/api/v1` (local) · `https://yourdomain.com/api/v1` (production)

All responses are JSON. Authenticated endpoints require `Authorization: Bearer {token}`.

---

## Auth

### Register
`POST /auth/register`

```json
// Request
{ "name": "Jane Smith", "email": "jane@example.com", "password": "password123", "password_confirmation": "password123" }

// Response 201
{ "user": { "id": 1, "name": "Jane Smith", "email": "jane@example.com", "is_admin": false }, "token": "..." }
```

### Login
`POST /auth/login`

```json
// Request
{ "email": "jane@example.com", "password": "password123" }

// Response 200
{ "user": { "id": 1, "name": "Jane Smith", "email": "jane@example.com", "is_admin": false }, "token": "..." }
```

### Logout
`POST /auth/logout` · 🔒 Auth required

```json
// Response 200
{ "message": "Logged out successfully." }
```

### Me
`GET /auth/me` · 🔒 Auth required

```json
// Response 200
{ "id": 1, "name": "Jane Smith", "email": "jane@example.com", "is_admin": false }
```

### Forgot Password
`POST /auth/forgot-password`

Emails a link to `{FRONTEND_URL}/reset-password?token=...&email=...` (at most one per email per minute). The answer is always the same, so it does not reveal whether an email has an account.

```json
// Request
{ "email": "jane@example.com" }

// Response 200
{ "message": "If that email has an account, a reset link is on its way." }
```

### Reset Password
`POST /auth/reset-password`

Sets the new password and revokes every existing API token for the user.

```json
// Request
{ "token": "...", "email": "jane@example.com", "password": "new-password", "password_confirmation": "new-password" }

// Response 200
{ "message": "Password reset successfully." }
// 422 { "message": "Invalid or expired reset token." }
```

---

## Public Booking

### List Services
`GET /services`

```json
// Response 200
[{ "id": 1, "title": "Haircut", "slug": "haircut", "duration_minutes": 30, "price_cents": 2500, "price_formatted": "25.00" }]
```

### Get Service
`GET /services/{id}`

### List Employees
`GET /employees` · Optional: `?service_id={id}`

```json
// Response 200
[{ "id": 1, "name": "Sarah Jones", "slug": "sarah-jones", "profile_photo_url": null, "services": [...] }]
```

### Get Employee
`GET /employees/{id}`

### Get Availability
`GET /employees/{id}/availability?service_id={id}&date={YYYY-MM-DD}`

```json
// Response 200
{
  "employee_id": 1,
  "service_id": 1,
  "date": "2025-06-25",
  "duration_minutes": 30,
  "slots": ["2025-06-25T09:00:00+00:00", "2025-06-25T09:30:00+00:00", "2025-06-25T10:00:00+00:00"]
}
```

### Book Appointment
`POST /appointments` · Auth optional (guest or authenticated). With a customer token, the booking is linked to that customer and shows under My Appointments.

The slot must be inside the employee's schedule, outside their exclusions, not overlap another active appointment, and the employee must offer the service. The check runs inside a transaction that locks the employee row, so two requests for the same slot cannot both succeed. Otherwise: `422 { "message": "The selected time slot is not available." }`.

```json
// Request
{
  "employee_id": 1,
  "service_id": 1,
  "starts_at": "2025-06-25T09:00:00",
  "name": "Jane Smith",
  "email": "jane@example.com"
}

// Response 201
{
  "uuid": "550e8400-e29b-41d4-a716-446655440000",
  "status": "pending",
  "name": "Jane Smith",
  "email": "jane@example.com",
  "starts_at": "2025-06-25T09:00:00+00:00",
  "ends_at": "2025-06-25T09:30:00+00:00",
  "canceled_at": null,
  "employee": { ... },
  "service": { ... }
}
```

### Look Up an Appointment (guests)
`GET /appointments/{uuid}?email=jane@example.com`

Returns the appointment when the email matches the one it was booked with; `404` otherwise.

---

## Customer (🔒 Auth required)

### My Appointments
`GET /my/appointments`

Paginated list of all appointments belonging to the authenticated user.

### Get My Appointment
`GET /my/appointments/{uuid}`

### Cancel My Appointment
`POST /my/appointments/{uuid}/cancel`

```json
// Response 200 — updated appointment with status: "canceled"
// 422 if it is already canceled or already started
```

### Reschedule My Appointment
`POST /my/appointments/{uuid}/reschedule`

Moves the appointment to a new start time with the same employee and service, under the same availability rules as booking (the appointment's own current time does not count as taken). Sends a reschedule email.

```json
// Request
{ "starts_at": "2025-06-25T11:00:00" }

// Response 200 — updated appointment with the new times and rescheduled_at set
// 422 if canceled, already started, same time as now, or the slot is not available
```

---

## Admin (🔒 Auth + admin role required)

### Employees
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/employees` | List all employees |
| POST | `/admin/employees` | Create employee |
| GET | `/admin/employees/{id}` | Get employee |
| PUT/PATCH | `/admin/employees/{id}` | Update employee |
| DELETE | `/admin/employees/{id}` | Delete employee with their schedules and time off (409 if they have appointments) |

**Create/Update body:**
```json
{ "name": "Sarah Jones", "profile_photo_url": null, "service_ids": [1, 2] }
```

### Services
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/services` | List all services |
| POST | `/admin/services` | Create service |
| GET | `/admin/services/{id}` | Get service |
| PUT/PATCH | `/admin/services/{id}` | Update service |
| DELETE | `/admin/services/{id}` | Delete service (409 if it has appointments) |

**Create/Update body:**
```json
{ "title": "Haircut", "duration": 30, "price": 2500 }
```
> `duration` in minutes · `price` in cents

### Appointments
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/appointments` | List all (filters: `status`, `employee_id`, `date`) |
| GET | `/admin/appointments/{uuid}` | Get appointment |
| PATCH | `/admin/appointments/{uuid}/status` | Update status |

**Update status body:**
```json
{ "status": "confirmed" }
// status options: pending · confirmed · canceled · completed · no_show
```
Setting `canceled` also emails the customer.

### Schedules
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/employees/{id}/schedules` | List an employee's schedules |
| POST | `/admin/employees/{id}/schedules` | Create schedule |
| PUT | `/admin/employees/{id}/schedules/{scheduleId}` | Update schedule |
| DELETE | `/admin/employees/{id}/schedules/{scheduleId}` | Delete schedule |

**Create/Update body** (a day left out or `null` is a day off):
```json
{
  "starts_at": "2025-01-01",
  "ends_at": "2025-12-31",
  "monday_starts_at": "09:00", "monday_ends_at": "17:00",
  "saturday_starts_at": "10:00", "saturday_ends_at": "14:00"
}
```

### Schedule Exclusions
Blocked time such as holidays or breaks; no slot is offered inside one.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/employees/{id}/exclusions` | List exclusions |
| POST | `/admin/employees/{id}/exclusions` | Create exclusion |
| DELETE | `/admin/employees/{id}/exclusions/{exclusionId}` | Delete exclusion |

```json
{ "starts_at": "2025-06-25 12:00:00", "ends_at": "2025-06-25 13:00:00" }
```

### Stats
`GET /admin/stats`

```json
// Response 200
{
  "today_count": 3,
  "this_week_count": 9,
  "this_week_revenue_cents": 2500,
  "pending_count": 7,
  "busiest_employees_this_month": [{ "id": 1, "name": "Sarah Johnson", "appointment_count": 8 }]
}
```

---

## Appointment Statuses

| Status | Meaning |
|--------|---------|
| `pending` | Just booked, awaiting confirmation |
| `confirmed` | Admin confirmed the appointment |
| `canceled` | Canceled by customer or admin |
| `completed` | Service was delivered |
| `no_show` | Customer did not show up |

---

## Errors

All errors follow this format:

```json
{ "message": "The given data was invalid.", "errors": { "email": ["The email field is required."] } }
```

| HTTP Code | Meaning |
|-----------|---------|
| 401 | Unauthenticated |
| 403 | Forbidden (not admin) |
| 404 | Not found |
| 409 | Cannot delete: the employee or service has appointments |
| 422 | Validation error, or the slot is not available |
| 429 | Too many requests |
| 500 | Server error |
