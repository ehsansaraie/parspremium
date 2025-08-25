<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class InitialSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:initial-sync
                            {--orders-status=started : Sazito order status to fetch}
                            {--force : Run non-interactively where applicable}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run initial bootstrap: sync Todoist projects, operators, Sazito products, then Sazito orders';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🚀 Starting initial synchronization...');

        $this->line('1/4 ▶️  Syncing Todoist projects');
        $code = $this->call('todoist:sync-projects');
        if ($code !== 0) {
            $this->error('Failed to sync Todoist projects. Aborting.');
            return $code;
        }

        $this->line('2/4 ▶️  Syncing Todoist operators');
        $code = $this->call('todoist:sync-operators');
        if ($code !== 0) {
            $this->error('Failed to sync Todoist operators. Aborting.');
            return $code;
        }

        $this->line('3/4 ▶️  Syncing Sazito products');
        $productsArgs = [];
        if ($this->option('force')) {
            $productsArgs['--force'] = true;
        } else {
            $productsArgs['--force'] = true;
        }
        $code = $this->call('sazito:sync-products', $productsArgs);
        if ($code !== 0) {
            $this->error('Failed to sync Sazito products. Aborting.');
            return $code;
        }

        $this->line('4/4 ▶️  Syncing Sazito orders');
        $ordersArgs = [
            '--status' => (string) $this->option('orders-status'),
        ];
        $code = $this->call('sazito:sync-orders', $ordersArgs);
        if ($code !== 0) {
            $this->error('Failed to sync Sazito orders.');
            return $code;
        }

        $this->info('✅ Initial synchronization completed successfully.');
        return 0;
    }
}


