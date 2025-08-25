<?php

namespace App\Repositories;

use App\Models\TodoistOperator;

class TodoistOperatorRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct(TodoistOperator::class);
    }

    /**
     * Instantiate the repository statically.
     */
    protected static function instantiate(): static
    {
        return new static();
    }

    /**
     * Get least busy operator
     */
    public function getLeastBusyOperator(): ?TodoistOperator
    {
        return $this->query()
            ->where('is_active', true)
            ->orderBy('current_task_count', 'asc')
            ->orderBy('last_assigned_at', 'asc')
            ->first();
    }

    /**
     * Increment task count for operator
     */
    public function incrementTaskCount(TodoistOperator $operator): void
    {
        $operator->increment('current_task_count');
        $operator->update(['last_assigned_at' => now()]);
    }

    /**
     * Update or create operator from Todoist data
     */
    public function updateOrCreateFromTodoist(array $data): TodoistOperator
    {
        $email = $data['email'] ?? null;
        if (!$email) {
            // Fallback to a unique synthetic email to satisfy NOT NULL + UNIQUE constraint
            $email = $data['id'] . '@todoist.local';
        }

        return $this->query()->updateOrCreate(
            ['todoist_id' => $data['id']],
            [
                'name' => $data['name'] ?? 'Unknown',
                'email' => $email,
                'is_active' => true,
                'current_task_count' => 0,
            ]
        );
    }

    /**
     * Get assigned operators for specific product variant
     */
    public function getAssignedOperatorsForProduct(int $productVariantId)
    {
        return $this->query()
            ->join('operator_product_assignments', 'todoist_operators.id', '=', 'operator_product_assignments.todoist_operator_id')
            ->where('operator_product_assignments.product_variant_id', $productVariantId)
            ->where('operator_product_assignments.is_active', true)
            ->where('todoist_operators.is_active', true)
            ->orderBy('operator_product_assignments.priority', 'asc')
            ->orderBy('todoist_operators.current_task_count', 'asc')
            ->select('todoist_operators.*')
            ->get();
    }
}
