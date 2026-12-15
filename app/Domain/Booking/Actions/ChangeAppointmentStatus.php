<?php

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Enums\AppointmentStatus;
use App\Domain\Booking\Events\AppointmentCanceled;
use App\Models\Appointment;

/**
 * An admin moving an appointment through its statuses. Unlike a customer,
 * an admin may change past appointments (to completed or no_show).
 */
class ChangeAppointmentStatus
{
    public function handle(Appointment $appointment, AppointmentStatus $status): Appointment
    {
        $isNewCancellation = $status === AppointmentStatus::Canceled && ! $appointment->isCanceled();

        $changes = ['status' => $status];

        if ($isNewCancellation) {
            $changes['canceled_at'] = now();
        }

        $appointment->update($changes);

        if ($isNewCancellation) {
            AppointmentCanceled::dispatch($appointment);
        }

        return $appointment->fresh(['employee', 'service']);
    }
}
