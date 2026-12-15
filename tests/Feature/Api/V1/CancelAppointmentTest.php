<?php

use App\Domain\Booking\Events\AppointmentCanceled;
use App\Jobs\SendCancellationNotification;
use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();

    $this->user = User::factory()->create();
    $service = Service::factory()->create(['duration' => 30]);

    $this->appointment = Appointment::factory()->create([
        'employee_id' => Employee::factory()->create()->id,
        'service_id' => $service->id,
        'user_id' => $this->user->id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addMinutes(30),
        'status' => 'pending',
    ]);
});

test('customer can cancel their upcoming appointment and gets an email', function () {
    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/cancel")
        ->assertOk()
        ->assertJsonPath('status', 'canceled');

    expect($this->appointment->fresh()->canceled_at)->not->toBeNull();
    Queue::assertPushed(SendCancellationNotification::class);
});

test('cancelling raises the AppointmentCanceled event once', function () {
    Event::fake([AppointmentCanceled::class]);

    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/cancel")
        ->assertOk();

    Event::assertDispatchedTimes(AppointmentCanceled::class, 1);
});

test('cancelling twice is refused', function () {
    $this->actingAs($this->user)->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/cancel")->assertOk();

    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/cancel")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Appointment is already canceled.');
});

test('a past appointment cannot be cancelled', function () {
    $this->appointment->update(['starts_at' => now()->subHour(), 'ends_at' => now()->subMinutes(30)]);

    $this->actingAs($this->user)
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/cancel")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Cannot cancel a past appointment.');
});

test('a customer cannot cancel someone else\'s appointment', function () {
    $this->actingAs(User::factory()->create())
        ->postJson("/api/v1/my/appointments/{$this->appointment->uuid}/cancel")
        ->assertNotFound();

    Queue::assertNothingPushed();
});
