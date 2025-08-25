<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Controller;
use App\Http\Controllers\TodoistOAuthController;
use App\Http\Controllers\TestTodoistController;
use App\Services\OrderProcessingService;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Orders API routes
Route::prefix('orders')->group(function () {
    Route::get('/', function () {
        return response()->json(['message' => 'Orders API endpoint']);
    });

    Route::get('/{id}', function (int $id, OrderProcessingService $service) {
        try {
            $order = $service->getOrderWithInvoiceItems($id);
            return response()->json($order);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Order not found'], 404);
        }
    });

    Route::get('/{id}/summary', function (int $id, OrderProcessingService $service) {
        try {
            $summary = $service->getInvoiceItemsSummary($id);
            return response()->json($summary);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Order not found'], 404);
        }
    });

    Route::get('/{id}/invoice-items', function (int $id, OrderProcessingService $service) {
        try {
            $order = $service->getOrderWithInvoiceItems($id);
            return response()->json($order->invoiceItems);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Order not found'], 404);
        }
    });
});

// Todoist OAuth2 routes
Route::prefix('todoist')->group(function () {
    Route::get('/oauth/redirect', [TodoistOAuthController::class, 'redirect']);
    Route::get('/oauth/callback', [TodoistOAuthController::class, 'callback']);
    Route::post('/oauth/refresh', [TodoistOAuthController::class, 'refresh']);
    Route::get('/oauth/status', [TodoistOAuthController::class, 'status']);
});

// Todoist Test routes
Route::prefix('test-todoist')->group(function () {
    Route::get('/projects', [TestTodoistController::class, 'testProjects']);
    Route::get('/tasks', [TestTodoistController::class, 'testTasks']);
    Route::get('/user', [TestTodoistController::class, 'testUser']);
    Route::get('/all', [TestTodoistController::class, 'testAll']);
});

// Sazito sync routes
Route::prefix('sazito')->group(function () {
    Route::post('/sync-orders', function (Request $request, OrderProcessingService $service) {
        try {
            $orderData = $request->all();
            $order = $service->processOrderWithInvoiceItems($orderData);

            return response()->json([
                'success' => true,
                'message' => 'Order processed successfully',
                'order' => $order,
                'invoice_items_count' => $order->invoiceItems->count()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process order',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});

