<?php

namespace App\Models;

use App\Services\DashboardStats;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'color'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // The dashboard shows tasks per category, so clear the cached stats on any change.
        static::saved(fn () => DashboardStats::forget());
        static::deleted(fn () => DashboardStats::forget());
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Data the Edit modal needs (rendered into a data-attribute in the Blade views).
     */
    public function toModalData(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'update_url' => route('categories.update', $this),
        ];
    }
}
