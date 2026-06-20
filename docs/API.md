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
{ "user": { "id": 1, "name": "Jane Smith", "email": "jane@example.com" }, "token": "..." }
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
`POST /appointments` · Auth optional (guest or authenticated)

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
| DELETE | `/admin/employees/{id}` | Delete employee |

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
| DELETE | `/admin/services/{id}` | Delete service |

**Create/Update body:**
```json
{ "title": "Haircut", "duration": 30, "price": 2500 }
```
> `duration` in minutes · `price` in cents

### Appointments
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/appointments` | List all (filters: `status`, `employee_id`, `date`) |
| GET | `/admin/appointments/{id}` | Get appointment |
| PATCH | `/admin/appointments/{id}/status` | Update status |

**Update status body:**
```json
{ "status": "confirmed" }
// status options: pending · confirmed · canceled · completed · no_show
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
| 422 | Validation error |
| 500 | Server error |
