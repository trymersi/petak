<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'phone_e164' => '+628'.fake()->unique()->numerify('##########'),
            'name' => fake()->name(),
        ];
    }
}
