<?php

use App\Domain\Booking\Availability\ScheduleAvailability;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Service;
use Carbon\Carbon;

it('lists correct employee availability', function () {

    Carbon::setTestNow(Carbon::parse('1st January 2000'));

    $employee = Employee::factory()
        ->has(Schedule::factory()->state(
            [
                'starts_at' => now()->startOfDay(),
                'ends_at' => now()->addYear()->endOfDay(),
            ]
        ))
        ->create();

    $service = Service::factory()->create([
        'duration' => 30,
    ]);

    $availability = (new ScheduleAvailability($employee, $service))->forPeriod(now()->startOfDay(), now()->endOfDay());

    expect($availability->current())->startsAt(now()->setTimeFromTimeString('09:00'))->toBeTrue();
});
