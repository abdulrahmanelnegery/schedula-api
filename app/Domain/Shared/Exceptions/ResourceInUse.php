<?php

namespace App\Domain\Shared\Exceptions;

use DomainException;

/**
 * A record cannot be removed because other records still depend on it.
 * The HTTP layer answers it with 409 Conflict.
 */
class ResourceInUse extends DomainException
{
}
