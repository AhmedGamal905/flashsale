<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Hold;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hold = Hold::factory()->create();

        return [
            'hold_id' => $hold->id,
            'product_id' => $hold->product_id,
            'total_amount' => fake()->randomFloat(2, 10, 1000),
            'status' => OrderStatus::PENDING,
        ];
    }
}
