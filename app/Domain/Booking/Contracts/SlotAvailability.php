<?php

namespace App\Domain\Booking\Contracts;

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Strategy for deciding when an employee can take a booking.
 *
 * The rest of the app asks this interface, never the period maths behind it,
 * so the rules (working hours, days off, buffers) can change in one place.
 */
interface SlotAvailability
{
    /**
     * Whether a booking of $service can start at $startsAt.
     * $ignoring leaves one appointment out, for rescheduling it.
     */
    public function isAvailable(Employee $employee, Service $service, CarbonInterface $startsAt, ?Appointment $ignoring = null): bool;

    /**
     * Every free start time on $date, as ISO 8601 strings.
     *
     * @return Collection<int, string>
     */
    public function startTimesOn(Employee $employee, Service $service, CarbonInterface $date): Collection;
}
