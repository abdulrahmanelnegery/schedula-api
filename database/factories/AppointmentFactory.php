<?php

namespace Database\Factories;

use App\Models\appointment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // 'uuid' => fake()->uuid(),
            'name' => fake()->name(),
            'email' => fake()->email(),
        ];
    }
}
