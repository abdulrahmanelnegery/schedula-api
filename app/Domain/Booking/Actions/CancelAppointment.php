<?php

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Enums\AppointmentStatus;
use App\Domain\Booking\Events\AppointmentCanceled;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Models\Appointment;

/**
 * A customer cancelling their own upcoming appointment.
 */
class CancelAppointment
{
    /**
     * @throws BusinessRuleViolation when it is already canceled or already started.
     */
    public function handle(Appointment $appointment): Appointment
    {
        if ($appointment->isCanceled()) {
            throw new BusinessRuleViolation('Appointment is already canceled.');
        }

        if ($appointment->starts_at->isPast()) {
            throw new BusinessRuleViolation('Cannot cancel a past appointment.');
        }

        $appointment->update([
            'status' => AppointmentStatus::Canceled,
            'canceled_at' => now(),
        ]);

        AppointmentCanceled::dispatch($appointment);

        return $appointment->fresh(['employee', 'service']);
    }
}
