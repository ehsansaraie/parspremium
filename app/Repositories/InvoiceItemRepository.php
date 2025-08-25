<?php

namespace App\Repositories;

use App\Models\InvoiceItem;
use App\Repositories\BaseRepository;

class InvoiceItemRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct(InvoiceItem::class);
    }

    /**
     * Instantiate the repository statically.
     */
    protected static function instantiate(): static
    {
        return new static();
    }

    /**
     * Create invoice items from order data
     */
    public function createFromOrderData(int $orderId, array $invoiceItemsData): array
    {
        $createdItems = [];

        foreach ($invoiceItemsData as $itemData) {
            // Map external product/variant identifiers to internal IDs
            $internalProductId = null;
            $internalVariantId = null;

            $sazitoProductId = $itemData['product']['id']
                ?? ($itemData['product_variant']['product']['id'] ?? null)
                ?? $itemData['product_id']
                ?? null;
            $sazitoVariantId = $itemData['product_variant']['id']
                ?? $itemData['product_variant_id']
                ?? null;
            $skuFromItem = $itemData['product_variant']['sku']
                ?? $itemData['variant_sku']
                ?? $itemData['product_variant_sku']
                ?? $itemData['sku']
                ?? null;

            // Resolve Product by Sazito ID
            if ($sazitoProductId) {
                $product = (new \App\Repositories\ProductRepository())->findBySazitoId((string) $sazitoProductId);
                if ($product) {
                    $internalProductId = $product->id;
                }
            }

            // Resolve Variant: prefer Sazito Variant ID, fallback to SKU
            if ($sazitoVariantId) {
                $variant = (new \App\Repositories\ProductVariantRepository())->findBySazitoVariantId((string) $sazitoVariantId);
                if ($variant) {
                    $internalVariantId = $variant->id;
                    // If product not resolved, derive from variant
                    $internalProductId = $internalProductId ?: $variant->product_id;
                }
            }

            if (!$internalVariantId && $skuFromItem) {
                $variant = (new \App\Repositories\ProductVariantRepository())->findBySku((string) $skuFromItem);
                if ($variant) {
                    $internalVariantId = $variant->id;
                    // Ensure product derived if not resolved already
                    $internalProductId = $internalProductId ?: $variant->product_id;
                }
            }

            if (!$internalProductId) {
                \Log::error('Invoice item mapping failed: product not found', [
                    'sazito_product_id' => $sazitoProductId,
                    'sazito_variant_id' => $sazitoVariantId,
                    'sku' => $skuFromItem,
                ]);
                throw new \RuntimeException('Unable to map invoice item: internal product not found.');
            }

            $invoiceItem = $this->create([
                'order_id' => $orderId,
                'product_id' => $internalProductId,
                'product_variant_id' => $internalVariantId,
                'product_name' => $itemData['product']['name'] ?? $itemData['name'] ?? ($itemData['product_name'] ?? ''),
                'variant_name' => $this->extractVariantName($itemData['variant_attributes'] ?? ($itemData['attributes'] ?? [])),
                'sku' => $skuFromItem ?? '',
                'quantity' => $itemData['no_of_items'] ?? ($itemData['quantity'] ?? 1),
                'unit_price' => $itemData['single_item_price'] ?? ($itemData['unit_price'] ?? 0),
                'total_price' => $itemData['total_items_price'] ?? ($itemData['total_price'] ?? 0),
                'raw_price' => $itemData['single_item_raw_price'] ?? ($itemData['raw_price'] ?? 0),
                'total_raw_price' => $itemData['total_items_raw_price'] ?? ($itemData['total_raw_price'] ?? 0),
                'discount_amount' => $this->calculateDiscountAmount($itemData),
                'discount_percentage' => $this->calculateDiscountPercentage($itemData),
                'variant_attributes' => $itemData['variant_attributes'] ?? ($itemData['attributes'] ?? []),
                'form_attributes' => $itemData['form_attributes'] ?? [],
                'image_url' => $itemData['image']['url'] ?? ($itemData['image_url'] ?? null),
                'status' => $internalVariantId ? 'active' : 'invalid_sku',
                'notes' => $itemData['notes'] ?? null,
            ]);

            $createdItems[] = $invoiceItem;
        }

        return $createdItems;
    }

    /**
     * Get invoice items by order ID
     */
    public function getByOrderId(int $orderId): \Illuminate\Database\Eloquent\Collection
    {
        return \App\Models\InvoiceItem::query()->where('order_id', $orderId)->get();
    }

    /**
     * Update invoice item status
     */
    public function updateStatus(int $id, string $status): bool
    {
        return $this->update($id, ['status' => $status]);
    }

    /**
     * Extract variant name from variant attributes
     */
    private function extractVariantName(array $variantAttributes): ?string
    {
        if (empty($variantAttributes)) {
            return null;
        }

        $names = [];
        foreach ($variantAttributes as $attr) {
            if (isset($attr['name']) && isset($attr['value']) && is_string($attr['value'])) {
                $names[] = $attr['value'];
            }
        }

        return !empty($names) ? implode(' - ', $names) : null;
    }

    /**
     * Calculate discount amount
     */
    private function calculateDiscountAmount(array $itemData): int
    {
        $rawPrice = $itemData['total_items_raw_price'] ?? 0;
        $finalPrice = $itemData['total_items_price'] ?? 0;

        return max(0, $rawPrice - $finalPrice);
    }

    /**
     * Calculate discount percentage
     */
    private function calculateDiscountPercentage(array $itemData): float
    {
        $rawPrice = $itemData['total_items_raw_price'] ?? 0;
        $finalPrice = $itemData['total_items_price'] ?? 0;

        if ($rawPrice <= 0) {
            return 0.0;
        }

        return round((($rawPrice - $finalPrice) / $rawPrice) * 100, 2);
    }
}
