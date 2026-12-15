<?php

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Actions\Concerns\LocksEmployee;
use App\Domain\Booking\Contracts\SlotAvailability;
use App\Domain\Booking\Events\AppointmentRescheduled;
use App\Domain\Booking\Exceptions\SlotUnavailable;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Models\Appointment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class RescheduleAppointment
{
    use LocksEmployee;

    public function __construct(private readonly SlotAvailability $availability)
    {
    }

    /**
     * @throws BusinessRuleViolation when the appointment cannot be moved.
     * @throws SlotUnavailable when the new time is taken.
     */
    public function handle(Appointment $appointment, CarbonInterface $newStartsAt): Appointment
    {
        if ($appointment->isCanceled()) {
            throw new BusinessRuleViolation('Cannot reschedule a canceled appointment.');
        }

        if ($appointment->starts_at->isPast()) {
            throw new BusinessRuleViolation('Cannot reschedule a past appointment.');
        }

        if ($newStartsAt->eq($appointment->starts_at)) {
            throw new BusinessRuleViolation('The new time is the same as the current appointment time.');
        }

        $appointment->loadMissing('service');

        DB::transaction(function () use ($appointment, $newStartsAt) {
            $employee = $this->lockEmployee($appointment->employee_id);

            if (! $this->availability->isAvailable($employee, $appointment->service, $newStartsAt, $appointment)) {
                throw new SlotUnavailable();
            }

            $appointment->update([
                'starts_at' => $newStartsAt,
                'ends_at' => $newStartsAt->copy()->addMinutes($appointment->service->duration),
                'rescheduled_at' => now(),
            ]);
        });

        AppointmentRescheduled::dispatch($appointment);

        return $appointment->fresh(['employee', 'service']);
    }
}
