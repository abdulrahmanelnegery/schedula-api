<?php

namespace App\Domain\Booking\Listeners;

use App\Domain\Booking\Events\AppointmentBooked;
use App\Domain\Booking\Events\AppointmentCanceled;
use App\Domain\Booking\Events\AppointmentRescheduled;
use App\Jobs\SendBookingConfirmation;
use App\Jobs\SendCancellationNotification;
use App\Jobs\SendRescheduleNotification;
use Illuminate\Events\Dispatcher;

/**
 * Observer: turns booking events into queued customer emails, so the
 * actions that change appointments know nothing about mail.
 */
class QueueAppointmentEmails
{
    public function onBooked(AppointmentBooked $event): void
    {
        SendBookingConfirmation::dispatch($event->appointment);
    }

    public function onRescheduled(AppointmentRescheduled $event): void
    {
        SendRescheduleNotification::dispatch($event->appointment);
    }

    public function onCanceled(AppointmentCanceled $event): void
    {
        SendCancellationNotification::dispatch($event->appointment);
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            AppointmentBooked::class => 'onBooked',
            AppointmentRescheduled::class => 'onRescheduled',
            AppointmentCanceled::class => 'onCanceled',
        ];
    }
}
