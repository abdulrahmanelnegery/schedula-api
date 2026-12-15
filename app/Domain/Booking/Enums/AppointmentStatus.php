<?php

namespace App\Domain\Booking\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Canceled = 'canceled';
    case Completed = 'completed';
    case NoShow = 'no_show';

    /**
     * Statuses that still hold a time slot and still get a reminder.
     *
     * @return list<self>
     */
    public static function upcoming(): array
    {
        return [self::Pending, self::Confirmed];
    }
}
