<?php

namespace App\Exceptions;

use LogicException;

/**
 * Thrown when business-owned data is touched without a current business,
 * so a missing tenant context fails loudly instead of leaking data.
 */
class MissingCurrentBusiness extends LogicException
{
    public function __construct()
    {
        parent::__construct('No current business is set.');
    }
}
