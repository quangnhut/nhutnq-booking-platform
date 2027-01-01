<?php

namespace Database\Factories;

use App\Models\Resource;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * Define the model's default state: Monday 09:00–17:00.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'resource_id' => Resource::factory(),
            'weekday' => 1,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'effective_from' => null,
            'effective_until' => null,
        ];
    }
}
