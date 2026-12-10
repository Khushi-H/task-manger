<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('categories.index', [
            'categories' => Category::withCount('tasks')->orderBy('name')->get(),
        ]);
    }

    public function store(CategoryRequest $request)
    {
        Category::create($request->validated());

        return $this->respond($request, 'Category created successfully.', route('categories.index'));
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return $this->respond($request, 'Category updated successfully.', route('categories.index'));
    }

    public function destroy(Request $request, Category $category)
    {
        // Tasks in this category are kept; their category_id simply becomes null.
        $category->delete();

        return $this->respond($request, 'Category deleted. Its tasks were kept.', route('categories.index'));
    }
}
