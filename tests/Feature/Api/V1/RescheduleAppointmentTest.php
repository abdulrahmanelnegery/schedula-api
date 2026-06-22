<?php

use App\Jobs\SendRescheduleNotification;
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
            'monday_ends_at' => '17:00',
            'tuesday_starts_at' => '09:00',
            'tuesday_ends_at' => '17:00',
        ]))
        ->create();
    $this->employee->services()->attach($this->service);

    $this->user = User::factory()->create();

    $this->appointment = Appointment::factory()->create([
        'employee_id' => $this->employee->id,
        'service_id' => $this->service->id,
        'user_id' => $this->user->id,
        'starts_at' => '2025-01-06 10:00:00',
        'ends_at' => '2025-01-06 10:30:00',
        'status' => 'pending',
    ]);
});

test('authenticated user can reschedule their appointment', function () {
    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/reschedule", [
            'starts_at' => '2025-01-06 11:00:00',
        ])
        ->assertOk()
        ->assertJsonFragment(['starts_at' => '2025-01-06T11:00:00+00:00'])
        ->assertJsonStructure(['uuid', 'status', 'starts_at', 'ends_at', 'rescheduled_at']);

    $this->appointment->refresh();
    expect($this->appointment->starts_at->format('H:i'))->toBe('11:00')
        ->and($this->appointment->ends_at->format('H:i'))->toBe('11:30')
        ->and($this->appointment->rescheduled_at)->not->toBeNull();

    Queue::assertPushed(SendRescheduleNotification::class);
});

test('reschedule fails when slot is unavailable', function () {
    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/reschedule", [
            'starts_at' => '2025-01-06 18:00:00', // outside working hours
        ])
        ->assertStatus(422)
        ->assertJsonFragment(['message' => 'The selected time slot is not available.']);

    Queue::assertNotPushed(SendRescheduleNotification::class);
});

test('reschedule fails when new time is the same as current', function () {
    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/reschedule", [
            'starts_at' => '2025-01-06 10:00:00',
        ])
        ->assertStatus(422)
        ->assertJsonFragment(['message' => 'The new time is the same as the current appointment time.']);
});

test('reschedule fails when appointment is canceled', function () {
    $this->appointment->update(['status' => 'canceled', 'canceled_at' => now()]);

    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/reschedule", [
            'starts_at' => '2025-01-06 11:00:00',
        ])
        ->assertStatus(422)
        ->assertJsonFragment(['message' => 'Cannot reschedule a canceled appointment.']);
});

test('reschedule fails when appointment is in the past', function () {
    $this->appointment->update(['starts_at' => now()->subHour()]);

    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/reschedule", [
            'starts_at' => '2025-01-06 11:00:00',
        ])
        ->assertStatus(422)
        ->assertJsonFragment(['message' => 'Cannot reschedule a past appointment.']);
});

test('reschedule fails when starts_at is in the past', function () {
    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/reschedule", [
            'starts_at' => '2025-01-05 10:00:00', // yesterday
        ])
        ->assertStatus(422);
});

test('unauthenticated user cannot reschedule', function () {
    $this->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/reschedule", [
        'starts_at' => '2025-01-06 11:00:00',
    ])->assertStatus(401);
});

test('user cannot reschedule another users appointment', function () {
    $otherUser = User::factory()->create();

    $this->actingAs($otherUser)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/reschedule", [
            'starts_at' => '2025-01-06 11:00:00',
        ])
        ->assertStatus(404);
});
