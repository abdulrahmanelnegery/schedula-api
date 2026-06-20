<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $name = fake()->words(2, true),
            'slug' => str()->slug($name),
            'duration' => fake()->randomElement([30, 45, 60, 90]),
            'price' => 2000,
        ];
    }
}
