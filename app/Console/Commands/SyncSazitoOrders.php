<?php

namespace App\Console\Commands;

use App\Services\OrderProcessingService;
use App\Services\SazitoSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncSazitoOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sazito:sync-orders {--status=started : Sazito order status to fetch}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch job to sync orders from Sazito with invoice items';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Dispatching Sazito orders sync job...');

        try {
            $status = (string) $this->option('status');
            \App\Jobs\SyncSazitoOrders::dispatch($status);

            $this->info('Sazito orders sync job dispatched successfully!');
            return 0;

        } catch (\Exception $e) {
            $this->error("Failed to dispatch Sazito orders sync job: " . $e->getMessage());
            Log::error("Sazito orders sync dispatch failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }
}
