<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_loads(): void
    {
        $this->get('/')->assertOk()->assertSee('Dashboard');
    }

    public function test_stats_count_tasks_by_status(): void
    {
        Task::factory()->create(['status' => 'pending', 'priority' => 'low', 'due_date' => null]);
        Task::factory()->create(['status' => 'done', 'priority' => 'low', 'due_date' => null]);
        Task::factory()->create(['status' => 'done', 'priority' => 'low', 'due_date' => null]);

        $stats = DashboardStats::get();

        $this->assertSame(3, $stats['total']);
        $this->assertSame(1, $stats['pending']);
        $this->assertSame(2, $stats['done']);
    }

    public function test_stats_cache_is_cleared_when_a_task_changes(): void
    {
        $this->assertSame(0, DashboardStats::get()['total']);

        Task::factory()->create();

        $this->assertSame(1, DashboardStats::get()['total']);
    }

    public function test_overdue_tasks_are_counted(): void
    {
        Task::factory()->create(['status' => 'pending', 'due_date' => now()->subDays(3)]);
        Task::factory()->create(['status' => 'done', 'due_date' => now()->subDays(3)]);
        Task::factory()->create(['status' => 'pending', 'due_date' => now()->addDays(3)]);

        $this->assertSame(1, DashboardStats::get()['overdue']);
    }

    public function test_status_page_loads(): void
    {
        $this->get('/status')->assertOk()->assertSee('System Status');
    }

    public function test_stats_include_tasks_per_category(): void
    {
        $category = \App\Models\Category::factory()->create(['name' => 'Zed']);
        Task::factory()->count(2)->create(['category_id' => $category->id]);
        Task::factory()->create(['category_id' => null]);

        $rows = collect(DashboardStats::get()['by_category'])->keyBy('name');

        $this->assertSame(2, $rows['Zed']['count']);
        $this->assertSame(1, $rows['Uncategorized']['count']);
    }
}
