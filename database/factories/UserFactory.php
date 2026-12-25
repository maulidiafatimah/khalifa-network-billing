<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => 'test_' . Str::random(20),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make(Str::random(40)),
            'role' => 'manager',
            'remember_token' => null,
        ];
    }
}
