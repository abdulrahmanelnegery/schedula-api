# User Stories

---

## Roles

| Role | Description |
|------|-------------|
| **Guest** | Unauthenticated visitor — can browse and book without an account |
| **Customer** | Registered user — can manage their own bookings |
| **Admin** | Business owner or staff — manages everything |

---

## Guest

### Browsing
- As a guest, I want to see a list of all available services with name, duration, and price, so I can decide what I need.
- As a guest, I want to see which employees offer a specific service, so I can choose who I want.
- As a guest, I want to see available time slots for an employee on a specific date, so I can pick a time that works for me.

### Booking
- As a guest, I want to book an appointment with just my name and email (no account required), so I can get booked quickly.
- As a guest, I want to receive a confirmation email after booking, so I know it went through.
- As a guest, I want to look up my appointment using my email and booking reference, so I can check the details without an account.

### Account (optional)
- As a guest, I want to create an account after booking so my appointment is linked to my profile.

---

## Customer (Authenticated)

### Appointments
- As a customer, I want to see all my upcoming and past appointments in one place.
- As a customer, I want to view the full details of a specific appointment (service, employee, time, status).
- As a customer, I want to cancel an upcoming appointment, so I can free up the slot.
- As a customer, I want to receive a confirmation email when I cancel.
- As a customer, I want to receive a reminder email 24 hours before my appointment.

### Account
- As a customer, I want to update my name and email.
- As a customer, I want to reset my password via email if I forget it.

---

## Admin

### Services
- As an admin, I want to create a new service with a title, duration, and price.
- As an admin, I want to edit an existing service's details.
- As an admin, I want to delete a service that is no longer offered.
- As an admin, I want to assign one or more employees to a service.

### Employees
- As an admin, I want to add a new employee with their name and photo.
- As an admin, I want to edit an employee's details.
- As an admin, I want to assign which services an employee offers.
- As an admin, I want to remove an employee.

### Schedules
- As an admin, I want to set an employee's working hours per day of the week (e.g. Mon–Fri 9am–5pm).
- As an admin, I want to update an employee's schedule when their hours change.
- As an admin, I want to block out time for an employee (holiday, break, external event) so no bookings are taken during that period.
- As an admin, I want to remove a time block when it's no longer needed.

### Appointments
- As an admin, I want to see all appointments with filters by date, employee, and status.
- As an admin, I want to view the full details of any appointment.
- As an admin, I want to confirm a pending appointment.
- As an admin, I want to mark an appointment as completed after the service is done.
- As an admin, I want to mark an appointment as no-show if the customer didn't arrive.
- As an admin, I want to cancel any appointment on behalf of the customer.

### Dashboard
- As an admin, I want to see a summary of today's appointments.
- As an admin, I want to see total appointments and revenue for the current week/month.
- As an admin, I want to see which employees are busiest.
