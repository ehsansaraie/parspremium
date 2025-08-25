<?php

namespace App\Services;

use App\Repositories\TodoistOperatorRepository;
use Illuminate\Support\Facades\Log;

class TodoistOperatorSyncService
{
    public function __construct(
        private TodoistService $todoistService,
        private TodoistOperatorRepository $operatorRepository
    ) {
    }

    /**
     * Sync operators from Todoist
     */
    public function syncOperators(): void
    {
        try {
            $projects = $this->todoistService->getProjects();
            $seen = [];

            foreach ($projects as $project) {
                $collaborators = $this->todoistService->getProjectCollaborators($project->id);
                foreach ($collaborators as $collaborator) {
                    $id = $collaborator['id'] ?? null;
                    if (!$id || isset($seen[$id])) {
                        continue;
                    }
                    $seen[$id] = true;
                    $userData = [
                        'id' => $id,
                        'name' => $collaborator['full_name'] ?? ($collaborator['name'] ?? 'Unknown'),
                        'email' => $collaborator['email'] ?? null,
                    ];
                    $this->syncOperator($userData);
                }
            }

            Log::info('Todoist operators sync completed successfully', ['synced' => count($seen)]);

        } catch (\Exception $e) {
            Log::error('Error syncing Todoist operators', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Sync a single operator
     */
    private function syncOperator(array $userData): void
    {
        $this->operatorRepository->updateOrCreateFromTodoist($userData);
    }
}
