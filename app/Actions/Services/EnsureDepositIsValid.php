<?php

namespace App\Actions\Services;

use App\Enums\DepositType;
use Illuminate\Validation\ValidationException;

/**
 * A fixed deposit is at most the price, and a percentage is 1 to 100.
 */
final class EnsureDepositIsValid
{
    /**
     * @param  int  $value  minor units or percent, depending on the type
     * @param  int  $price  minor units
     */
    public function handle(DepositType $type, int $value, int $price): void
    {
        $error = match (true) {
            $type === DepositType::Percent && ($value < 1 || $value > 100) => __('Enter a percentage from 1 to 100.'),
            $type === DepositType::Fixed && $value < 1 => __('The deposit must be more than zero.'),
            $type === DepositType::Fixed && $value > $price => __('The deposit cannot be more than the price.'),
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['depositValue' => $error]);
        }
    }
}
