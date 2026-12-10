<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_tasks_index_lists_tasks(): void
    {
        Task::factory()->create(['title' => 'Learn Eloquent']);

        $this->get('/tasks')->assertOk()->assertSee('Learn Eloquent');
    }

    public function test_task_can_be_created(): void
    {
        $category = Category::factory()->create();

        $response = $this->post('/tasks', [
            'title' => 'Write documentation',
            'description' => 'README likhvu',
            'status' => 'pending',
            'priority' => 'high',
            'due_date' => '2026-12-31',
            'category_id' => $category->id,
        ]);

        $response->assertRedirect(route('tasks.index'));
        $this->assertDatabaseHas('tasks', [
            'title' => 'Write documentation',
            'priority' => 'high',
            'category_id' => $category->id,
        ]);
    }

    public function test_title_is_required(): void
    {
        $this->post('/tasks', ['status' => 'pending', 'priority' => 'low'])
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->post('/tasks', ['title' => 'X', 'status' => 'nope', 'priority' => 'low'])
            ->assertSessionHasErrors('status');
    }

    public function test_task_can_be_updated(): void
    {
        $task = Task::factory()->create(['title' => 'Old title']);

        $this->put("/tasks/{$task->id}", [
            'title' => 'New title',
            'status' => 'in_progress',
            'priority' => 'medium',
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'New title', 'status' => 'in_progress']);
    }

    public function test_task_can_be_deleted(): void
    {
        $task = Task::factory()->create();

        $this->delete("/tasks/{$task->id}")->assertRedirect(route('tasks.index'));

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_task_can_be_toggled_done_and_back(): void
    {
        $task = Task::factory()->create(['status' => 'pending']);

        $this->patch("/tasks/{$task->id}/toggle");
        $this->assertSame('done', $task->fresh()->status);

        $this->patch("/tasks/{$task->id}/toggle");
        $this->assertSame('pending', $task->fresh()->status);
    }

    public function test_tasks_can_be_filtered_and_searched(): void
    {
        Task::factory()->create(['title' => 'Alpha job', 'status' => 'done']);
        Task::factory()->create(['title' => 'Beta job', 'status' => 'pending']);

        $this->get('/tasks?status=done')->assertSee('Alpha job')->assertDontSee('Beta job');
        $this->get('/tasks?q=Beta')->assertSee('Beta job')->assertDontSee('Alpha job');
    }

    public function test_task_can_be_created_via_ajax_modal(): void
    {
        $this->postJson('/tasks', [
            'title' => 'Created from the modal',
            'status' => 'pending',
            'priority' => 'medium',
        ])->assertOk()->assertJson(['message' => 'Task created successfully.']);

        $this->assertDatabaseHas('tasks', ['title' => 'Created from the modal']);
    }

    public function test_validation_errors_are_returned_as_json(): void
    {
        $this->postJson('/tasks', ['status' => 'pending', 'priority' => 'low'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_update_toggle_and_delete_return_json(): void
    {
        $task = Task::factory()->create(['status' => 'pending']);

        $this->putJson("/tasks/{$task->id}", ['title' => 'Edited', 'status' => 'pending', 'priority' => 'low'])
            ->assertOk()->assertJson(['message' => 'Task updated successfully.']);

        $this->patchJson("/tasks/{$task->id}/toggle")
            ->assertOk()->assertJson(['message' => 'Task marked as done.']);

        $this->patchJson("/tasks/{$task->id}/toggle")
            ->assertOk()->assertJson(['message' => 'Task reopened and moved back to Pending.']);

        $this->deleteJson("/tasks/{$task->id}")
            ->assertOk()->assertJson(['message' => 'Task deleted successfully.']);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_search_also_matches_the_category_name(): void
    {
        $category = Category::factory()->create(['name' => 'Zebra Projects']);
        Task::factory()->create(['title' => 'Inside category', 'category_id' => $category->id]);
        Task::factory()->create(['title' => 'Outside category']);

        $this->get('/tasks?q=Zebra')->assertSee('Inside category')->assertDontSee('Outside category');
    }

    public function test_search_ignores_extra_spaces(): void
    {
        Task::factory()->create(['title' => 'Learn Redis']);

        $this->get('/tasks?q=%20Redis%20')->assertSee('Learn Redis');
    }

    public function test_page_beyond_the_last_page_redirects_to_the_last_page(): void
    {
        Task::factory()->count(11)->create();

        $this->get('/tasks?page=5')->assertRedirect(route('tasks.index', ['page' => 2]));
    }
}
