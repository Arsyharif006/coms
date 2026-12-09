<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        $username = fake()->unique()->userName();

        return [
            'name' => fake()->name(),
            'username' => $username,
            'email' => $username.'@example.com',
            'phone' => fake()->numerify('08##########'),
            'password' => Hash::make('password'),
            'is_active' => true,
        ];
    }
}
