<?php

namespace Database\Factories;

use App\Models\CashTransfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashTransfer>
 */
class CashTransferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => today()->toDateString(),
            'amount' => fake()->numberBetween(1000, 50000),
            'note' => null,
        ];
    }
}
