{{-- New / Edit task modal. Needs $categories. --}}
<div class="modal" id="task-modal" role="dialog" aria-modal="true" aria-labelledby="task-modal-title" aria-hidden="true"
     data-store-url="{{ route('tasks.store') }}"
     data-title-new="New Task" data-title-edit="Edit Task"
     data-label-new="Create task" data-label-edit="Save changes"
     data-defaults="{{ json_encode(['status' => 'pending', 'priority' => 'medium']) }}">
    <div class="modal-backdrop" data-close></div>
    <div class="modal-card">
        <div class="modal-head">
            <h3 id="task-modal-title" data-modal-title>New Task</h3>
            <button type="button" class="icon-btn" data-close aria-label="Close"><svg class="ic"><use href="#i-x"/></svg></button>
        </div>
        <form data-ajax novalidate autocomplete="off">
            <div class="modal-body">
                <div class="field">
                    <label for="tf-title">Title</label>
                    <input type="text" id="tf-title" name="title" maxlength="255" placeholder="e.g. Finish the Laravel validation chapter">
                    <p class="field-error" data-error-for="title"></p>
                </div>
                <div class="field">
                    <label for="tf-description">Description <span class="muted">(optional)</span></label>
                    <textarea id="tf-description" name="description" rows="3" maxlength="5000" placeholder="Add a few notes..."></textarea>
                    <p class="field-error" data-error-for="description"></p>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="tf-status">Status</label>
                        <select id="tf-status" name="status">
                            @foreach (\App\Models\Task::STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="field-error" data-error-for="status"></p>
                    </div>
                    <div class="field">
                        <label for="tf-priority">Priority</label>
                        <select id="tf-priority" name="priority">
                            @foreach (\App\Models\Task::PRIORITIES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="field-error" data-error-for="priority"></p>
                    </div>
                    <div class="field">
                        <label for="tf-category">Category</label>
                        <select id="tf-category" name="category_id">
                            <option value="">No category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <p class="field-error" data-error-for="category_id"></p>
                    </div>
                    <div class="field">
                        <label for="tf-due">Due date</label>
                        <input type="date" id="tf-due" name="due_date">
                        <p class="field-error" data-error-for="due_date"></p>
                    </div>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn ghost" data-close>Cancel</button>
                <button type="submit" class="btn"><span class="btn-label">Create task</span></button>
            </div>
        </form>
    </div>
</div>
