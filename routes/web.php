<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/status', StatusController::class)->name('status');

// Create / edit happen inside modals, so there are no separate create/edit pages.
Route::resource('tasks', TaskController::class)->only(['index', 'store', 'update', 'destroy']);
Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');

Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
