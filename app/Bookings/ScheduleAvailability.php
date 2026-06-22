<?php

namespace App\Bookings;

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

    public function __construct(protected Employee $employee, protected Service $service)
    {
        $this->periods = new PeriodCollection();
    }

    public static function slotAvailable(Employee $employee, Service $service, Carbon $startsAt): bool
    {
        $periods = (new static($employee, $service))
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

        // foreach ($this->periods as $period) {
        //     dump($period->asString());
        // }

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
