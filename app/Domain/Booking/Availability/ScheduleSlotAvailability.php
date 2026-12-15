<?php

namespace App\Domain\Booking\Availability;

use App\Domain\Booking\Contracts\SlotAvailability;
use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Spatie\Period\Period;

/**
 * Default SlotAvailability strategy: free time is the employee's schedule
 * minus days off, minus time already passed today, minus active bookings.
 */
class ScheduleSlotAvailability implements SlotAvailability
{
    public function isAvailable(Employee $employee, Service $service, CarbonInterface $startsAt, ?Appointment $ignoring = null): bool
    {
        $startsAt = Carbon::instance($startsAt);

        return $this->periodsOn($employee, $service, $startsAt, $ignoring)
            ->contains(fn ($period) => $period->contains($startsAt));
    }

    public function startTimesOn(Employee $employee, Service $service, CarbonInterface $date): Collection
    {
        $slots = collect();

        foreach ($this->periodsOn($employee, $service, Carbon::instance($date)) as $period) {
            $current = Carbon::instance($period->includedStart());
            $end = Carbon::instance($period->includedEnd());

            while ($current->lessThanOrEqualTo($end)) {
                $slots->push($current->toIso8601String());
                $current->addMinutes($service->duration);
            }
        }

        return $slots;
    }

    /**
     * @return Collection<int, Period>
     */
    private function periodsOn(Employee $employee, Service $service, Carbon $date, ?Appointment $ignoring = null): Collection
    {
        $periods = (new ScheduleAvailability($employee, $service))
            ->ignoring($ignoring)
            ->forPeriod($date->copy()->startOfDay(), $date->copy()->endOfDay());

        return collect(iterator_to_array($periods));
    }
}
