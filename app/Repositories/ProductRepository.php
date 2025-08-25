<?php

namespace App\Repositories;

use App\Models\Product;

class ProductRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct(Product::class);
    }

    /**
     * Instantiate the repository statically.
     */
    protected static function instantiate(): static
    {
        return new static();
    }

    /**
     * Find product by Sazito ID
     */
    public function findBySazitoId(string $sazitoId): ?Product
    {
        return $this->query()->where('sazito_id', $sazitoId)->first();
    }

    /**
     * Get enabled products
     */
    public function getEnabled()
    {
        return $this->query()->where('enabled', true)->get();
    }

    /**
     * Update or create product from Sazito data
     */
    public function updateOrCreateFromSazito(array $data): Product
    {
        try {
            $product = $this->query()->updateOrCreate(
                ['sazito_id' => $data['id']],
                [
                    'name' => $data['name'],
                    'product_type' => $data['product_type'] ?? null,
                    'description' => $data['description'] ?? null,
                    'enabled' => $data['enabled'] ?? true,
                    'metadata' => $data,
                    'last_synced_at' => now(),
                ]
            );

            \Log::info('Product saved/updated in database', [
                'product_id' => $product->id,
                'sazito_id' => $product->sazito_id,
                'name' => $product->name,
                'action' => $product->wasRecentlyCreated ? 'created' : 'updated'
            ]);

            return $product;

        } catch (\Exception $e) {
            \Log::error('Error saving product to database', [
                'sazito_id' => $data['id'],
                'name' => $data['name'],
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
