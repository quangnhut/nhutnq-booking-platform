<?php

namespace App\Domain\Pricing;

use App\Enums\Currency;

/**
 * An amount in the currency's minor unit. Reading and formatting never go through floats.
 */
final readonly class Money
{
    public function __construct(
        public int $amount,
        public Currency $currency,
    ) {}

    /**
     * Reads a typed amount: "150000" or "150.000" in VND, "10.5" or "1,050.50" in USD.
     * Null when it is not a valid, non-negative amount in this currency.
     */
    public static function parse(string $text, Currency $currency): ?self
    {
        $pattern = match ($currency) {
            Currency::Vnd => '/^(\d{1,12}|\d{1,3}(?:\.\d{3}){1,3}|\d{1,3}(?:,\d{3}){1,3})$/',
            Currency::Usd => '/^(\d{1,12}|\d{1,3}(?:,\d{3}){1,3})(?:\.(\d{1,2}))?$/',
        };

        if (preg_match($pattern, trim($text), $matches) !== 1) {
            return null;
        }

        $whole = str_replace(['.', ','], '', $matches[1]);
        $fraction = str_pad($matches[2] ?? '', $currency->decimals(), '0');

        return new self((int) ($whole.$fraction), $currency);
    }

    /**
     * For display: "150.000 ₫" or "$1,050.50".
     */
    public function format(): string
    {
        return match ($this->currency) {
            Currency::Vnd => $this->digits('.').' ₫',
            Currency::Usd => '$'.$this->digits(','),
        };
    }

    /**
     * For a form field: "150000" or "1050.50". parse() reads it back to the same amount.
     */
    public function toInput(): string
    {
        return $this->digits('');
    }

    private function digits(string $thousandsSeparator): string
    {
        $decimals = $this->currency->decimals();
        $unit = 10 ** $decimals;
        $whole = number_format(intdiv($this->amount, $unit), 0, '', $thousandsSeparator);

        return $decimals === 0
            ? $whole
            : $whole.'.'.str_pad((string) ($this->amount % $unit), $decimals, '0', STR_PAD_LEFT);
    }
}
