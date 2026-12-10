<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Category;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = Task::with('category')
            ->search($request->query('q'))
            ->ofStatus($request->query('status'))
            ->ofPriority($request->query('priority'))
            ->ofCategory($request->query('category_id'))
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // After deleting the last task on a page, go back to the last page that still has tasks.
        if ($tasks->isEmpty() && $tasks->currentPage() > 1) {
            return redirect()->route('tasks.index', array_merge($request->query(), ['page' => $tasks->lastPage()]));
        }

        return view('tasks.index', [
            'tasks' => $tasks,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(TaskRequest $request)
    {
        Task::create($request->validated());

        return $this->respond($request, 'Task created successfully.', route('tasks.index'));
    }

    public function update(TaskRequest $request, Task $task)
    {
        $task->update($request->validated());

        return $this->respond($request, 'Task updated successfully.', route('tasks.index'));
    }

    public function destroy(Request $request, Task $task)
    {
        $task->delete();

        return $this->respond($request, 'Task deleted successfully.', route('tasks.index'));
    }

    public function toggle(Request $request, Task $task)
    {
        $markDone = $task->status !== 'done';
        $task->update(['status' => $markDone ? 'done' : 'pending']);

        return $this->respond(
            $request,
            $markDone ? 'Task marked as done.' : 'Task reopened and moved back to Pending.',
            route('tasks.index')
        );
    }
}
