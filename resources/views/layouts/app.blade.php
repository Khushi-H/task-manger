<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body>
@include('partials.icons')
<div id="progress" class="progress"></div>

<header class="topbar" id="topbar">
    <div class="inner">
        {{-- The brand is only a logo (not a link), so it never duplicates the "Dashboard" menu item. --}}
        <div class="brand">
            <span class="brand-mark"><svg class="ic"><use href="#i-check"/></svg></span>
            <span>{{ config('app.name') }}</span>
        </div>
        <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Toggle menu"><svg class="ic"><use href="#i-menu"/></svg></button>
        <nav class="nav">
            <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])><svg class="ic"><use href="#i-grid"/></svg>Dashboard</a>
            <a href="{{ route('tasks.index') }}" @class(['active' => request()->routeIs('tasks.*')])><svg class="ic"><use href="#i-list"/></svg>Tasks</a>
            <a href="{{ route('categories.index') }}" @class(['active' => request()->routeIs('categories.*')])><svg class="ic"><use href="#i-folder"/></svg>Categories</a>
            <a href="{{ route('status') }}" @class(['active' => request()->routeIs('status')])><svg class="ic"><use href="#i-activity"/></svg>System Status</a>
        </nav>
    </div>
</header>

<main class="container">
    @yield('content')
</main>

{{-- Confirmation modal (used for delete / mark done / reopen) --}}
<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title" aria-hidden="true">
    <div class="modal-backdrop" data-close></div>
    <div class="modal-card modal-sm">
        <div class="confirm-icon danger" id="confirm-icon"><svg class="ic"><use href="#i-alert"/></svg></div>
        <h3 id="confirm-title">Are you sure?</h3>
        <p class="muted" id="confirm-message"></p>
        <div class="modal-foot">
            <button type="button" class="btn ghost" data-close>Cancel</button>
            <button type="button" class="btn" id="confirm-ok"><span class="btn-label">Confirm</span></button>
        </div>
    </div>
</div>

<div class="toasts" id="toasts" aria-live="polite"></div>

@yield('modals')

@php
    $flash = array_filter([
        'success' => session('success'),
        'error' => session('error') ?? ($errors->any() ? 'Please fix the highlighted errors and try again.' : null),
        'info' => session('info'),
    ]);
@endphp
<div id="flash" data-flash="{{ json_encode($flash) }}" hidden></div>
</body>
</html>
