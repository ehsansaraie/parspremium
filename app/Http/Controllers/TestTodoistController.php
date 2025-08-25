<?php

namespace App\Http\Controllers;

use App\Services\TodoistService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TestTodoistController extends Controller
{
    public function __construct(
        private TodoistService $todoistService
    ) {
    }

    /**
     * Test getting projects from Todoist
     */
    public function testProjects()
    {
        try {
            $this->info('🔄 Testing Todoist Projects API...');

            return $projects = $this->todoistService->createTask([
                'content' => 'Test Task',
                'project_id' => '2328826261',
                'labels' => ['1111']
            ]);



        } catch (\Exception $e) {
            return $e;
        }
    }



    private function info($message)
    {
        Log::info($message);
    }
}
