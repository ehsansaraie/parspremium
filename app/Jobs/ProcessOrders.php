<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OrderProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessOrders implements ShouldQueue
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
    public function handle(OrderProcessingService $processingService): void
    {
        try {
            Log::info('Starting orders processing job');

            $pendingOrders = Order::where('status', 'pending')->get();

            Log::info("Found {$pendingOrders->count()} pending orders to process");

            foreach ($pendingOrders as $order) {
                try {

                    $processingService->processOrder($order);

                    Log::info("Order {$order->id} processed successfully");

                } catch (\Exception $e) {
                    Log::error("Failed to process order {$order->id}", [
                        'error' => $e->getMessage()
                    ]);

                    continue;
                }
            }

            Log::info('Orders processing job completed');

        } catch (\Exception $e) {
            Log::error('Orders processing job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }
}
