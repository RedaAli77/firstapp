<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),

            'description' => fake()->paragraph(),

            'teacher_id' => User::factory()->state([
                'role' => 'teacher',
            ]),

            'price' => fake()->randomFloat(
                2,
                0,
                500
            ),

            'status' => 'draft',
        ];
    }
}