<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseFactory extends Factory
{
    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'item_id' => Item::factory(),
            'price' => $this->faker->numberBetween(100, 10000),
            'payment_method' => $this->faker->randomElement(array_keys(\App\Models\Purchase::PAYMENT_METHODS)),
            'postal_code' => $this->faker->postcode,
            'address' => $this->faker->address,
            'building_name' => $this->faker->optional()->secondaryAddress,
            'status' => 'completed',
        ];
    }
}
