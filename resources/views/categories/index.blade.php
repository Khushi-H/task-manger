@extends('layouts.app')
@section('title', 'Categories')

@section('content')
    <div class="page-head">
        <div>
            <h1>Categories</h1>
            <p class="sub">Group your tasks with colored categories.</p>
        </div>
        <button type="button" class="btn" data-action="new" data-target="category-modal"><svg class="ic"><use href="#i-plus"/></svg><span>New Category</span></button>
    </div>

    <div id="categories-results" data-refresh>
        @if ($categories->isEmpty())
            <div class="card empty">
                <div class="big"><svg class="ic"><use href="#i-folder"/></svg></div>
                <h3>No categories yet</h3>
                <p>Click <b>New Category</b> to create your first one.</p>
            </div>
        @else
            <div class="cat-grid">
                @foreach ($categories as $category)
                    <div class="card cat-card">
                        <span class="swatch" style="background: {{ $category->color }}"></span>
                        <div class="info">
                            <b title="{{ $category->name }}">{{ $category->name }}</b>
                            <span><a href="{{ route('tasks.index', ['category_id' => $category->id]) }}">{{ $category->tasks_count }} {{ \Illuminate\Support\Str::plural('task', $category->tasks_count) }}</a></span>
                        </div>
                        <button type="button" class="icon-btn info" title="Edit" aria-label="Edit category"
                                data-action="edit" data-target="category-modal" data-item="{{ json_encode($category->toModalData()) }}"><svg class="ic"><use href="#i-edit"/></svg></button>
                        <button type="button" class="icon-btn bad" title="Delete" aria-label="Delete category"
                                data-action="confirm" data-method="DELETE" data-url="{{ route('categories.destroy', $category) }}"
                                data-variant="danger" data-confirm="Yes, delete"
                                data-title="Delete this category?"
                                data-message="“{{ $category->name }}” will be deleted. Its tasks will be kept and become uncategorized."><svg class="ic"><use href="#i-trash"/></svg></button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection

@section('modals')
    <div class="modal" id="category-modal" role="dialog" aria-modal="true" aria-labelledby="category-modal-title" aria-hidden="true"
         data-store-url="{{ route('categories.store') }}"
         data-title-new="New Category" data-title-edit="Edit Category"
         data-label-new="Create category" data-label-edit="Save changes"
         data-defaults="{{ json_encode(['color' => '#6366f1']) }}">
        <div class="modal-backdrop" data-close></div>
        <div class="modal-card">
            <div class="modal-head">
                <h3 id="category-modal-title" data-modal-title>New Category</h3>
                <button type="button" class="icon-btn" data-close aria-label="Close"><svg class="ic"><use href="#i-x"/></svg></button>
            </div>
            <form data-ajax novalidate autocomplete="off">
                <div class="modal-body">
                    <div class="field">
                        <label for="cf-name">Name</label>
                        <input type="text" id="cf-name" name="name" maxlength="100" placeholder="e.g. Office Work">
                        <p class="field-error" data-error-for="name"></p>
                    </div>
                    <div class="field">
                        <label for="cf-color">Color</label>
                        <input type="color" id="cf-color" name="color" value="#6366f1">
                        <p class="field-error" data-error-for="color"></p>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn ghost" data-close>Cancel</button>
                    <button type="submit" class="btn"><span class="btn-label">Create category</span></button>
                </div>
            </form>
        </div>
    </div>
@endsection
