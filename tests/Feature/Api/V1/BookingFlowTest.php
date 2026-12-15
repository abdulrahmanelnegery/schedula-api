<?php

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;

test('guest can book an appointment', function () {
    Carbon::setTestNow(Carbon::parse('2025-01-06 08:00:00')); // Monday 8am

    $service = Service::factory()->create(['duration' => 30]);
    $employee = Employee::factory()
        ->has(Schedule::factory()->state([
            'starts_at' => now()->startOfWeek(),
            'ends_at' => now()->addMonths(3),
            'monday_starts_at' => '09:00',
            'monday_ends_at' => '17:00',
        ]))
        ->create();
    $employee->services()->attach($service);

    $this->postJson('/api/v1/appointments', [
        'employee_id' => $employee->id,
        'service_id' => $service->id,
        'starts_at' => '2025-01-06 09:00:00',
        'name' => 'Jane Smith',
        'email' => 'jane@example.com',
    ])->assertStatus(201)
        ->assertJsonStructure(['uuid', 'status', 'starts_at', 'ends_at', 'employee', 'service']);
});

test('booking fails when slot is unavailable', function () {
    Carbon::setTestNow(Carbon::parse('2025-01-06 08:00:00'));

    $service = Service::factory()->create(['duration' => 30]);
    $employee = Employee::factory()->create();

    // No schedule — all slots unavailable
    $this->postJson('/api/v1/appointments', [
        'employee_id' => $employee->id,
        'service_id' => $service->id,
        'starts_at' => '2025-01-06 09:00:00',
        'name' => 'Jane Smith',
        'email' => 'jane@example.com',
    ])->assertStatus(422);
});

test('booking validation rejects missing fields', function () {
    $this->postJson('/api/v1/appointments', [])->assertStatus(422);
});

test('a booking made with a customer token is linked to that customer', function () {
    Carbon::setTestNow(Carbon::parse('2025-01-06 08:00:00'));

    $service = Service::factory()->create(['duration' => 30]);
    $employee = Employee::factory()
        ->has(Schedule::factory()->state([
            'starts_at' => now()->startOfWeek(),
            'ends_at' => now()->addMonths(3),
            'monday_starts_at' => '09:00',
            'monday_ends_at' => '17:00',
        ]))
        ->create();
    $employee->services()->attach($service);

    $user = User::factory()->create();
    // A real API token, as the frontend sends it; the booking route is public, so the token is optional.
    $token = $user->createToken('test')->plainTextToken;

    $uuid = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/appointments', [
            'employee_id' => $employee->id,
            'service_id' => $service->id,
            'starts_at' => '2025-01-06 09:00:00',
            'name' => $user->name,
            'email' => $user->email,
        ])->assertStatus(201)->json('uuid');

    expect(Appointment::where('uuid', $uuid)->value('user_id'))->toBe($user->id);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/my/appointments')
        ->assertOk()
        ->assertJsonPath('data.0.uuid', $uuid);
});
