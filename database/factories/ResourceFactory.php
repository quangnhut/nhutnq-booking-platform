<?php

namespace Database\Factories;

use App\Enums\ResourceType;
use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Resource>
 */
class ResourceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'location_id' => fn (array $attributes) => Location::factory()->state(['business_id' => $attributes['business_id']]),
            'type' => ResourceType::Staff,
            'name' => fake()->name(),
            'user_id' => null,
            'is_active' => true,
        ];
    }

    /**
     * Place the resource at a location, in that location's business.
     */
    public function at(Location $location): static
    {
        return $this->state(fn (array $attributes) => [
            'business_id' => $location->business_id,
            'location_id' => $location->id,
        ]);
    }

    /**
     * The resource cannot be booked.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
