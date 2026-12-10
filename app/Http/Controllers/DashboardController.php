<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Task;
use App\Services\DashboardStats;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('dashboard', [
            'stats' => DashboardStats::get(),
            'recent' => Task::with('category')->latest()->latest('id')->limit(6)->get(),
            'upcoming' => Task::with('category')
                ->where('status', '!=', 'done')
                ->whereNotNull('due_date')
                ->whereBetween('due_date', [today()->toDateString(), today()->addDays(7)->toDateString()])
                ->orderBy('due_date')
                ->limit(5)
                ->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }
}
