<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(1000, 200000);
        $shipping = 6000;

        return [
            'user_id' => User::factory(),
            'status' => Order::STATUS_PENDING,
            'subtotal_cents' => $subtotal,
            'shipping_cents' => $shipping,
            'total_cents' => $subtotal + $shipping,
            'shipping_name' => fake()->name(),
            'shipping_phone' => fake()->numerify('01#########'),
            'shipping_address' => fake()->streetAddress(),
            'shipping_city' => fake()->city(),
            'payment_ref' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Order::STATUS_PAID,
            'payment_ref' => fake()->uuid(),
        ]);
    }
}
