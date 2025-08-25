<?php

namespace App\Services;

use App\Models\Product;
use App\Repositories\ProductRepository;
use App\Repositories\ProductVariantRepository;
use App\Repositories\OrderRepository;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SazitoSyncService
{
    public function __construct(
        private ParsPremiumService $sazitoService,
        private ProductRepository $productRepository,
        private ProductVariantRepository $variantRepository,
        private OrderRepository $orderRepository,
        private OrderProcessingService $orderProcessingService,
    ) {
    }

    /**
     * Proxy: Fetch orders by status with pagination from Sazito (ParsPremium) service
     */
    public function getOrdersByStatus(string $status, int $pageNumber = 1, int $pageSize = 20): array
    {
        return $this->sazitoService->getOrdersByStatus($status, $pageNumber, $pageSize);
    }

    /**
     * Sync all products from Sazito
     */
    public function syncProducts(): array
    {
        try {
            Log::info('Starting products sync...');

            $totalSynced = 0;
            $totalErrors = 0;
            $pageNumber = 1;
            $pageSize = 20; // API returns 20 products per page
            $hasMorePages = true;

            while ($hasMorePages) {
                Log::debug("Processing page {$pageNumber}...");

                $response = $this->sazitoService->getProducts($pageNumber, $pageSize);
                Log::debug('API Response received for page ' . $pageNumber, [
                    'response_keys' => array_keys($response),
                    'has_products' => isset($response['products']),
                    'products_count' => isset($response['products']) ? count($response['products']) : 0,
                    'page_number' => $pageNumber,
                    'total_count' => $response['total_count'] ?? 0
                ]);

                if (!isset($response['products']) || empty($response['products'])) {
                    Log::debug("No products found on page {$pageNumber}, stopping pagination");
                    break;
                }

                $pageSynced = 0;
                $pageErrors = 0;

                foreach ($response['products'] as $productData) {
                    try {
                        $result = $this->syncProduct($productData);
                        if ($result['success']) {
                            $pageSynced++;
                            $totalSynced++;
                        } else {
                            $pageErrors++;
                            $totalErrors++;
                        }
                    } catch (\Exception $e) {
                        Log::error('Error syncing product', [
                            'product_id' => $productData['id'] ?? 'unknown',
                            'page' => $pageNumber,
                            'error' => $e->getMessage()
                        ]);
                        $pageErrors++;
                        $totalErrors++;
                    }
                }

                Log::debug("Page {$pageNumber} completed", [
                    'page_synced' => $pageSynced,
                    'page_errors' => $pageErrors,
                    'total_synced_so_far' => $totalSynced,
                    'total_errors_so_far' => $totalErrors
                ]);

                // Check if there are more pages
                $totalCount = $response['total_count'] ?? 0;
                $currentPageTotal = $pageNumber * $pageSize;

                if ($currentPageTotal >= $totalCount || count($response['products']) < $pageSize) {
                    $hasMorePages = false;
                    Log::debug("Reached end of pagination", [
                        'total_count' => $totalCount,
                        'current_page_total' => $currentPageTotal,
                        'products_in_current_page' => count($response['products'])
                    ]);
                } else {
                    $pageNumber++;
                    // Add a small delay to avoid overwhelming the API
                    usleep(100000); // 0.1 second delay
                }
            }

            Log::info('All products sync completed', [
                'total_synced' => $totalSynced,
                'total_errors' => $totalErrors,
                'total_pages_processed' => $pageNumber
            ]);

            return [
                'success' => true,
                'synced' => $totalSynced,
                'errors' => $totalErrors,
                'pages_processed' => $pageNumber
            ];

        } catch (\Exception $e) {
            Log::error('Products sync failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Sync a single product and its variants
     */
    private function syncProduct(array $productData): array
    {
        try {
            Log::debug('Processing product', [
                'id' => $productData['id'],
                'name' => $productData['name'] ?? 'unknown'
            ]);

            // Create or update product
            $product = $this->productRepository->updateOrCreateFromSazito(
                $productData
            );

            Log::debug('Product saved', [
                'product_id' => $product->id,
                'sazito_id' => $product->sazito_id
            ]);

            // Handle product variants
            if (isset($productData['product_variants']) && is_array($productData['product_variants'])) {
                foreach ($productData['product_variants'] as $variantData) {
                    try {
                        ProductVariant::updateOrCreate(
                            ['sazito_variant_id' => $variantData['id']],
                            [
                                'product_id' => $product->id,
                                'sku' => $variantData['sku'],
                                'price' => $variantData['price'] ?? 0,
                                'stock_number' => $variantData['stock_number'] ?? 0,
                                'enabled' => $variantData['enabled'] ?? true,
                                'attributes' => $variantData['product_attributes'] ?? [],
                                'last_synced_at' => now(),
                            ]
                        );

                        Log::debug('Variant saved', [
                            'sku' => $variantData['sku'],
                            'product_id' => $product->id
                        ]);

                    } catch (\Exception $e) {
                        Log::error('Error saving variant', [
                            'sku' => $variantData['sku'] ?? 'unknown',
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }

            return ['success' => true, 'product_id' => $product->id];

        } catch (\Exception $e) {
            Log::error('Error processing product', [
                'product_id' => $productData['id'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Sync orders from Sazito
     */
    public function syncOrders(string $status = 'started'): array
    {
        try {
            Log::info('Starting orders sync...');

            $totalSynced = 0;
            $totalErrors = 0;
            $pageNumber = 1;
            $pageSize = 20;
            $hasMorePages = true;

            while ($hasMorePages) {
                Log::debug("Processing orders page {$pageNumber}...", [
                    'status' => $status,
                ]);

                $response = $this->sazitoService->getOrdersByStatus($status, $pageNumber, $pageSize);
                Log::debug('Orders API Response received for page ' . $pageNumber, [
                    'response_keys' => array_keys($response),
                    'has_orders' => isset($response['orders']),
                    'orders_count' => $response['page_size'],
                    'page_number' => $pageNumber,
                    'total_count' => $response['total_count'] ?? 0
                ]);

                $pageSynced = 0;
                $pageErrors = 0;

                foreach ($response['orders'] as $orderData) {
                    try {
                        $result = $this->syncOrder($orderData);
                        if ($result['success']) {
                            $pageSynced++;
                            $totalSynced++;
                        } else {
                            $pageErrors++;
                            $totalErrors++;
                        }
                    } catch (\Exception $e) {
                        Log::error('Error syncing order', [
                            'order_id' => $orderData['id'] ?? 'unknown',
                            'page' => $pageNumber,
                            'error' => $e->getMessage()
                        ]);
                        $pageErrors++;
                        $totalErrors++;
                    }
                }

                Log::debug("Orders page {$pageNumber} completed", [
                    'page_synced' => $pageSynced,
                    'page_errors' => $pageErrors,
                    'total_synced_so_far' => $totalSynced,
                    'total_errors_so_far' => $totalErrors
                ]);

                $totalCount = $response['total_count'] ?? 0;
                $currentPageTotal = $pageNumber * $pageSize;

                if ($currentPageTotal >= $totalCount || count($response['orders']) < $pageSize) {
                    $hasMorePages = false;
                    Log::debug("Reached end of orders pagination", [
                        'total_count' => $totalCount,
                        'current_page_total' => $currentPageTotal,
                        'orders_in_current_page' => count($response['orders'])
                    ]);
                } else {
                    $pageNumber++;
                    usleep(100000);
                }
            }

            Log::info('All orders sync completed', [
                'total_synced' => $totalSynced,
                'total_errors' => $totalErrors,
                'total_pages_processed' => $pageNumber
            ]);

            return [
                'success' => true,
                'synced' => $totalSynced,
                'errors' => $totalErrors,
                'pages_processed' => $pageNumber
            ];

        } catch (\Exception $e) {
            Log::error('Orders sync failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Sync a single order
     */
    private function syncOrder(array $orderData): array
    {
        try {
            Log::debug('Processing order', [
                'id' => $orderData['id'],
                'status' => $orderData['status'] ?? 'unknown'
            ]);
            $order = $this->orderProcessingService->processOrderWithInvoiceItems($orderData);
            Log::info('Order upserted with invoice items', [
                'order_id' => $order->id,
                'sazito_id' => $order->sazito_id,
                'invoice_items_count' => $order->invoiceItems()->count(),
            ]);

            return ['success' => true, 'action' => 'upserted', 'order_id' => $order->id];

        } catch (\Exception $e) {
            Log::error('Error processing order', [
                'order_id' => $orderData['id'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Try to extract SKU from a Sazito invoice item payload
     */
    private function extractSkuFromItem(array $item): ?string
    {
        if (!empty($item['product_variant']['sku'])) {
            return (string) $item['product_variant']['sku'];
        }
        if (!empty($item['sku'])) {
            return (string) $item['sku'];
        }
        if (!empty($item['variant_attributes']) && is_array($item['variant_attributes'])) {
            foreach ($item['variant_attributes'] as $attr) {
                if (!empty($attr['name']) && strtolower($attr['name']) === 'sku' && !empty($attr['value'])) {
                    return (string) $attr['value'];
                }
            }
        }
        return null;
    }

    /**
     * Process a new order (create task or send pre-made account)
     */
    private function processNewOrder(int $orderId): void
    {
        try {
            $order = Order::with(['productVariant.product'])->find($orderId);
            if (!$order) {
                Log::warning("Order not found for processing: {$orderId}");
                return;
            }

            $variant = $order->productVariant;
            if (!$variant) {
                Log::warning("Product variant not found for order: {$orderId}");
                return;
            }

            if ($variant->has_pre_made_accounts) {
                $this->assignPreMadeAccount($order);
            } else {
                $this->createTodoistTask($order);
            }

        } catch (\Exception $e) {
            Log::error('Error processing new order', [
                'order_id' => $orderId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Assign a pre-made account to the order
     */
    private function assignPreMadeAccount(Order $order): void
    {
        try {
            $account = $order->productVariant->preMadeAccounts()
                ->where('is_active', true)
                ->where('current_usage_count', '<', 'max_usage_count')
                ->where(function ($query) {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->first();

            if ($account) {
                $account->update([
                    'current_usage_count' => $account->current_usage_count + 1,
                    'last_used_at' => now()
                ]);

                $order->update([
                    'status' => 'ready',
                    'processed_at' => now(),
                    'notes' => "Pre-made account assigned: {$account->username}"
                ]);

                Log::info("Pre-made account assigned to order", [
                    'order_id' => $order->id,
                    'account_id' => $account->id
                ]);
            } else {
                $this->createTodoistTask($order);
            }

        } catch (\Exception $e) {
            Log::error('Error assigning pre-made account', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Create a Todoist task for the order
     */
    private function createTodoistTask(Order $order): void
    {
        try {
            Log::info("Todoist task should be created for order", [
                'order_id' => $order->id,
                'product_name' => $order->productVariant->product->name ?? 'Unknown',
                'customer_email' => $order->customer_email
            ]);


        } catch (\Exception $e) {
            Log::error('Error creating Todoist task', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get pagination information for products
     */
    public function getProductsPaginationInfo(): array
    {
        try {
            $response = $this->sazitoService->getProducts(1, 1); // Get first page with size 1 to get total count

            $totalCount = $response['total_count'] ?? 0;
            $pageSize = 20; // API default page size
            $totalPages = ceil($totalCount / $pageSize);

            return [
                'success' => true,
                'total_count' => $totalCount,
                'page_size' => $pageSize,
                'total_pages' => $totalPages,
                'estimated_sync_time_minutes' => ceil($totalPages * 0.5) // Rough estimate: 0.5 min per page
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get products pagination info', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get pagination information for orders
     */
    public function getOrdersPaginationInfo(): array
    {
        try {
            $response = $this->sazitoService->getOrders(1, 1); // Get first page with size 1 to get total count

            $totalCount = $response['total_count'] ?? 0;
            $pageSize = 20; // API default page size
            $totalPages = ceil($totalCount / $pageSize);

            return [
                'success' => true,
                'total_count' => $totalCount,
                'page_size' => $pageSize,
                'total_pages' => $totalPages,
                'estimated_sync_time_minutes' => ceil($totalPages * 0.3) // Rough estimate: 0.3 min per page
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get orders pagination info', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
