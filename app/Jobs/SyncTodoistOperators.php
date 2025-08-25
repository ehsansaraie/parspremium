<?php

namespace App\Jobs;

use App\Services\TodoistOperatorSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncTodoistOperators implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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
    public function handle(TodoistOperatorSyncService $syncService): void
    {
        try {
            Log::info('Starting Todoist operators sync job');

            $syncService->syncOperators();

            Log::info('Todoist operators sync job completed successfully');

        } catch (\Exception $e) {
            Log::error('Todoist operators sync job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }
}
