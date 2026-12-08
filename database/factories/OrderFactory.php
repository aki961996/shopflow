<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'total' => 1000,
            'status' => Order::STATUS_PAID,
            'transaction_id' => 'txn_test',
        ];
    }
}
