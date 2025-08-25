<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\SazitoSyncService;
use Illuminate\Support\Facades\Log;

class SyncSazitoOrders implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(private string $status = 'started')
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(SazitoSyncService $syncService): void
    {
        Log::info('Starting Sazito orders sync job...');

        try {
            $result = $syncService->syncOrders($this->status);

            if ($result['success']) {
                Log::info('Sazito orders sync completed successfully', [
                    'synced' => $result['synced'],
                    'errors' => $result['errors'],
                    'pages_processed' => $result['pages_processed']
                ]);
            } else {
                Log::error('Sazito orders sync failed', [
                    'message' => $result['message']
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Sazito orders sync job failed with exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Sazito orders sync job failed permanently', [
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
    }
}
