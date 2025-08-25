<?php

namespace App\Console\Commands;

use App\Jobs\ProcessOrders;
use Illuminate\Console\Command;

class ProcessOrdersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:process';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process pending orders';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting orders processing...');

        try {
            ProcessOrders::dispatch();

            $this->info('Orders processing job dispatched successfully!');

        } catch (\Exception $e) {
            $this->error('Error dispatching processing job: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
