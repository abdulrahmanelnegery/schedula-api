<?php

namespace App\Domain\Shared\Exceptions;

use DomainException;

/**
 * A request that is well formed but breaks a business rule, such as
 * cancelling an appointment twice. The HTTP layer answers it with 422.
 */
class BusinessRuleViolation extends DomainException
{
}
