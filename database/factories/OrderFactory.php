<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return ['client_id' => Client::factory(), 'total_amount' => '0.00', 'status' => 'pending'];
    }
}
