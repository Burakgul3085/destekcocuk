<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->name(), 'email' => fake()->unique()->safeEmail(), 'password' => 'Deneme12345', 'role' => Role::Admin, 'is_active' => true, 'remember_token' => Str::random(10)];
    }

    public function super(): static
    {
        return $this->state(['role' => Role::SuperAdmin]);
    }
}
