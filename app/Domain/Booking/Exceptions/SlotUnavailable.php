<?php

namespace App\Domain\Booking\Exceptions;

use App\Domain\Shared\Exceptions\BusinessRuleViolation;

class SlotUnavailable extends BusinessRuleViolation
{
    public function __construct()
    {
        parent::__construct('The selected time slot is not available.');
    }
}
