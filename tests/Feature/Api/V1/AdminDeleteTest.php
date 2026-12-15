<?php

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\ScheduleExclusion;
use App\Models\Service;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
    $this->service = Service::factory()->create();
    $this->employee = Employee::factory()->has(Schedule::factory())->create();
    $this->employee->services()->attach($this->service);
    ScheduleExclusion::create([
        'employee_id' => $this->employee->id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
    ]);
});

test('an employee with schedules but no appointments can be deleted', function () {
    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/admin/employees/{$this->employee->id}")
        ->assertNoContent();

    expect(Employee::count())->toBe(0)
        ->and(Schedule::count())->toBe(0)
        ->and(ScheduleExclusion::count())->toBe(0);
});

test('an employee with appointments is kept, with a clear reason', function () {
    Appointment::factory()->create([
        'employee_id' => $this->employee->id,
        'service_id' => $this->service->id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addMinutes(30),
        'status' => 'confirmed',
    ]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/admin/employees/{$this->employee->id}")
        ->assertStatus(409)
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'has appointments'));

    expect(Employee::count())->toBe(1);
});

test('a service offered by an employee can be deleted when it has no appointments', function () {
    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/admin/services/{$this->service->id}")
        ->assertNoContent();

    expect(Service::count())->toBe(0)
        ->and($this->employee->services()->count())->toBe(0);
});

test('a service with appointments is kept', function () {
    Appointment::factory()->create([
        'employee_id' => $this->employee->id,
        'service_id' => $this->service->id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addMinutes(30),
        'status' => 'confirmed',
    ]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/admin/services/{$this->service->id}")
        ->assertStatus(409);

    expect(Service::count())->toBe(1);
});
