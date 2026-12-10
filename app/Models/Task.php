<?php

namespace App\Models;

use App\Services\DashboardStats;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_id', 'title', 'description', 'status', 'priority', 'due_date'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'done' => 'Done',
    ];

    public const PRIORITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
    ];

    protected static function booted(): void
    {
        // Whenever a task changes, clear the dashboard stats cached in Redis.
        static::saved(fn () => DashboardStats::forget());
        static::deleted(fn () => DashboardStats::forget());
    }

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->status !== 'done'
            && $this->due_date->isBefore(today());
    }

    /**
     * Data the Edit modal needs (rendered into a data-attribute in the Blade views).
     */
    public function toModalData(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'category_id' => $this->category_id,
            'due_date' => $this->due_date?->format('Y-m-d'),
            'update_url' => route('tasks.update', $this),
        ];
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $w) use ($like) {
            $w->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $like));
        });
    }

    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        return $query->when($status && isset(self::STATUSES[$status]), fn (Builder $q) => $q->where('status', $status));
    }

    public function scopeOfPriority(Builder $query, ?string $priority): Builder
    {
        return $query->when($priority && isset(self::PRIORITIES[$priority]), fn (Builder $q) => $q->where('priority', $priority));
    }

    public function scopeOfCategory(Builder $query, $categoryId): Builder
    {
        return $query->when($categoryId, fn (Builder $q) => $q->where('category_id', $categoryId));
    }
}
