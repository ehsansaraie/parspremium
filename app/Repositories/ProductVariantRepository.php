<?php

namespace App\Repositories;

use App\Models\ProductVariant;

class ProductVariantRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct(ProductVariant::class);
    }

    /**
     * Instantiate the repository statically.
     */
    protected static function instantiate(): static
    {
        return new static();
    }

    /**
     * Find variant by SKU
     */
    public function findBySku(string $sku): ?ProductVariant
    {
        return $this->query()->where('sku', $sku)->first();
    }

    /**
     * Find variant by Sazito variant ID
     */
    public function findBySazitoVariantId(string $sazitoVariantId): ?ProductVariant
    {
        return $this->query()->where('sazito_variant_id', $sazitoVariantId)->first();
    }

    /**
     * Get enabled variants
     */
    public function getEnabled()
    {
        return $this->query()->where('enabled', true)->get();
    }

    /**
     * Update or create variant from Sazito data
     */
    public function updateOrCreateFromSazito(int $productId, array $data): ProductVariant
    {
        try {
            $variant = $this->query()->updateOrCreate(
                ['sazito_variant_id' => $data['id']],
                [
                    'product_id' => $productId,
                    'sku' => $data['sku'],
                    'price' => $data['price'],
                    'stock_number' => $data['stock_number'] ?? 0,
                    'is_stock_managed' => $data['is_stock_managed'] ?? false,
                    'enabled' => $data['enabled'] ?? true,
                    'sort_index' => $data['sort_index'] ?? 0,
                    'attributes' => $data['product_attributes'] ?? [],
                    'last_synced_at' => now(),
                ]
            );

            \Log::info('Product variant saved/updated in database', [
                'variant_id' => $variant->id,
                'sazito_variant_id' => $variant->sazito_variant_id,
                'sku' => $variant->sku,
                'price' => $variant->price,
                'action' => $variant->wasRecentlyCreated ? 'created' : 'updated'
            ]);

            return $variant;

        } catch (\Exception $e) {
            \Log::error('Error saving product variant to database', [
                'product_id' => $productId,
                'sazito_variant_id' => $data['id'],
                'sku' => $data['sku'],
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
