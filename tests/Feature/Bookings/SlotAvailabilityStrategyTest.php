<?php

use App\Domain\Booking\Contracts\SlotAvailability;
use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;

/**
 * Booking depends on the SlotAvailability interface, not on the schedule
 * maths, so another strategy can be bound without touching the actions.
 */
function bindAvailability(bool $available): void
{
    app()->bind(SlotAvailability::class, fn () => new class($available) implements SlotAvailability {
        public function __construct(private bool $available)
        {
        }

        public function isAvailable(Employee $employee, Service $service, CarbonInterface $startsAt, ?Appointment $ignoring = null): bool
        {
            return $this->available;
        }

        public function startTimesOn(Employee $employee, Service $service, CarbonInterface $date): Collection
        {
            return collect($this->available ? [$date->copy()->setTime(10, 0)->toIso8601String()] : []);
        }
    });
}

beforeEach(function () {
    Queue::fake();
    $this->service = Service::factory()->create(['duration' => 30]);
    $this->employee = Employee::factory()->create();
    $this->employee->services()->attach($this->service);
    $this->booking = [
        'employee_id' => $this->employee->id,
        'service_id' => $this->service->id,
        'starts_at' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
        'name' => 'Jane Smith',
        'email' => 'jane@example.com',
    ];
});

test('booking follows the bound availability strategy', function () {
    bindAvailability(false);
    $this->postJson('/api/v1/appointments', $this->booking)->assertStatus(422);

    bindAvailability(true);
    $this->postJson('/api/v1/appointments', $this->booking)->assertCreated();
});

test('the availability endpoint lists the strategy\'s start times', function () {
    bindAvailability(true);

    $this->getJson("/api/v1/employees/{$this->employee->id}/availability?service_id={$this->service->id}")
        ->assertOk()
        ->assertJsonCount(1, 'slots');
});

test('an employee who does not offer the service cannot be booked for it', function () {
    bindAvailability(true);
    $this->employee->services()->detach();

    $this->postJson('/api/v1/appointments', $this->booking)
        ->assertStatus(422)
        ->assertJsonPath('message', 'The selected time slot is not available.');
});
