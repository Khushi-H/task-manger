<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => rtrim(fake()->sentence(4), '.'),
            'description' => fake()->optional(0.7)->paragraph(),
            'status' => fake()->randomElement(array_keys(Task::STATUSES)),
            'priority' => fake()->randomElement(array_keys(Task::PRIORITIES)),
            'due_date' => fake()->optional(0.8)->dateTimeBetween('-5 days', '+20 days'),
        ];
    }
}
