<?php

namespace Database\Factories;

use App\Models\Resource;
use App\Models\TimeOff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeOff>
 */
class TimeOffFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'resource_id' => Resource::factory(),
            'starts_at' => '2027-05-10 02:00:00',
            'ends_at' => '2027-05-10 10:00:00',
            'reason' => null,
        ];
    }
}
