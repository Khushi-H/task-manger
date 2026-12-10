@extends('layouts.app')
@section('title', 'Tasks')

@section('content')
    @php
        $hasFilters = collect(request()->only(['q', 'status', 'priority', 'category_id']))->filter(fn ($v) => filled($v))->isNotEmpty();
    @endphp

    <div class="page-head">
        <div>
            <h1>Tasks</h1>
            <p class="sub">Create, search and manage everything you need to get done.</p>
        </div>
        <button type="button" class="btn" data-action="new" data-target="task-modal"><svg class="ic"><use href="#i-plus"/></svg><span>New Task</span></button>
    </div>

    {{-- Filters stay outside the refreshed area so the search box keeps focus while you type --}}
    <form id="filters" class="card filters" method="GET" action="{{ route('tasks.index') }}" autocomplete="off" role="search">
        <div class="search-box">
            <svg class="ic"><use href="#i-search"/></svg>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by title, description or category..." data-live-search aria-label="Search tasks">
        </div>
        <select name="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            @foreach (\App\Models\Task::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="priority" aria-label="Filter by priority">
            <option value="">All priorities</option>
            @foreach (\App\Models\Task::PRIORITIES as $value => $label)
                <option value="{{ $value }}" @selected(request('priority') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="category_id" aria-label="Filter by category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button type="button" class="btn ghost" data-action="reset-filters">Reset</button>
    </form>

    <div id="tasks-results" data-refresh>
        <div class="card">
            @if ($tasks->total() > 0)
                <p class="results-meta">Showing {{ $tasks->firstItem() }}&ndash;{{ $tasks->lastItem() }} of {{ $tasks->total() }} {{ \Illuminate\Support\Str::plural('task', $tasks->total()) }}</p>

                <table class="table-cards">
                    <thead>
                    <tr><th>Task</th><th>Category</th><th>Status</th><th>Priority</th><th>Due</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($tasks as $task)
                        <tr>
                            <td data-label="Task">
                                <div class="t-title">{{ $task->title }}</div>
                                @if ($task->description)
                                    <div class="t-desc">{{ \Illuminate\Support\Str::limit($task->description, 90) }}</div>
                                @endif
                            </td>
                            <td data-label="Category">
                                @if ($task->category)
                                    <span class="cat-chip"><span class="dot" style="background:{{ $task->category->color }}"></span>{{ $task->category->name }}</span>
                                @else
                                    <span class="muted">&mdash;</span>
                                @endif
                            </td>
                            <td data-label="Status"><span class="badge {{ $task->status }}">{{ \App\Models\Task::STATUSES[$task->status] ?? $task->status }}</span></td>
                            <td data-label="Priority"><span class="badge {{ $task->priority }}">{{ \App\Models\Task::PRIORITIES[$task->priority] ?? $task->priority }}</span></td>
                            <td data-label="Due">
                                @if ($task->due_date)
                                    <span @class(['overdue' => $task->isOverdue()])>{{ $task->due_date->format('d M Y') }}</span>
                                @else
                                    <span class="muted">&mdash;</span>
                                @endif
                            </td>
                            <td class="actions" data-label="">
                                @if ($task->status === 'done')
                                    <button type="button" class="icon-btn info" title="Reopen" aria-label="Reopen task"
                                            data-action="confirm" data-method="PATCH" data-url="{{ route('tasks.toggle', $task) }}"
                                            data-variant="primary" data-confirm="Reopen task"
                                            data-title="Reopen this task?"
                                            data-message="“{{ $task->title }}” will be moved back to Pending."><svg class="ic"><use href="#i-undo"/></svg></button>
                                @else
                                    <button type="button" class="icon-btn ok" title="Mark as done" aria-label="Mark task as done"
                                            data-action="confirm" data-method="PATCH" data-url="{{ route('tasks.toggle', $task) }}"
                                            data-variant="success" data-confirm="Mark as done"
                                            data-title="Mark as done?"
                                            data-message="“{{ $task->title }}” will be marked as completed."><svg class="ic"><use href="#i-check"/></svg></button>
                                @endif
                                <button type="button" class="icon-btn info" title="Edit" aria-label="Edit task"
                                        data-action="edit" data-target="task-modal" data-item="{{ json_encode($task->toModalData()) }}"><svg class="ic"><use href="#i-edit"/></svg></button>
                                <button type="button" class="icon-btn bad" title="Delete" aria-label="Delete task"
                                        data-action="confirm" data-method="DELETE" data-url="{{ route('tasks.destroy', $task) }}"
                                        data-variant="danger" data-confirm="Yes, delete"
                                        data-title="Delete this task?"
                                        data-message="“{{ $task->title }}” will be permanently deleted. This cannot be undone."><svg class="ic"><use href="#i-trash"/></svg></button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                @include('partials.pagination', ['paginator' => $tasks])
            @else
                <div class="empty">
                    <div class="big"><svg class="ic"><use href="#i-{{ $hasFilters ? 'search' : 'inbox' }}"/></svg></div>
                    @if ($hasFilters)
                        <h3>No tasks match your search</h3>
                        <p>Try a different keyword or clear the filters.</p>
                    @else
                        <h3>No tasks yet</h3>
                        <p>Click <b>New Task</b> to create your first one.</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection

@section('modals')
    @include('partials.task-modal')
@endsection
