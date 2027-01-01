<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\DepositType;
use App\Enums\ServiceKind;
use App\Models\Business;
use App\Models\Resource;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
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
            'name' => fake()->words(2, true),
            'kind' => ServiceKind::Appointment,
            'duration_minutes' => 60,
            'buffer_before' => 0,
            'buffer_after' => 0,
            'slot_interval_minutes' => 30,
            'price' => 200000,
            'currency' => Currency::Vnd,
            'deposit_type' => DepositType::None,
            'deposit_value' => 0,
            'min_notice_minutes' => null,
            'max_advance_days' => null,
            'requires_approval' => false,
            'is_active' => true,
        ];
    }

    /**
     * Add a requirement for one of the given resources.
     */
    public function requiring(Resource ...$resources): static
    {
        return $this->afterCreating(function (Service $service) use ($resources) {
            $service->requirements()
                ->create(['label' => 'Provider', 'quantity' => 1])
                ->resources()->attach(array_column($resources, 'id'));
        });
    }
}
