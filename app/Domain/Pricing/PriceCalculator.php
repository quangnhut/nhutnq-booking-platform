<?php

namespace App\Domain\Pricing;

use Carbon\CarbonImmutable;

/**
 * The price of a booking: the matching rule with the highest priority, otherwise the base price.
 * Rules in another currency than the base price are ignored.
 */
final class PriceCalculator
{
    /**
     * @param  list<string>  $resourceIds  the resources the booking would use
     * @param  CarbonImmutable  $localStart  the start in the location's timezone
     * @param  list<PriceRule>  $rules
     */
    public function calculate(Money $base, string $serviceId, array $resourceIds, CarbonImmutable $localStart, array $rules): Money
    {
        $matching = array_filter($rules, fn (PriceRule $rule) => $rule->price->currency === $base->currency
            && $rule->matches($serviceId, $resourceIds, $localStart));

        // On equal priority the oldest rule wins, so the price never depends on query order.
        usort($matching, fn (PriceRule $a, PriceRule $b) => [$b->priority, $a->id] <=> [$a->priority, $b->id]);

        return $matching === [] ? $base : $matching[0]->price;
    }
}
