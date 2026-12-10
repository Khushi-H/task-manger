@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    @php
        $total = $stats['total'];
        $pct = $total > 0 ? (int) round($stats['done'] / $total * 100) : 0;
        $open = $stats['pending'] + $stats['in_progress'];
        $circ = 2 * pi() * 54;
        $seg = fn ($n) => $total > 0 ? round($n / $total * 100, 2) : 0;
        $maxCat = max(1, collect($stats['by_category'])->max('count') ?? 1);
    @endphp

    <div id="dash-content" data-refresh>
        {{-- Hero --}}
        <section class="hero">
            <div>
                <div class="date" data-today></div>
                <h1><span data-greeting>Welcome back</span>!</h1>
                <p>
                    @if ($total === 0)
                        You have no tasks yet. Create your first one to get started.
                    @else
                        You have <b>{{ $open }}</b> open {{ \Illuminate\Support\Str::plural('task', $open) }}
                        @if ($stats['overdue'] > 0)
                            and <b>{{ $stats['overdue'] }}</b> overdue.
                        @else
                            and nothing is overdue. Nice work!
                        @endif
                    @endif
                </p>
                <form class="hero-search" action="{{ route('tasks.index') }}" method="GET" role="search">
                    <input type="search" name="q" placeholder="Search your tasks..." aria-label="Search tasks">
                    <button type="submit" aria-label="Search"><svg class="ic"><use href="#i-search"/></svg></button>
                </form>
                <div class="hero-actions">
                    <button type="button" class="btn" data-action="new" data-target="task-modal"><svg class="ic"><use href="#i-plus"/></svg><span>New Task</span></button>
                    <a class="btn light" href="{{ route('tasks.index') }}"><svg class="ic"><use href="#i-list"/></svg><span>View all tasks</span></a>
                </div>
            </div>
            <div class="ring" role="img" aria-label="{{ $pct }} percent of tasks completed">
                <svg viewBox="0 0 120 120">
                    <circle class="track" cx="60" cy="60" r="54" fill="none" stroke-width="10"/>
                    <circle class="bar" cx="60" cy="60" r="54" fill="none" stroke-width="10"
                            stroke-dasharray="{{ round($circ * $pct / 100, 2) }} {{ round($circ, 2) }}"/>
                </svg>
                <div class="label"><b>{{ $pct }}%</b><span>completed</span></div>
            </div>
        </section>

        {{-- Stat cards --}}
        <section class="stats">
            <a class="card stat" href="{{ route('tasks.index') }}">
                <span class="stat-ic t-slate"><svg class="ic"><use href="#i-list"/></svg></span>
                <span><span class="num">{{ $stats['total'] }}</span><br><span class="lbl">Total tasks</span></span>
            </a>
            <a class="card stat" href="{{ route('tasks.index', ['status' => 'pending']) }}">
                <span class="stat-ic t-amber"><svg class="ic"><use href="#i-clock"/></svg></span>
                <span><span class="num">{{ $stats['pending'] }}</span><br><span class="lbl">Pending</span></span>
            </a>
            <a class="card stat" href="{{ route('tasks.index', ['status' => 'in_progress']) }}">
                <span class="stat-ic t-blue"><svg class="ic"><use href="#i-zap"/></svg></span>
                <span><span class="num">{{ $stats['in_progress'] }}</span><br><span class="lbl">In progress</span></span>
            </a>
            <a class="card stat" href="{{ route('tasks.index', ['status' => 'done']) }}">
                <span class="stat-ic t-green"><svg class="ic"><use href="#i-check-circle"/></svg></span>
                <span><span class="num">{{ $stats['done'] }}</span><br><span class="lbl">Completed</span></span>
            </a>
            <div class="card stat">
                <span class="stat-ic t-red"><svg class="ic"><use href="#i-alert"/></svg></span>
                <span><span class="num">{{ $stats['overdue'] }}</span><br><span class="lbl">Overdue</span></span>
            </div>
            <a class="card stat" href="{{ route('tasks.index', ['priority' => 'high']) }}">
                <span class="stat-ic t-violet"><svg class="ic"><use href="#i-flag"/></svg></span>
                <span><span class="num">{{ $stats['high_open'] }}</span><br><span class="lbl">High priority (open)</span></span>
            </a>
        </section>

        {{-- Progress overview --}}
        <section class="card">
            <div class="card-head"><h2>Progress overview</h2><span class="muted">{{ $stats['done'] }} of {{ $total }} done</span></div>
            <div class="segbar" role="img" aria-label="Task progress">
                <i style="width: {{ $seg($stats['done']) }}%; background: #22c55e"></i>
                <i style="width: {{ $seg($stats['in_progress']) }}%; background: #3b82f6"></i>
                <i style="width: {{ $seg($stats['pending']) }}%; background: #f59e0b"></i>
            </div>
            <div class="legend">
                <span><span class="dot" style="background:#22c55e"></span>Done ({{ $stats['done'] }})</span>
                <span><span class="dot" style="background:#3b82f6"></span>In progress ({{ $stats['in_progress'] }})</span>
                <span><span class="dot" style="background:#f59e0b"></span>Pending ({{ $stats['pending'] }})</span>
            </div>
        </section>

        <div class="dash-grid">
            <div>
                {{-- Recent tasks --}}
                <section class="card">
                    <div class="card-head"><h2>Recent tasks</h2><a href="{{ route('tasks.index') }}">View all</a></div>
                    <div class="list">
                        @forelse ($recent as $task)
                            <div class="list-item">
                                <div class="list-main">
                                    <button type="button" class="link-btn" data-action="edit" data-target="task-modal" data-item="{{ json_encode($task->toModalData()) }}" title="Edit task">{{ $task->title }}</button>
                                    <div class="list-meta">
                                        @if ($task->category)
                                            <span class="cat-chip"><span class="dot" style="background:{{ $task->category->color }}"></span>{{ $task->category->name }}</span>
                                        @endif
                                        <span class="badge {{ $task->priority }}">{{ \App\Models\Task::PRIORITIES[$task->priority] ?? $task->priority }}</span>
                                    </div>
                                </div>
                                <span class="badge {{ $task->status }}">{{ \App\Models\Task::STATUSES[$task->status] ?? $task->status }}</span>
                            </div>
                        @empty
                            <div class="empty">
                                <div class="big"><svg class="ic"><use href="#i-inbox"/></svg></div>
                                <h3>No tasks yet</h3>
                                <p>Create your first task to see it here.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div>
                {{-- Upcoming deadlines --}}
                <section class="card">
                    <div class="card-head"><h2>Due in the next 7 days</h2></div>
                    <div class="list">
                        @forelse ($upcoming as $task)
                            <div class="list-item">
                                <span class="stat-ic t-blue" style="width:38px;height:38px;font-size:17px"><svg class="ic"><use href="#i-calendar"/></svg></span>
                                <div class="list-main">
                                    <button type="button" class="link-btn" data-action="edit" data-target="task-modal" data-item="{{ json_encode($task->toModalData()) }}" title="Edit task">{{ $task->title }}</button>
                                    <div class="list-meta"><span>{{ $task->due_date->format('D, d M') }}</span></div>
                                </div>
                            </div>
                        @empty
                            <p class="muted">Nothing due this week. Enjoy the calm!</p>
                        @endforelse
                    </div>
                </section>

                {{-- Tasks by category --}}
                <section class="card">
                    <div class="card-head"><h2>Tasks by category</h2><a href="{{ route('categories.index') }}">Manage</a></div>
                    @forelse ($stats['by_category'] as $row)
                        <div class="cat-row">
                            <div class="top"><span><span class="dot" style="background:{{ $row['color'] }}"></span>{{ $row['name'] }}</span><b>{{ $row['count'] }}</b></div>
                            <div class="meter"><i style="width: {{ round($row['count'] / $maxCat * 100) }}%; background: {{ $row['color'] }}"></i></div>
                        </div>
                    @empty
                        <p class="muted">No categories yet.</p>
                    @endforelse
                </section>
            </div>
        </div>

        <p class="foot-note">
            <svg class="ic"><use href="#i-zap"/></svg>
            Stats are cached in {{ ucfirst(config('cache.default')) }} &middot; last updated at <span data-local-time="{{ $stats['generated_at'] }}"></span>.
            They refresh automatically when you add, edit or delete a task.
        </p>
    </div>
@endsection

@section('modals')
    @include('partials.task-modal')
@endsection
