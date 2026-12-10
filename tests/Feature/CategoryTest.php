<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_can_be_created(): void
    {
        $this->post('/categories', ['name' => 'Docker', 'color' => '#0ea5e9'])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', ['name' => 'Docker']);
    }

    public function test_category_name_must_be_unique(): void
    {
        Category::factory()->create(['name' => 'Work']);

        $this->post('/categories', ['name' => 'Work', 'color' => '#000000'])
            ->assertSessionHasErrors('name');
    }

    public function test_color_must_be_a_hex_value(): void
    {
        $this->post('/categories', ['name' => 'Bad', 'color' => 'red'])
            ->assertSessionHasErrors('color');
    }

    public function test_category_can_be_updated_without_unique_clash(): void
    {
        $category = Category::factory()->create(['name' => 'Work', 'color' => '#111111']);

        $this->put("/categories/{$category->id}", ['name' => 'Work', 'color' => '#222222'])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'color' => '#222222']);
    }

    public function test_deleting_a_category_keeps_its_tasks(): void
    {
        $category = Category::factory()->create();
        $task = Task::factory()->create(['category_id' => $category->id]);

        $this->delete("/categories/{$category->id}")->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertNull($task->fresh()->category_id);
    }

    public function test_category_crud_returns_json_for_modals(): void
    {
        $this->postJson('/categories', ['name' => 'Modal Category', 'color' => '#123456'])
            ->assertOk()->assertJson(['message' => 'Category created successfully.']);

        $category = Category::where('name', 'Modal Category')->firstOrFail();

        $this->putJson("/categories/{$category->id}", ['name' => 'Renamed', 'color' => '#123456'])
            ->assertOk()->assertJson(['message' => 'Category updated successfully.']);

        $this->deleteJson("/categories/{$category->id}")
            ->assertOk()->assertJson(['message' => 'Category deleted. Its tasks were kept.']);
    }

    public function test_category_validation_errors_are_json(): void
    {
        $this->postJson('/categories', ['name' => '', 'color' => 'nope'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'color']);
    }
}
