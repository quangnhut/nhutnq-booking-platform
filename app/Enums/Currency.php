<?php

namespace App\Enums;

enum Currency: string
{
    case Vnd = 'VND';
    case Usd = 'USD';

    /**
     * How many decimals the minor unit has: 10.50 USD is stored as 1050, 150000 VND as 150000.
     */
    public function decimals(): int
    {
        return match ($this) {
            self::Vnd => 0,
            self::Usd => 2,
        };
    }
}
