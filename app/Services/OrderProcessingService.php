<?php
namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\PreMadeAccount;
use App\Models\ProductVariant;
use App\Repositories\InvoiceItemRepository;
use App\Repositories\OrderRepository;
use App\Repositories\TodoistOperatorRepository;
use App\Repositories\TodoistProjectRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderProcessingService
{
    public function __construct(
        private OrderRepository $orderRepository,
        private InvoiceItemRepository $invoiceItemRepository,
        private ParsPremiumService $parsPremiumService,

        private TodoistTaskService $todoistTaskService,
        private TodoistOperatorRepository $operatorRepository,
        private TodoistProjectRepository $projectRepository,
    ) {
    }

    /**
     * Process order data from Sazito and create invoice items
     */
    public function processOrderWithInvoiceItems(array $orderData): Order
    {
        try {
            DB::beginTransaction();
            $order = $this->createOrUpdateOrder($orderData);
            if (isset($orderData['invoice']['invoice_items']) && is_array($orderData['invoice']['invoice_items'])) {
                $this->processInvoiceItems($order->id, $orderData['invoice']['invoice_items']);
            }
            DB::commit();
            Log::info("Order processed successfully with invoice items", ['order_id' => $order->id]);
            return $order;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to process order with invoice items", [
                'order_data' => $orderData,
                'error'      => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Process a persisted order: iterate invoice items and fulfill each item
     * - If variant has pre-made accounts and available → reserve and send
     * - Otherwise → create Todoist task (respecting operator/project selection)
     */
    public function processOrder(Order $order): void
    {
        DB::beginTransaction();
        try {
            $order->refresh();
            $invoiceItems = InvoiceItem::where('order_id', $order->id)->get();

            // تغییر: check_status رو اینجا قبل از لوپ فراخوانی کن (برای گرفتن وضعیت اولیه)
            $bodyStatus = $this->check_status($invoiceItems);

            // فلگ اضافی برای force complete اگر fulfill موفق بود (برای جلوگیری از مشکل recalculate)
            $hasFulfilledPreMade = false;
            $result              = '';
            foreach ($invoiceItems as $item) {
                if ($item->status === 'invalid_sku') {
                    Log::warning('Skipping invoice item with invalid SKU mapping', [
                        'order_id'        => $order->id,
                        'invoice_item_id' => $item->id,
                        'sku'             => $item->sku,
                    ]);
                    continue;
                }
                // اگر fulfill فراخوانی شد, فلگ رو true کن
                $variant = ProductVariant::find($item->product_variant_id);
                if ($variant && $variant->has_pre_made_accounts) {
                    $hasFulfilledPreMade = true;
                }
                $result .= $this->processInvoiceItem($order, $item);
            }

            // اگر fulfill موفق بود, bodyStatus رو force به 'complete' کن
            if ($hasFulfilledPreMade) {
                $bodyStatus = 'complete';
            }

            $body = [
                'add_note_to_pdf'  => false,
                'order_identifier' => $order->metadata['order_identifier'],
                'status'           => $bodyStatus,
            ];
            if ($bodyStatus == 'complete') {
                $body['complete_status_custom_message'] = $result;
                $body['should_send_complete_sms']       = true;
            }
            $this->parsPremiumService->updateOrder($order->sazito_id, $body);
            $order->update(['status' => 'ready', 'processed_at' => now()]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed processing order', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function check_status($invoiceItems)
    {
        if (count($invoiceItems) > 1) {
            $preaccount = 0;
            foreach ($invoiceItems as $key => $value) {
                $variant = ProductVariant::find($value['product_variant_id']);
                // بهبود: چک کن variant وجود داره و از property استفاده کن
                if ($variant && $variant->has_pre_made_accounts) {
                    $preaccount++;
                }
            }
            if ($preaccount > 0) { // بهبود: >0 برای وضوح بیشتر
                return 'complete';
            } else {
                return 'shipping';
            }
        }
        foreach ($invoiceItems as $key => $value) {
            $variant = ProductVariant::find($value['product_variant_id']);
            // بهبود: چک کن variant وجود داره و از property استفاده کن
            if ($variant && $variant->has_pre_made_accounts) {
                return 'complete';
            }
        }
        return 'shipping';
    }

    private function processInvoiceItem(Order $order, InvoiceItem $item): string
    {
        $variant = ProductVariant::find($item->product_variant_id);
        if (! $variant) {
            throw new \RuntimeException('Product variant not found for invoice item.');
        }
        if ($variant->has_pre_made_accounts) {
            return $this->fulfillWithPreMadeAccounts($order, $variant, $item);
        }

        $this->createTodoistTaskForItem($order, $variant, $item);

        $email = EmailTemplate::first();
        if ($email) {
            return $email->content;
        }
        return 'کاربر گرامی برای محصولات اختصاصی شما به زودی کارشناسان ما با شما تماس خواهند گرفت ';
    }

    private function fulfillWithPreMadeAccounts(Order $order, ProductVariant $variant, InvoiceItem $item): string
    {
        $quantity = max(1, (int) $item->quantity);
        $result   = '';
        for ($i = 0; $i < $quantity; $i++) {
            DB::transaction(function () use ($order, $variant, &$result) {
                $account = PreMadeAccount::where('product_variant_id', $variant->id)
                    ->available()
                    ->lockForUpdate()
                    ->first();

                if (! $account) {
                    throw new \RuntimeException('No available pre-made account.');
                }

                $account->update([
                    'current_usage_count' => $account->current_usage_count + 1,
                    'last_used_at'        => now(),
                ]);
                $result .= $account->description . '\t';
                Log::error('$account->description', [
                    $account->description,
                ]);
            }, 3);
        }
        Log::error('$result->result', [
            $result,
        ]);
        return $result;
    }

    private function createTodoistTaskForItem(Order $order, ProductVariant $variant, InvoiceItem $item): void
    {
        Log::debug('$variant->variant', [
            $variant,
        ]);
        $taskData = [
            'content'            => $order->order_number,
            'description'        => sprintf(
                "Customer: %s (%s %s)\nVariant: %s\nOrder ID: %s",
                $order->customer_name,
                $order->customer_email,
                $order->customer_phone,
                (string) ($item->variant_name ?? ''),
                (string) $order->sazito_id
            ),
            'labels'             => [
                $item->product_name,
            ],
            'product_variant_id' => $variant->id,
            'due_date'           => Carbon::now()->toDateString(),
        ];
        Log::error('create task', $taskData);
        $this->todoistTaskService->createTask($taskData);
    }

    /**
     * Create or update order from Sazito data
     */
    private function createOrUpdateOrder(array $orderData): Order
    {
        $orderData = [
            'sazito_id'      => $orderData['id'],
            'order_number'   => $orderData['order_number'] ?? 'OR' . str_pad($orderData['id'], 7, '0', STR_PAD_LEFT),
            'customer_name'  => $orderData['user']['first_name'] . ' ' . $orderData['user']['last_name'],
            'customer_email' => $orderData['user']['email'],
            'customer_phone' => $orderData['user']['mobile_phone'],
            'total_amount'   => $orderData['invoice']['final_total'] ?? 0,
            'status'         => $this->mapSazitoStatus($orderData['status'] ?? 'started'),
            'notes'          => $orderData['note'] ?? '',
            'metadata'       => $orderData,
        ];

        return $this->orderRepository->createOrUpdateBySazitoId($orderData['sazito_id'], $orderData);
    }

    /**
     * Process invoice items from order data
     */
    private function processInvoiceItems(int $orderId, array $invoiceItemsData): void
    {
        InvoiceItem::where('order_id', $orderId)->delete();
        $this->invoiceItemRepository->createFromOrderData($orderId, $invoiceItemsData);
    }

    /**
     * Map Sazito status to internal status
     */
    private function mapSazitoStatus(string $sazitoStatus): string
    {
        $s = strtolower($sazitoStatus);
        return match ($s) {
            'started' => 'pending',
            'processing' => 'processing',
            'shipping' => 'processing',
            'shipped' => 'delivered',
            'complete', 'completed' => 'delivered',
            'cancelled', 'canceled' => 'cancelled',
            default                 => 'pending'
        };
    }

    /**
     * Get order with invoice items
     */
    public function getOrderWithInvoiceItems(int $orderId): Order
    {
        return Order::with('invoiceItems')->findOrFail($orderId);
    }

    /**
     * Get invoice items summary for an order
     */
    public function getInvoiceItemsSummary(int $orderId): array
    {
        $order = $this->getOrderWithInvoiceItems($orderId);

        $summary = [
            'total_items'    => $order->invoiceItems->count(),
            'total_quantity' => $order->invoiceItems->sum('quantity'),
            'total_amount'   => $order->invoiceItems->sum('total_price'),
            'total_discount' => $order->invoiceItems->sum('discount_amount'),
            'items'          => $order->invoiceItems->map(function ($item) {
                return [
                    'id'                  => $item->id,
                    'product_name'        => $item->product_name,
                    'variant_name'        => $item->variant_name,
                    'sku'                 => $item->sku,
                    'quantity'            => $item->quantity,
                    'unit_price'          => $item->unit_price,
                    'total_price'         => $item->total_price,
                    'discount_amount'     => $item->discount_amount,
                    'discount_percentage' => $item->discount_percentage,
                ];
            }),
        ];

        return $summary;
    }
}
