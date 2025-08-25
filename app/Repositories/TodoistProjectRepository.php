<?php

namespace App\Repositories;

use App\Models\TodoistProject;

class TodoistProjectRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct(TodoistProject::class);
    }

    /**
     * Instantiate the repository statically.
     */
    protected static function instantiate(): static
    {
        return new static();
    }

    /**
     * Get next available project
     */
    public function getNextAvailableProject(): ?TodoistProject
    {
        return $this->query()
            ->where('is_active', true)
            ->where('current_task_count', '<', 300)
            ->orderBy('current_task_count', 'asc')
            ->orderBy('priority', 'asc')
            ->first();
    }

    /**
     * Increment task count for project
     */
    public function incrementTaskCount(TodoistProject $project): void
    {
        $project->increment('current_task_count');
        $project->update(['last_task_created_at' => now()]);
    }
}
