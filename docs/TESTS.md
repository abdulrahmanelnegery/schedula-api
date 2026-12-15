# Tests

Measured on 2026-12-15 with `php artisan test` on PHP 8.3.6 (CI runs PHP 8.2). Tests use an in-memory SQLite database, so they never touch local data.

**52 tests, 142 assertions, all passing**, in about 2.5 s (three runs: 2.55 s, 2.46 s, 2.42 s).

```mermaid
pie showData
    title Tests per file (52 total)
    "DoubleBookingTest" : 8
    "RescheduleAppointmentTest" : 8
    "AuthTest" : 6
    "AdminCatalogTest" : 5
    "CancelAppointmentTest" : 5
    "BookingFlowTest" : 4
    "AdminDeleteTest" : 4
    "PasswordResetTest" : 4
    "SlotAvailabilityStrategyTest" : 3
    "ServiceTest" : 2
    "ScheduleAvailabilityTest" : 1
    "Example tests" : 2
```

| File | Tests | What it proves |
|------|------:|----------------|
| `Api/V1/DoubleBookingTest` | 8 | Same slot or an overlap is refused, booked slots leave the list and canceled ones return, wrong service refused, reschedule into a taken slot refused, admin cancel emails the customer |
| `Api/V1/RescheduleAppointmentTest` | 8 | Moves to a free time; refuses taken, same, canceled, past and past-target times; 401 without a token; another user's appointment refused |
| `Api/V1/AuthTest` | 6 | Register, duplicate email, login, wrong password, logout, profile |
| `Api/V1/AdminCatalogTest` | 5 | Service slugs, employee services kept or changed, dashboard numbers, unknown status refused |
| `Api/V1/CancelAppointmentTest` | 5 | Cancel with email, the event fires once, no double cancel, no past cancel, not someone else's |
| `Api/V1/BookingFlowTest` | 4 | Guest booking, unavailable slot, validation, a token links the booking to its customer |
| `Api/V1/AdminDeleteTest` | 4 | Employees and services with appointments are kept (409), others are deleted cleanly |
| `Api/V1/PasswordResetTest` | 4 | Link points at the frontend, same answer for unknown emails, reset signs out other devices, wrong token refused |
| `Bookings/SlotAvailabilityStrategyTest` | 3 | Booking and the slot list follow whatever `SlotAvailability` is bound |
| `Api/V1/ServiceTest` | 2 | Public service list and detail |
| `Bookings/ScheduleAvailabilityTest` | 1 | The period maths: a day's free time starts at the schedule's opening hour |
| `ExampleTest` (feature and unit) | 2 | Laravel's defaults |

![php artisan test](screenshots/tests.png)

## Concurrent bookings against MySQL

The suite runs on SQLite, which cannot run parallel writers, so the row lock was checked separately against a real MySQL 8 server: the seeded API on `php -S` with 10 workers, and 10 `curl` requests fired at once for the same employee, service and start time. Five rounds, each on a new slot, on 2026-12-15:

```mermaid
xychart-beta
    title "10 parallel requests for one slot, 5 rounds"
    x-axis ["10:00", "11:00", "12:00", "13:00", "14:00"]
    y-axis "Requests" 0 --> 10
    bar [1, 1, 1, 1, 1]
    bar [9, 9, 9, 9, 9]
```

| Slot | 201 booked | 422 refused | Rows in `appointments` afterwards |
|------|-----------:|------------:|----------------------------------:|
| 10:00 | 1 | 9 | 1 |
| 11:00 | 1 | 9 | 1 |
| 12:00 | 1 | 9 | 1 |
| 13:00 | 1 | 9 | 1 |
| 14:00 | 1 | 9 | 1 |

50 requests, 5 bookings, 45 refusals, no duplicates. The first bar in each pair is `201`, the second is `422`.

## Run them

```bash
composer install
php artisan test
vendor/bin/pint --test   # code style, as in CI
```
