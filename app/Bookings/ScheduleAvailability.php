<?php

namespace App\Bookings;

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\ScheduleExclusion;
use App\Models\Service;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Spatie\Period\Boundaries;
use Spatie\Period\Period;
use Spatie\Period\PeriodCollection;
use Spatie\Period\Precision;

class ScheduleAvailability
{

    protected PeriodCollection $periods;

    protected ?int $ignoredAppointmentId = null;

    public function __construct(protected Employee $employee, protected Service $service)
    {
        $this->periods = new PeriodCollection();
    }

    /**
     * Leave one appointment out of the booked-time check, so an appointment
     * being rescheduled does not block its own neighbouring slots.
     */
    public function ignoring(?Appointment $appointment): static
    {
        $this->ignoredAppointmentId = $appointment?->id;

        return $this;
    }

    public static function slotAvailable(Employee $employee, Service $service, Carbon $startsAt, ?Appointment $ignoring = null): bool
    {
        $periods = (new static($employee, $service))
            ->ignoring($ignoring)
            ->forPeriod($startsAt->copy()->startOfDay(), $startsAt->copy()->endOfDay());

        foreach ($periods as $period) {
            if ($period->contains($startsAt)) {
                return true;
            }
        }

        return false;
    }

    public function forPeriod(Carbon $startsAt, Carbon $endsAt)
    {
        collect(CarbonPeriod::create($startsAt, $endsAt)->days())->each(function ($date) {

            $this->addAvailabilityFromSchedule($date);

            $this->employee->scheduleExclusions()->each(function (ScheduleExclusion $exclusion) {

                $this->subtractScheduleExclusion($exclusion);
            });

            $this->ExcludeTimePassedToday();
        });

        $this->subtractBookedAppointments($startsAt, $endsAt);

        return $this->periods;
    }

    protected function addAvailabilityFromSchedule(Carbon $date)
    {
        if (!$schedule = $this->employee->schedules->where('starts_at', '<=', $date)->where('ends_at', '>=', $date)->first()) {
            return;
        };

        if (![$startsAt, $endsAt] = $schedule->getWorkingHoursFromDate($date)) {
            return;
        }

        $this->periods = $this->periods->add(
            Period::make(
                $date->copy()->setTimeFromTimeString($startsAt),
                $date->copy()->setTimeFromTimeString($endsAt)->subMinutes($this->service->duration),
                Precision::MINUTE()
            )
        );
    }

    protected function subtractScheduleExclusion(ScheduleExclusion $exclusion)
    {
        $this->periods = $this->periods->subtract(
            Period::make(
                $exclusion->starts_at,
                $exclusion->ends_at,
                Precision::MINUTE(),
                Boundaries::EXCLUDE_END()
            )
        );

        return $this->periods;
    }

    /**
     * Remove every start time that would overlap an active appointment.
     *
     * Periods hold possible start times, so a new slot of this service's
     * duration clashes with a booking when it starts after
     * (booking start - duration) and before the booking ends.
     */
    protected function subtractBookedAppointments(Carbon $from, Carbon $to): void
    {
        $this->employee->appointments()
            ->whereNull('canceled_at')
            ->where('status', '!=', 'canceled')
            ->where('starts_at', '<', $to->copy()->addMinutes($this->service->duration))
            ->where('ends_at', '>', $from)
            ->when($this->ignoredAppointmentId, fn ($query, $id) => $query->whereKeyNot($id))
            ->get(['id', 'starts_at', 'ends_at'])
            ->each(function (Appointment $appointment) {
                $this->periods = $this->periods->subtract(
                    Period::make(
                        $appointment->starts_at->copy()->subMinutes($this->service->duration),
                        $appointment->ends_at,
                        Precision::MINUTE(),
                        Boundaries::EXCLUDE_ALL()
                    )
                );
            });
    }

    protected function ExcludeTimePassedToday()
    {

        $this->periods = $this->periods->subtract(
            Period::make(
                now()->startOfDay(),
                now()->endOfHour(),
                Precision::MINUTE(),
                Boundaries::EXCLUDE_START()
            )
        );

        return $this->periods;
    }
}
