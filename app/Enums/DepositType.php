<?php

namespace App\Enums;

/**
 * What `services.deposit_value` means: nothing, an amount in minor units, or a whole percentage.
 */
enum DepositType: string
{
    case None = 'none';
    case Fixed = 'fixed';
    case Percent = 'percent';
}
