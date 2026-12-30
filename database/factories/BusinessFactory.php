<?php

namespace Database\Factories;

use App\Enums\BusinessLocale;
use App\Enums\BusinessVertical;
use App\Enums\Currency;
use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'vertical' => BusinessVertical::Clinic,
            'timezone' => 'Asia/Ho_Chi_Minh',
            'currency' => Currency::Vnd,
            'locale' => BusinessLocale::Vi,
            'settings' => [],
            'is_active' => true,
        ];
    }

    /**
     * The business is switched off: its public page is not reachable.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
