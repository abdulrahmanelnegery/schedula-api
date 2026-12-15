<?php

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
});

test('admin creates a service and its slug comes from the title', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/admin/services', ['title' => 'Beard Trim', 'duration' => 20, 'price' => 1500])
        ->assertCreated()
        ->assertJsonPath('slug', 'beard-trim')
        ->assertJsonPath('price_cents', 1500);
});

test('admin creates an employee with services, then changes them', function () {
    [$cut, $shave] = Service::factory()->count(2)->create();

    $id = $this->actingAs($this->admin)
        ->postJson('/api/v1/admin/employees', ['name' => 'Sara Ali', 'service_ids' => [$cut->id]])
        ->assertCreated()
        ->assertJsonPath('slug', 'sara-ali')
        ->assertJsonCount(1, 'services')
        ->json('id');

    $this->actingAs($this->admin)
        ->putJson("/api/v1/admin/employees/{$id}", ['service_ids' => [$cut->id, $shave->id]])
        ->assertOk()
        ->assertJsonPath('name', 'Sara Ali')
        ->assertJsonCount(2, 'services');
});

test('updating an employee without service_ids keeps their services', function () {
    $service = Service::factory()->create();
    $employee = Employee::factory()->create();
    $employee->services()->attach($service);

    $this->actingAs($this->admin)
        ->putJson("/api/v1/admin/employees/{$employee->id}", ['name' => 'New Name'])
        ->assertOk()
        ->assertJsonPath('slug', 'new-name')
        ->assertJsonCount(1, 'services');
});

test('dashboard stats count today, the week, pending and completed revenue', function () {
    $service = Service::factory()->create(['price' => 2500, 'duration' => 30]);
    $employee = Employee::factory()->create();
    $at = now()->startOfDay()->addHours(12);

    foreach (['pending', 'completed'] as $status) {
        Appointment::factory()->create([
            'employee_id' => $employee->id,
            'service_id' => $service->id,
            'starts_at' => $at,
            'ends_at' => $at->copy()->addMinutes(30),
            'status' => $status,
        ]);
    }

    $this->actingAs($this->admin)
        ->getJson('/api/v1/admin/stats')
        ->assertOk()
        ->assertJsonPath('today_count', 2)
        ->assertJsonPath('this_week_count', 2)
        ->assertJsonPath('this_week_revenue_cents', 2500)
        ->assertJsonPath('pending_count', 1)
        ->assertJsonPath('busiest_employees_this_month.0.appointment_count', 2);
});

test('an unknown status is rejected', function () {
    $appointment = Appointment::factory()->create([
        'employee_id' => Employee::factory()->create()->id,
        'service_id' => Service::factory()->create()->id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addMinutes(30),
        'status' => 'pending',
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/v1/admin/appointments/{$appointment->uuid}/status", ['status' => 'lost'])
        ->assertStatus(422);
});
