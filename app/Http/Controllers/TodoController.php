<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class TodoController extends Controller
{
    public function index(): View
    {
        $todos = Todo::query()
            ->latest()
            ->get();

        Log::info('Todo list viewed.', [
            'event' => 'todos.index',
            'todo_count' => $todos->count(),
        ]);

        return view('todos.index', [
            'todos' => $todos,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        try {
            $todo = Todo::query()->create([
                'title' => $validated['title'],
                'is_completed' => false,
            ]);
        } catch (Throwable $exception) {
            Log::error('Failed to create todo.', [
                'event' => 'todos.store',
                'title' => $validated['title'],
                'exception' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        Log::info('Todo created.', [
            'event' => 'todos.store',
            'todo_id' => $todo->id,
            'title' => $todo->title,
        ]);

        return redirect()
            ->route('todos.index')
            ->with('status', 'Task added.');
    }

    public function update(Todo $todo): RedirectResponse
    {
        $wasCompleted = $todo->is_completed;

        try {
            $todo->update([
                'is_completed' => ! $todo->is_completed,
            ]);
        } catch (Throwable $exception) {
            Log::error('Failed to update todo.', [
                'event' => 'todos.update',
                'todo_id' => $todo->id,
                'exception' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        Log::info('Todo completion toggled.', [
            'event' => 'todos.update',
            'todo_id' => $todo->id,
            'from' => $wasCompleted,
            'to' => $todo->is_completed,
        ]);

        if ($wasCompleted && ! $todo->is_completed) {
            Log::warning('Completed todo was marked incomplete.', [
                'event' => 'todos.update.reopened',
                'todo_id' => $todo->id,
                'title' => $todo->title,
            ]);
        }

        return redirect()
            ->route('todos.index')
            ->with('status', 'Task updated.');
    }

    public function destroy(Todo $todo): RedirectResponse
    {
        $todoId = $todo->id;
        $title = $todo->title;

        try {
            $todo->delete();
        } catch (Throwable $exception) {
            Log::error('Failed to delete todo.', [
                'event' => 'todos.destroy',
                'todo_id' => $todoId,
                'exception' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        Log::info('Todo deleted.', [
            'event' => 'todos.destroy',
            'todo_id' => $todoId,
            'title' => $title,
        ]);

        return redirect()
            ->route('todos.index')
            ->with('status', 'Task deleted.');
    }
}
