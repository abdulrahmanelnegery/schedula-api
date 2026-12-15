<?php

namespace App\Domain\Booking\Data;

use Carbon\CarbonImmutable;

/**
 * What a customer asks for when booking, already validated.
 */
final readonly class BookingData
{
    public function __construct(
        public int $employeeId,
        public int $serviceId,
        public CarbonImmutable $startsAt,
        public string $name,
        public string $email,
        public ?int $userId = null,
    ) {
    }
}
