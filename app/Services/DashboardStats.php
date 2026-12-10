<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Task;
use Illuminate\Support\Facades\Cache;

/**
 * Dashboard numbers are read from MySQL once and cached (Redis) for 5 minutes.
 * The cache is cleared automatically whenever a task or category changes.
 */
class DashboardStats
{
    // "v2" because the cached array has more keys than the first version of the app.
    public const KEY = 'dashboard:stats:v2';

    public const TTL_SECONDS = 300;

    public static function get(): array
    {
        return Cache::remember(self::KEY, self::TTL_SECONDS, function () {
            $byCategory = Category::withCount('tasks')
                ->orderByDesc('tasks_count')
                ->orderBy('name')
                ->limit(6)
                ->get()
                ->map(fn (Category $c) => [
                    'name' => $c->name,
                    'color' => $c->color,
                    'count' => $c->tasks_count,
                ])
                ->all();

            $uncategorized = Task::whereNull('category_id')->count();
            if ($uncategorized > 0) {
                $byCategory[] = ['name' => 'Uncategorized', 'color' => '#9ca3af', 'count' => $uncategorized];
            }

            return [
                'total' => Task::count(),
                'pending' => Task::where('status', 'pending')->count(),
                'in_progress' => Task::where('status', 'in_progress')->count(),
                'done' => Task::where('status', 'done')->count(),
                'overdue' => Task::where('status', '!=', 'done')
                    ->whereNotNull('due_date')
                    ->where('due_date', '<', today()->toDateString())
                    ->count(),
                'high_open' => Task::where('priority', 'high')->where('status', '!=', 'done')->count(),
                'by_category' => $byCategory,
                'generated_at' => now()->toIso8601String(),
            ];
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::KEY);
    }
}
