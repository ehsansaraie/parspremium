<?php

namespace App\Repositories;

use App\Models\Order;

class OrderRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct(Order::class);
    }

    /**
     * Instantiate the repository statically.
     */
    protected static function instantiate(): static
    {
        return new static();
    }

    /**
     * Find order by Sazito ID
     */
    public function findBySazitoId(string $sazitoId): ?Order
    {
        return $this->query()->where('sazito_id', $sazitoId)->first();
    }

    /**
     * Get pending orders
     */
    public function getPending()
    {
        return $this->query()->where('status', 'pending')->get();
    }

    /**
     * Update or create order from Sazito data
     */
    public function updateOrCreateFromSazito(array $orderData): Order
    {
        $mappedStatus = $this->mapExternalStatus($orderData['status'] ?? 'started');
        $orderNumber = $orderData['order_number']
            ?? ('OR' . str_pad((string) ($orderData['id'] ?? '0'), 7, '0', STR_PAD_LEFT));
        $firstName = $orderData['user']['first_name'] ?? '';
        $lastName = $orderData['user']['last_name'] ?? '';
        $customerName = trim($firstName . ' ' . $lastName);
        $totalAmount = $orderData['invoice']['final_total']
            ?? ($orderData['receipt']['receipt_amount'] ?? 0);

        return $this->query()->updateOrCreate(
            ['sazito_id' => $orderData['id']],
            [
                'sazito_id' => $orderData['id'],
                'status' => $mappedStatus,
                'order_number' => $orderNumber,
                'customer_name' => $customerName,
                'customer_email' => $orderData['user']['email'],
                'total_amount' => $totalAmount,
                'notes' => $orderData['note'] ?? '',
                'metadata' => $orderData,
            ]
        );
    }

    /**
     * Create or update order by Sazito ID with normalized data
     */
    public function createOrUpdateBySazitoId(string $sazitoId, array $normalizedData): Order
    {
        return $this->query()->updateOrCreate(
            ['sazito_id' => $sazitoId],
            $normalizedData
        );
    }

    /**
     * Map external (Sazito) order status to internal enum
     */
    private function mapExternalStatus(string $external): string
    {
        $external = strtolower($external);
        return match ($external) {
            'started' => 'pending',
            'processing' => 'processing',
            'shipping' => 'processing',
            'shipped' => 'delivered',
            'complete', 'completed' => 'delivered',
            'cancelled', 'canceled' => 'cancelled',
            default => 'pending',
        };
    }
}
