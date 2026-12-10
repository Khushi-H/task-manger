<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Task;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Laravel Learning', 'color' => '#ef4444'],
            ['name' => 'Docker & DevOps', 'color' => '#0ea5e9'],
            ['name' => 'Office Work', 'color' => '#22c55e'],
            ['name' => 'Personal', 'color' => '#a855f7'],
        ])->map(fn (array $c) => Category::firstOrCreate(['name' => $c['name']], $c));

        $learning = $categories->firstWhere('name', 'Laravel Learning');
        $docker = $categories->firstWhere('name', 'Docker & DevOps');

        $demo = [
            ['Complete the Laradock setup', $docker, 'done', 'high'],
            ['Understand routes and controllers', $learning, 'done', 'high'],
            ['Learn Eloquent relationships (hasMany / belongsTo)', $learning, 'in_progress', 'high'],
            ['Practice form validation with Form Requests', $learning, 'in_progress', 'medium'],
            ['Speed up the dashboard with Redis cache', $learning, 'done', 'medium'],
            ['Inspect the database tables in phpMyAdmin', $docker, 'pending', 'low'],
        ];

        foreach ($demo as [$title, $category, $status, $priority]) {
            Task::firstOrCreate(
                ['title' => $title],
                [
                    'category_id' => $category->id,
                    'status' => $status,
                    'priority' => $priority,
                    'due_date' => now()->addDays(rand(-2, 10)),
                ]
            );
        }

        Task::factory(8)->recycle($categories)->create();
    }
}
