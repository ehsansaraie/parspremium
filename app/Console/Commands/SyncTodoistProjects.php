<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TodoistService;
use App\Repositories\TodoistProjectRepository;
use App\Models\TodoistProject;

class SyncTodoistProjects extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'todoist:sync-projects';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch job to sync projects from Todoist API';

    // Convert this command to dispatch a job instead of doing work inline

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Dispatching Todoist projects sync job...');
        try {
            \App\Jobs\SyncTodoistProjects::dispatch();
            $this->info('Todoist projects sync job dispatched successfully!');
            return 0;
        } catch (\Exception $e) {
            $this->error('Error dispatching projects sync job: ' . $e->getMessage());
            return 1;
        }
    }
}
