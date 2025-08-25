<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class ParsPremiumService
{
    private string $baseUrl = 'https://parspremium.ir/api/v1';
    private string $email = 'parspremium2@gmail.com';
    private string $password = '123456789';

    public function getToken(): string
    {
        $token = Redis::get('parspremium_token');

        if (!$token) {
            $token = $this->login();
            Redis::setex('parspremium_token', 3600, $token);
        }

        return $token;
    }

    private function login(): string
    {
        try {
            $response = Http::withOptions([
                'verify' => false
            ])->withHeaders([
                        'accept' => 'application/json, text/plain, */*',
                        'accept-language' => 'en-US,en;q=0.9',
                        'content-type' => 'application/json',
                        'origin' => 'https://parspremium.ir',
                        'referer' => 'https://parspremium.ir/admin/login?redirect=/products',
                        'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0'
                    ])->post("{$this->baseUrl}/sessions/login", [
                        'email' => $this->email,
                        'password' => $this->password,
                        'role' => 'admin'
                    ]);

            if (!$response->successful()) {
                throw new \Exception("Login failed: " . $response->body());
            }

            $data = $response->json();
            return $data['jwt'];

        } catch (\Exception $e) {
            Log::error('ParsPremium login failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    private function makeRequest(string $method, string $endpoint, array $data = []): array
    {
        $token = $this->getToken();

        $response = Http::withOptions([
            'verify' => false,
            'timeout' => 60,
            'connect_timeout' => 30,
            'http_errors' => false,
            'curl' => [
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            ]
        ])->withHeaders([
                    'accept' => 'application/json, text/plain, */*',
                    'accept-language' => 'en-US,en;q=0.9',
                    'authorization' => $token,
                    'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0'
                ])->timeout(30);

        if ($method === 'GET') {
            $response = $response->get("{$this->baseUrl}{$endpoint}", $data);
        } else {
            $response = $response->put("{$this->baseUrl}{$endpoint}", $data);
        }

        // Log the response for debugging
        Log::info('API Response received', [
            'method' => $method,
            'endpoint' => $endpoint,
            'status' => $response->status(),
            'headers' => $response->headers(),
            'body_length' => strlen($response->body())
        ]);

        if (!$response->successful()) {
            if ($response->status() === 401) {
                Log::info('Token expired, refreshing...');
                Redis::del('parspremium_token');
                $token = $this->getToken();

                $response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 60,
                    'connect_timeout' => 30,
                    'http_errors' => false,
                    'curl' => [
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_SSL_VERIFYHOST => false,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_MAXREDIRS => 5,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    ]
                ])->withHeaders([
                            'accept' => 'application/json, text/plain, */*',
                            'accept-language' => 'en-US,en;q=0.9',
                            'authorization' => $token,
                            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0'
                        ])->timeout(30);

                if ($method === 'GET') {
                    $response = $response->get("{$this->baseUrl}{$endpoint}", $data);
                } else {
                    $response = $response->put("{$this->baseUrl}{$endpoint}", $data);
                }

                if (!$response->successful()) {
                    Log::error('API request failed after token refresh', [
                        'status' => $response->status(),
                        'body' => $response->body()
                    ]);
                    throw new \Exception("API request failed after token refresh: " . $response->body());
                }
            } else {
                Log::error('API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new \Exception("API request failed: " . $response->body());
            }
        }

        $responseData = $response->json();

        // Log the parsed response data
        Log::info('Parsed API response', [
            'response_keys' => array_keys($responseData),
            'has_orders' => isset($responseData['orders']),
            'has_products' => isset($responseData['products']),
            'has_result' => isset($responseData['result']),
            'response_structure' => $responseData
        ]);

        if (isset($responseData['status'])) {
            if ($responseData['status'] !== 200) {
                throw new \Exception("API Error: " . ($responseData['error'] ?? 'Unknown error'));
            }
            return $responseData['result'] ?? [];
        }

        return $responseData;
    }

    public function getProducts(int $pageNumber = 1, int $pageSize = 20, array $filters = []): array
    {
        $query = [
            'page_number' => $pageNumber,
            'page_size' => $pageSize,
        ];

        if (!empty($filters)) {
            // API expects: filters[]=[{"name":"status","value":"..."}]
            $query['filters[]'] = json_encode($filters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return $this->makeRequest('GET', '/products', $query);
    }

    public function getOrders(int $pageNumber = 1, int $pageSize = 20, array $filters = []): array
    {
        $query = [
            'page_number' => $pageNumber,
            'page_size' => $pageSize,
        ];

        if (!empty($filters)) {
            // API expects: filters[]=[{"name":"status","value":"..."}]
            $query['filters[]'] = json_encode($filters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return $this->makeRequest('GET', '/orders', $query);
    }

    public function updateOrder(int $orderId, array $data): array
    {
        return $this->makeRequest('PUT', "/orders/{$orderId}", $data);
    }

    public function updateOrderStatus(int $orderId, string $status, string $note = '', bool $addNoteToPdf = false): array
    {
        $data = [
            'status' => $status,
            'note' => $note,
            'add_note_to_pdf' => $addNoteToPdf,
            'shippingItems' => []
        ];

        return $this->updateOrder($orderId, $data);
    }

    public function getOrdersByStatus(string $status, int $pageNumber = 1, int $pageSize = 20): array
    {
        $filters = [
            ['name' => 'status', 'value' => $status]
        ];

        return $this->getOrders($pageNumber, $pageSize, $filters);
    }

    public function getUnseenOrders(int $pageNumber = 1, int $pageSize = 20): array
    {
        $filters = [
            ['name' => 'seen', 'value' => false]
        ];

        return $this->getOrders($pageNumber, $pageSize, $filters);
    }

    public function getOrdersByDateRange(string $startDate, string $endDate, int $pageNumber = 1, int $pageSize = 20): array
    {
        $filters = [
            ['name' => 'start_date', 'value' => $startDate],
            ['name' => 'end_date', 'value' => $endDate]
        ];

        return $this->getOrders($pageNumber, $pageSize, $filters);
    }

    public function getEnabledProducts(int $pageNumber = 1, int $pageSize = 20): array
    {
        $filters = [
            ['name' => 'enabled', 'value' => true]
        ];

        return $this->getProducts($pageNumber, $pageSize, $filters);
    }

    public function getProductsByType(string $type, int $pageNumber = 1, int $pageSize = 20): array
    {
        $filters = [
            ['name' => 'product_type', 'value' => $type]
        ];

        return $this->getProducts($pageNumber, $pageSize, $filters);
    }
}
