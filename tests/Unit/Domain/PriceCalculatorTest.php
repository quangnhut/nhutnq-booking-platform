<?php

use App\Domain\Pricing\Money;
use App\Domain\Pricing\PriceCalculator;
use App\Domain\Pricing\PriceRule;
use App\Enums\Currency;
use Carbon\CarbonImmutable;

/**
 * Weekdays 17:00-21:00 on the service "court-60", unless overridden.
 *
 * @param  array<string, mixed>  $overrides
 */
function priceRule(array $overrides = []): PriceRule
{
    return new PriceRule(...[
        'id' => 1,
        'serviceId' => 'court-60',
        'resourceId' => null,
        'weekdays' => [1, 2, 3, 4, 5],
        'startTime' => '17:00:00',
        'endTime' => '21:00:00',
        'price' => new Money(300000, Currency::Vnd),
        'priority' => 0,
        ...$overrides,
    ]);
}

/**
 * The price of "court-60" on "court-1", base price 200000 VND. 2027-01-04 is a Monday.
 *
 * @param  list<PriceRule>  $rules
 */
function priceAt(string $localStart, array $rules): int
{
    return (new PriceCalculator)->calculate(
        new Money(200000, Currency::Vnd),
        'court-60',
        ['court-1'],
        CarbonImmutable::parse($localStart, 'Asia/Ho_Chi_Minh'),
        $rules,
    )->amount;
}

test('without rules the base price applies', function () {
    expect(priceAt('2027-01-04 18:00', []))->toBe(200000);
});

test('a peak rule applies inside its window only', function (string $localStart, int $price) {
    expect(priceAt($localStart, [priceRule()]))->toBe($price);
})->with([
    'before' => ['2027-01-04 16:59', 200000],
    'at the start' => ['2027-01-04 17:00', 300000],
    'last minute' => ['2027-01-04 20:59', 300000],
    'at the end' => ['2027-01-04 21:00', 200000],
    'on a Sunday' => ['2027-01-10 18:00', 200000],
]);

test('a window ending at 00:00 runs to the end of the day', function () {
    $rules = [priceRule(['startTime' => '22:00:00', 'endTime' => '00:00:00'])];

    expect(priceAt('2027-01-04 23:59', $rules))->toBe(300000)
        ->and(priceAt('2027-01-05 00:00', $rules))->toBe(200000);
});

test('a rule only applies to its service and resource', function (array $target, int $price) {
    expect(priceAt('2027-01-04 18:00', [priceRule($target)]))->toBe($price);
})->with([
    'other service' => [['serviceId' => 'court-90'], 200000],
    'any service on this resource' => [['serviceId' => null, 'resourceId' => 'court-1'], 300000],
    'any service on another resource' => [['serviceId' => null, 'resourceId' => 'court-2'], 200000],
    'this service on another resource' => [['resourceId' => 'court-2'], 200000],
]);

test('the highest priority wins when rules overlap', function () {
    $low = priceRule(['id' => 1, 'price' => new Money(300000, Currency::Vnd), 'priority' => 1]);
    $high = priceRule(['id' => 2, 'price' => new Money(250000, Currency::Vnd), 'priority' => 5]);

    expect(priceAt('2027-01-04 18:00', [$low, $high]))->toBe(250000)
        ->and(priceAt('2027-01-04 18:00', [$high, $low]))->toBe(250000);
});

test('the oldest rule wins on equal priority, whatever the order', function () {
    $old = priceRule(['id' => 1, 'price' => new Money(300000, Currency::Vnd)]);
    $new = priceRule(['id' => 2, 'price' => new Money(250000, Currency::Vnd)]);

    expect(priceAt('2027-01-04 18:00', [$new, $old]))->toBe(300000)
        ->and(priceAt('2027-01-04 18:00', [$old, $new]))->toBe(300000);
});

test('the price keeps the currency of the base price', function () {
    $price = (new PriceCalculator)->calculate(
        new Money(2500, Currency::Usd),
        'court-60',
        [],
        CarbonImmutable::parse('2027-01-04 18:00', 'America/New_York'),
        [priceRule(['price' => new Money(3550, Currency::Usd)])],
    );

    expect($price)->toEqual(new Money(3550, Currency::Usd))
        ->and($price->format())->toBe('$35.50');
});

test('a rule in another currency is ignored', function () {
    expect(priceAt('2027-01-04 18:00', [priceRule(['price' => new Money(3550, Currency::Usd)])]))->toBe(200000);
});
