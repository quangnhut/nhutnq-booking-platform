<?php

use App\Domain\Pricing\Money;
use App\Enums\Currency;

test('a typed amount becomes minor units', function (string $text, Currency $currency, int $amount) {
    expect(Money::parse($text, $currency))->toEqual(new Money($amount, $currency));
})->with([
    'VND' => ['150000', Currency::Vnd, 150000],
    'VND with dots' => ['1.150.000', Currency::Vnd, 1150000],
    'VND with commas' => ['150,000', Currency::Vnd, 150000],
    'USD whole' => ['10', Currency::Usd, 1000],
    'USD one decimal' => ['10.5', Currency::Usd, 1050],
    'USD grouped' => ['1,050.05', Currency::Usd, 105005],
    'USD that floats get wrong' => ['1.15', Currency::Usd, 115],
    'zero' => ['0', Currency::Usd, 0],
    'spaces around' => [' 10.50 ', Currency::Usd, 1050],
]);

test('an invalid amount is refused', function (string $text, Currency $currency) {
    expect(Money::parse($text, $currency))->toBeNull();
})->with([
    'empty' => ['', Currency::Usd],
    'negative' => ['-5', Currency::Usd],
    'text' => ['ten', Currency::Usd],
    'VND decimals' => ['1.5', Currency::Vnd],
    'too many USD decimals' => ['10.505', Currency::Usd],
    'bad grouping' => ['1,50', Currency::Usd],
    'mixed VND separators' => ['1.150,000', Currency::Vnd],
    'exponent' => ['1e5', Currency::Vnd],
    'too large' => ['1234567890123', Currency::Vnd],
]);

test('an amount is formatted for its currency', function (int $amount, Currency $currency, string $display, string $input) {
    $money = new Money($amount, $currency);

    expect($money->format())->toBe($display)
        ->and($money->toInput())->toBe($input)
        ->and(Money::parse($input, $currency))->toEqual($money);
})->with([
    'VND' => [1150000, Currency::Vnd, '1.150.000 ₫', '1150000'],
    'USD' => [105005, Currency::Usd, '$1,050.05', '1050.05'],
    'USD cents' => [5, Currency::Usd, '$0.05', '0.05'],
]);
