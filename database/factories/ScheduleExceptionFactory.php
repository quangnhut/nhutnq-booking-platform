<?php

namespace Database\Factories;

use App\Enums\ScheduleExceptionType;
use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use App\Models\ScheduleException;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleException>
 */
class ScheduleExceptionFactory extends Factory
{
    /**
     * Define the model's default state: a holiday of a location.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'location_id' => fn (array $attributes) => Location::factory()->state(['business_id' => $attributes['business_id']]),
            'resource_id' => null,
            'date' => '2027-09-02',
            'type' => ScheduleExceptionType::Closed,
            'name' => 'National Day',
            'start_time' => null,
            'end_time' => null,
        ];
    }

    /**
     * A holiday of the given location.
     */
    public function closing(Location $location): static
    {
        return $this->state(fn (array $attributes) => [
            'business_id' => $location->business_id,
            'location_id' => $location->id,
        ]);
    }

    /**
     * An extra opening of the given resource, 18:00–20:00.
     */
    public function opening(Resource $resource): static
    {
        return $this->state(fn (array $attributes) => [
            'business_id' => $resource->business_id,
            'location_id' => null,
            'resource_id' => $resource->id,
            'type' => ScheduleExceptionType::Open,
            'name' => null,
            'start_time' => '18:00',
            'end_time' => '20:00',
        ]);
    }
}
