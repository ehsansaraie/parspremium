<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SazitoSyncService;

class SyncSazitoProductsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sazito:sync-products {--force : Force sync even if products exist} {--info : Show pagination information only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch job to sync all products from Sazito API with pagination support';

    /**
     * Execute the console command.
     */
    public function handle(SazitoSyncService $syncService)
    {
        $this->info('🔄 Dispatching Sazito Products Synchronization job');
        $this->info('=====================================');

        if ($this->option('info')) {
            $this->showPaginationInfo($syncService);
            return;
        }

        $this->showPaginationInfo($syncService);

        try {
            \App\Jobs\SyncSazitoProducts::dispatch();
            $this->info('✅ Product sync job dispatched successfully!');
        } catch (\Exception $e) {
            $this->error('❌ Failed to dispatch product sync job: ' . $e->getMessage());
            return;
        }
    }

    private function showPaginationInfo(SazitoSyncService $syncService)
    {
        $this->info('📊 Getting pagination information...');

        $paginationInfo = $syncService->getProductsPaginationInfo();

        if ($paginationInfo['success']) {
            $this->info('📈 Pagination Information:');
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Total Products', number_format($paginationInfo['total_count'])],
                    ['Page Size', $paginationInfo['page_size']],
                    ['Total Pages', number_format($paginationInfo['total_pages'])],
                    ['Estimated Sync Time', $paginationInfo['estimated_sync_time_minutes'] . ' minutes']
                ]
            );
        } else {
            $this->error('❌ Failed to get pagination info: ' . $paginationInfo['message']);
        }
    }
}
