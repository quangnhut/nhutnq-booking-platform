<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Business;
use App\Models\PricingRule;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingRule>
 */
class PricingRuleFactory extends Factory
{
    /**
     * Define the model's default state: weekday evenings for one service.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'service_id' => fn (array $attributes) => Service::factory()->state(['business_id' => $attributes['business_id']]),
            'resource_id' => null,
            'weekdays' => [1, 2, 3, 4, 5],
            'start_time' => '17:00',
            'end_time' => '21:00',
            'price' => 300000,
            'currency' => Currency::Vnd,
            'priority' => 0,
        ];
    }
}
