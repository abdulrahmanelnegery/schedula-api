<?php

use App\Jobs\SendCancellationNotification;
use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    Carbon::setTestNow(Carbon::parse('2025-01-06 08:00:00')); // Monday 8am

    $this->service = Service::factory()->create(['duration' => 30]);
    $this->employee = Employee::factory()
        ->has(Schedule::factory()->state([
            'starts_at' => now()->startOfWeek(),
            'ends_at' => now()->addMonths(3),
            'monday_starts_at' => '09:00',
            'monday_ends_at' => '12:00',
        ]))
        ->create();
    $this->employee->services()->attach($this->service);

    $this->book = fn (string $startsAt, ?Service $service = null) => $this->postJson('/api/v1/appointments', [
        'employee_id' => $this->employee->id,
        'service_id' => ($service ?? $this->service)->id,
        'starts_at' => $startsAt,
        'name' => 'Jane Smith',
        'email' => 'jane@example.com',
    ]);
});

test('the same slot cannot be booked twice', function () {
    ($this->book)('2025-01-06 10:00:00')->assertStatus(201);
    ($this->book)('2025-01-06 10:00:00')->assertStatus(422);

    expect(Appointment::count())->toBe(1);
});

test('a booking that would overlap an existing one is rejected', function () {
    $longService = Service::factory()->create(['duration' => 60]);
    $this->employee->services()->attach($longService);

    ($this->book)('2025-01-06 10:00:00')->assertStatus(201);

    // 09:30 to 10:30 would run into the 10:00 booking.
    ($this->book)('2025-01-06 09:30:00', $longService)->assertStatus(422);
    // 09:00 to 10:00 ends exactly when the booking starts, so it fits.
    ($this->book)('2025-01-06 09:00:00', $longService)->assertStatus(201);
});

test('availability no longer lists a booked slot', function () {
    ($this->book)('2025-01-06 10:00:00')->assertStatus(201);

    $slots = $this->getJson("/api/v1/employees/{$this->employee->id}/availability?service_id={$this->service->id}&date=2025-01-06")
        ->assertOk()
        ->json('slots');

    expect($slots)->not->toContain(Carbon::parse('2025-01-06 10:00:00')->toIso8601String())
        ->and($slots)->toContain(Carbon::parse('2025-01-06 09:30:00')->toIso8601String())
        ->and($slots)->toContain(Carbon::parse('2025-01-06 10:30:00')->toIso8601String());
});

test('a canceled appointment frees its slot again', function () {
    Appointment::factory()->create([
        'employee_id' => $this->employee->id,
        'service_id' => $this->service->id,
        'starts_at' => '2025-01-06 10:00:00',
        'ends_at' => '2025-01-06 10:30:00',
        'status' => 'canceled',
        'canceled_at' => now(),
    ]);

    ($this->book)('2025-01-06 10:00:00')->assertStatus(201);
});

test('an employee cannot be booked for a service they do not offer', function () {
    $otherService = Service::factory()->create(['duration' => 30]);

    ($this->book)('2025-01-06 10:00:00', $otherService)->assertStatus(422);
});

test('rescheduling into a taken slot is rejected', function () {
    $user = User::factory()->create();
    $mine = Appointment::factory()->create([
        'employee_id' => $this->employee->id,
        'service_id' => $this->service->id,
        'user_id' => $user->id,
        'starts_at' => '2025-01-06 09:00:00',
        'ends_at' => '2025-01-06 09:30:00',
        'status' => 'pending',
    ]);
    ($this->book)('2025-01-06 10:00:00')->assertStatus(201);

    $this->actingAs($user, 'sanctum')
        ->postJson("/api/v1/my/appointments/{$mine->uuid}/reschedule", ['starts_at' => '2025-01-06 10:00:00'])
        ->assertStatus(422);

    // Moving by 15 minutes overlaps only the appointment itself, which is allowed.
    $this->actingAs($user, 'sanctum')
        ->postJson("/api/v1/my/appointments/{$mine->uuid}/reschedule", ['starts_at' => '2025-01-06 09:15:00'])
        ->assertOk();
});

test('an admin cancellation emails the customer', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $appointment = Appointment::factory()->create([
        'employee_id' => $this->employee->id,
        'service_id' => $this->service->id,
        'starts_at' => '2025-01-06 10:00:00',
        'ends_at' => '2025-01-06 10:30:00',
        'status' => 'pending',
    ]);

    $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/v1/admin/appointments/{$appointment->uuid}/status", ['status' => 'canceled'])
        ->assertOk();

    Queue::assertPushed(SendCancellationNotification::class);
});

test('admins address appointments by the uuid the API returns', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $appointment = Appointment::factory()->create([
        'employee_id' => $this->employee->id,
        'service_id' => $this->service->id,
        'starts_at' => '2025-01-06 11:00:00',
        'ends_at' => '2025-01-06 11:30:00',
        'status' => 'pending',
    ]);

    $listed = $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/appointments')
        ->assertOk()->json('data.0.uuid');

    $this->getJson("/api/v1/admin/appointments/{$listed}")->assertOk()->assertJsonPath('uuid', (string) $appointment->uuid);
    $this->patchJson("/api/v1/admin/appointments/{$listed}/status", ['status' => 'confirmed'])
        ->assertOk()->assertJsonPath('status', 'confirmed');
});
