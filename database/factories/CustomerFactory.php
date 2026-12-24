<?php

namespace Database\Factories;

use App\Enums\CustomerOrigin;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'origin' => CustomerOrigin::Store,
            'phone' => fake()->numerify('3388 ######'),
        ];
    }

    public function social(): static
    {
        return $this->state(fn () => [
            'origin' => CustomerOrigin::Social,
            'instagram' => fake()->unique()->lexify('cliente.??????'),
        ]);
    }
}
