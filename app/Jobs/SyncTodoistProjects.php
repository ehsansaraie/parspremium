<?php

namespace App\Jobs;

use App\Models\TodoistProject;
use App\Services\TodoistService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncTodoistProjects implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(TodoistService $todoistService): void
    {
        Log::info('Starting Todoist projects sync job...');

        try {
            $projects = $todoistService->getProjects();

            $synced = 0;
            $errors = 0;

            foreach ($projects as $project) {
                try {
                    $existingProject = TodoistProject::where('todoist_id', $project->id)->first();

                    if ($existingProject) {
                        $existingProject->update([
                            'name' => $project->name,
                            'is_active' => true,
                        ]);
                    } else {
                        if($project->name!='Inbox'){
                            TodoistProject::create([
                            'todoist_id' => $project->id,
                            'name' => $project->name,
                            'is_active' => true,
                            'priority' => 1,
                            'current_task_count' => 0,
                        ]); 
                        }
                       
                    }

                    $synced++;
                } catch (\Exception $e) {
                    $errors++;
                    Log::error('Error syncing project', [
                        'project_id' => $project->id ?? null,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            Log::info('Todoist projects sync job finished', [
                'synced' => $synced,
                'errors' => $errors,
            ]);

            \Cache::put('last_project_sync', now()->toDateTimeString(), 86400);

        } catch (\Exception $e) {
            Log::error('Todoist projects sync job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}


