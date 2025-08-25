<?php

namespace App\Console\Commands;

use App\Jobs\SyncTodoistOperators;
use Illuminate\Console\Command;

class SyncTodoistOperatorsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'todoist:sync-operators';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync operators from Todoist API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Dispatching Todoist operators sync job...');

        try {
            SyncTodoistOperators::dispatch();

            $this->info('Todoist operators sync job dispatched successfully!');

        } catch (\Exception $e) {
            $this->error('Error dispatching sync job: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
