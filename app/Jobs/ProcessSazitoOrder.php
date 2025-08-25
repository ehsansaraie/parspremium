<?php

namespace App\Jobs;

use App\Services\OrderProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessSazitoOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private array $orderData
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(OrderProcessingService $orderProcessingService): void
    {
        try {
            Log::info('Processing Sazito order job started', [
                'order_id' => $this->orderData['id'] ?? 'unknown',
                'job_id' => $this->job->getJobId()
            ]);

            $order = $orderProcessingService->processOrderWithInvoiceItems($this->orderData);

            Log::info('Sazito order processed successfully', [
                'order_id' => $order->id,
                'sazito_id' => $order->sazito_id,
                'invoice_items_count' => $order->invoiceItems->count(),
                'job_id' => $this->job->getJobId()
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process Sazito order job', [
                'order_data' => $this->orderData,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'job_id' => $this->job->getJobId()
            ]);

            // Re-throw the exception to trigger retry
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Sazito order processing job failed permanently', [
            'order_data' => $this->orderData,
            'error' => $exception->getMessage(),
            'job_id' => $this->job->getJobId()
        ]);
    }
}
