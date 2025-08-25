<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TodoistProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'todoist_id',
        'name',
        'current_task_count',
        'is_active',
        'priority',
        'last_task_created_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_task_created_at' => 'datetime',
    ];

    /**
     * Scope a query to only include active projects.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the project with the least number of tasks.
     */
    public static function getNextAvailableProject()
    {
        return self::active()
            ->where('current_task_count', '<', 300) // حداکثر 300 تسک
            ->orderBy('current_task_count', 'asc')
            ->orderBy('priority', 'asc')
            ->first();
    }

    /**
     * Increment the task count for this project.
     */
    public function incrementTaskCount()
    {
        $this->increment('current_task_count');
        $this->update(['last_task_created_at' => now()]);
    }
}
