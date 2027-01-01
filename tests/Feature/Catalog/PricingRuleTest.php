<?php

use App\Domain\Pricing\PriceCalculator;
use App\Models\Business;
use App\Models\PricingRule;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a stored rule prices a service through the calculator', function () {
    $business = Business::factory()->create();
    $service = Service::factory()->for($business)->create(['price' => 200000]);
    PricingRule::factory()->for($business)->create(['service_id' => $service->id, 'price' => 300000]);
    $this->withBusiness($business);

    $rules = array_values(PricingRule::all()->map->toPriceRule()->all());
    $priceAt = fn (string $time) => (new PriceCalculator)->calculate(
        $service->basePrice(), $service->id, [], CarbonImmutable::parse("2027-01-04 {$time}", 'Asia/Ho_Chi_Minh'), $rules,
    )->amount;

    expect($priceAt('17:00'))->toBe(300000)
        ->and($priceAt('21:00'))->toBe(200000);
});
