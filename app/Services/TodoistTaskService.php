<?php

namespace App\Services;

use App\Repositories\TodoistOperatorRepository;
use App\Repositories\TodoistProjectRepository;
use Illuminate\Support\Facades\Log;

class TodoistTaskService
{
    public function __construct(
        private TodoistService $todoistService,
        private TodoistOperatorRepository $operatorRepository,
        private TodoistProjectRepository $projectRepository
    ) {
    }

    /**
     * Create a new task in Todoist
     */
    public function createTask(array $taskData): void
    {
        try {
            $project = $this->projectRepository->getNextAvailableProject();

            if (!$project) {
                Log::error('No available Todoist project found');
                throw new \Exception('No available Todoist project found');
            }

            $operator = $this->getOperatorForProduct($taskData['product_variant_id'] ?? null);

            if (!$operator) {
                Log::error('No available Todoist operator found');
                throw new \Exception('No available Todoist operator found');
            }

            $taskData['project_id'] = $project->todoist_id;
            $taskData['assignee_id'] = $operator->todoist_id;

            $response = $this->todoistService->createTask($taskData);

            if ($response) {
                $this->projectRepository->incrementTaskCount($project);
                $this->operatorRepository->incrementTaskCount($operator);
                Log::info('Todoist task created successfully', [
                    'task_data' => $taskData,
                    'project_id' => $project->id,
                    'operator_id' => $operator->id
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Error creating Todoist task', [
                'error' => $e->getMessage(),
                'task_data' => $taskData
            ]);
            throw $e;
        }
    }

    /**
     * Sync Todoist operators
     */
    public function syncOperators(): void
    {
        try {
            // Placeholder: implement via collaborators or team listing in TodoistService if available
            $users = collect();

            foreach ($users as $user) {
                // You can implement operator sync logic here
                // For now, we'll just log the users
                Log::info('Todoist user found', ['user' => $user]);
            }

        } catch (\Exception $e) {
            Log::error('Error syncing Todoist operators', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Sync Todoist projects
     */
    public function syncProjects(): void
    {
        try {
            $projects = $this->todoistService->getProjects();

            foreach ($projects as $project) {
                // You can implement project sync logic here
                Log::info('Todoist project found', ['project' => $project]);
            }

        } catch (\Exception $e) {
            Log::error('Error syncing Todoist projects', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get operator for specific product variant
     */
    private function getOperatorForProduct(?int $productVariantId): ?\App\Models\TodoistOperator
    {
        // Product-level mapping: resolve variant -> product -> assigned operators; RR pointer via priority
        if ($productVariantId) {
            $variant = \App\Models\ProductVariant::find($productVariantId);
            if ($variant) {
                $productId = $variant->product_id;
                // Fetch all variants of this product and their active assignments, flatten unique operators by priority
                $variantIds = \App\Models\ProductVariant::where('product_id', $productId)->pluck('id');
                $assigned = \App\Models\OperatorProductAssignment::whereIn('product_variant_id', $variantIds)
                    ->where('is_active', true)
                    ->orderBy('priority', 'asc')
                    ->get();

                if ($assigned->isNotEmpty()) {
                    $operatorIds = $assigned->pluck('todoist_operator_id')->unique()->values();
                    // Round-robin: pick next by least recent assignment among this set
                    return \App\Models\TodoistOperator::whereIn('id', $operatorIds)
                        ->active()
                        ->orderBy('last_assigned_at', 'asc')
                        ->orderBy('current_task_count', 'asc')
                        ->first();
                }
            }
        }

        // Fallback to any available operator (least busy)
        return $this->operatorRepository->getLeastBusyOperator();
    }
}
