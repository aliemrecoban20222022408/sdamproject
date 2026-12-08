<?php

namespace Tests\Feature;

use App\Models\Todo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TodoListTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_page_lists_todos(): void
    {
        $this->withoutVite();

        $todo = Todo::factory()->create([
            'title' => 'Buy groceries',
        ]);

        $response = $this->get(route('todos.index'));

        $response->assertOk();
        $response->assertSee('Buy groceries');
        $response->assertSee($todo->title);
    }

    public function test_a_todo_can_be_created(): void
    {
        $response = $this->post(route('todos.store'), [
            'title' => 'Finish the report',
        ]);

        $response->assertRedirect(route('todos.index'));
        $this->assertDatabaseHas('todos', [
            'title' => 'Finish the report',
            'is_completed' => false,
        ]);
    }

    public function test_store_requires_a_title(): void
    {
        $response = $this->from(route('todos.index'))
            ->post(route('todos.store'), [
                'title' => '',
            ]);

        $response->assertRedirect(route('todos.index'));
        $response->assertSessionHasErrors('title');
        $this->assertDatabaseCount('todos', 0);
    }

    public function test_a_todo_can_be_toggled(): void
    {
        $todo = Todo::factory()->create([
            'is_completed' => false,
        ]);

        $response = $this->patch(route('todos.update', $todo));

        $response->assertRedirect(route('todos.index'));
        $this->assertTrue($todo->fresh()->is_completed);
    }

    public function test_a_todo_can_be_deleted(): void
    {
        $todo = Todo::factory()->create();

        $response = $this->delete(route('todos.destroy', $todo));

        $response->assertRedirect(route('todos.index'));
        $this->assertDatabaseMissing('todos', [
            'id' => $todo->id,
        ]);
    }
}
