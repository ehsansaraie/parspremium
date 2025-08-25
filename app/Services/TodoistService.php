<?php

namespace App\Services;

use App\Contracts\DTOs\TodoistProject;
use App\Contracts\DTOs\TodoistTask;
use App\Contracts\Enums\TodoistColor;
use App\Exceptions\TodoistApiException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class TodoistService
{
    private PendingRequest $httpClient;
    private ?string $apiUrl;
    private ?string $token;
    private int $timeout;
    private int $retryAttempts;
    private int $retryDelay;

    // OAuth2 properties
    private ?string $clientId;
    private ?string $clientSecret;
    private ?string $redirectUri;
    private ?string $authorizationUrl;
    private ?string $tokenUrl;
    private ?string $scopes;

    public function __construct()
    {
        $this->apiUrl = config('todoist.api_url') ?? 'https://api.todoist.com/rest/v2';
        $this->token = '62d8fad287a5228d73e4e588b7a9341cde5ebe7a';
        $this->timeout = config('todoist.timeout', 30);
        $this->retryAttempts = config('todoist.retry_attempts', 3);
        $this->retryDelay = config('todoist.retry_delay', 500);

        $this->clientId = config('todoist.oauth.client_id');
        $this->clientSecret = config('todoist.oauth.client_secret');
        $this->redirectUri = config('todoist.oauth.redirect_uri');
        $this->authorizationUrl = config('todoist.oauth.authorization_url');
        $this->tokenUrl = config('todoist.oauth.token_url');
        $this->scopes = config('todoist.oauth.scopes');

        $this->updateHttpClient();
    }

    /**
     * Generate OAuth2 authorization URL
     */
    public function getAuthorizationUrl(string $state = null): string
    {
        if (!$this->clientId || !$this->redirectUri) {
            throw new \InvalidArgumentException('Client ID and Redirect URI must be configured for OAuth2');
        }

        $state = $state ?? Str::random(32);

        $params = [
            'client_id' => $this->clientId,
            'scope' => $this->scopes,
            'state' => $state,
        ];

        return $this->authorizationUrl . '?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for access token
     */
    public function exchangeCodeForToken(string $code): array
    {
        if (!$this->clientId || !$this->clientSecret || !$this->redirectUri) {
            throw new \InvalidArgumentException('Client ID, Client Secret, and Redirect URI must be configured for OAuth2');
        }

        $response = Http::post($this->tokenUrl, [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'code' => $code,
        ]);

        if (!$response->successful()) {
            throw new TodoistApiException(
                'Failed to exchange authorization code for token: ' . $response->body(),
                $response->status()
            );
        }

        $tokenData = $response->json();

        // Update the token for future requests
        $this->token = $tokenData['access_token'] ?? null;
        $this->updateHttpClient();

        // Store tokens in Redis
        if ($this->token) {
            $expiresIn = $tokenData['expires_in'] ?? 3600;
            $this->storeTokenInRedis($this->token, $expiresIn);

            // Store refresh token if available
            if (isset($tokenData['refresh_token'])) {
                Redis::setex('todoist:refresh_token', 86400 * 30, $tokenData['refresh_token']); // 30 days
            }
        }

        return $tokenData;
    }

    /**
     * Refresh access token using refresh token
     */
    public function refreshToken(string $refreshToken): array
    {
        if (!$this->clientId || !$this->clientSecret) {
            throw new \InvalidArgumentException('Client ID and Client Secret must be configured for OAuth2');
        }

        $response = Http::post($this->tokenUrl, [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        if (!$response->successful()) {
            throw new TodoistApiException(
                'Failed to refresh token: ' . $response->body(),
                $response->status()
            );
        }

        $tokenData = $response->json();

        // Update the token for future requests
        $this->token = $tokenData['access_token'] ?? null;
        $this->updateHttpClient();

        // Store tokens in Redis
        if ($this->token) {
            $expiresIn = $tokenData['expires_in'] ?? 3600;
            $this->storeTokenInRedis($this->token, $expiresIn);

            // Store refresh token if available
            if (isset($tokenData['refresh_token'])) {
                Redis::setex('todoist:refresh_token', 86400 * 30, $tokenData['refresh_token']); // 30 days
            }
        }

        return $tokenData;
    }

    /**
     * Set access token manually (useful for testing or when token is stored elsewhere)
     */
    public function setAccessToken(string $token): void
    {
        $this->token = $token;
        $this->updateHttpClient();

        // Store token in Redis
        $this->storeTokenInRedis($token);
    }

    /**
     * Get current access token
     */
    public function getAccessToken(): ?string
    {
        return $this->token;
    }

    /**
     * Debug token status
     */
    public function debugTokenStatus(): array
    {
        return [
            'has_token' => !empty($this->token),
            'token_length' => $this->token ? strlen($this->token) : 0,
            'token_preview' => $this->token ? substr($this->token, 0, 10) . '...' : null,
            'config_token' => config('todoist.token') ? 'Set' : 'Not set',
            'redis_token' => $this->getTokenFromRedis() ? 'Available' : 'Not available',
            'oauth_configured' => $this->isOAuthConfigured(),
            'http_client_headers' => $this->httpClient->getOptions()['headers'] ?? []
        ];
    }

    /**
     * Force OAuth2 authentication flow
     */
    public function forceAuthentication(): array
    {
        try {
            if (!$this->isOAuthConfigured()) {
                return [
                    'success' => false,
                    'message' => 'OAuth2 not configured',
                    'error' => 'Please configure TODOIST_CLIENT_ID, TODOIST_CLIENT_SECRET, and TODOIST_REDIRECT_URI in .env file'
                ];
            }

            $authorizationUrl = $this->getAuthorizationUrl();

            return [
                'success' => true,
                'message' => 'OAuth2 authentication required',
                'authorization_url' => $authorizationUrl,
                'instructions' => [
                    '1. Visit the authorization URL above',
                    '2. Authorize the application',
                    '3. Copy the authorization code from the callback URL',
                    '4. Use the callback endpoint to exchange code for token'
                ]
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to generate authorization URL',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check if OAuth2 is properly configured
     */
    public function isOAuthConfigured(): bool
    {
        return !empty($this->clientId) && !empty($this->clientSecret) && !empty($this->redirectUri);
    }





    /**
     * Get token from Redis
     */
    private function getTokenFromRedis(): ?string
    {
        try {
            return Redis::get('todoist:access_token');
        } catch (\Exception $e) {
            Log::warning('Failed to get token from Redis: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Store token in Redis with expiration
     */
    private function storeTokenInRedis(string $token, int $expiresIn = 3600): void
    {
        try {
            Redis::setex('todoist:access_token', $expiresIn, $token);
            Log::info('Todoist token stored in Redis');
        } catch (\Exception $e) {
            Log::warning('Failed to store token in Redis: ' . $e->getMessage());
        }
    }



    /**
     * Check if token is valid by making a test request
     */
    private function isTokenValid(): bool
    {
        if (!$this->token) {
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->token}",
                'Content-Type' => 'application/json',
            ])->timeout(10)->get($this->apiUrl . '/projects');

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Refresh token if needed
     */
    private function refreshTokenIfNeeded(): void
    {
        if (!$this->isTokenValid()) {
            Log::info('Token is invalid, attempting to refresh...');

            // Try to get refresh token from Redis
            $refreshToken = Redis::get('todoist:refresh_token');

            if ($refreshToken && $this->isOAuthConfigured()) {
                try {
                    $tokenData = $this->refreshToken($refreshToken);

                    // Store new tokens
                    $this->storeTokenInRedis($tokenData['access_token'] ?? '', $tokenData['expires_in'] ?? 3600);

                    if (isset($tokenData['refresh_token'])) {
                        Redis::setex('todoist:refresh_token', 86400 * 30, $tokenData['refresh_token']); // 30 days
                    }

                    Log::info('Token refreshed successfully');
                } catch (\Exception $e) {
                    Log::error('Failed to refresh token: ' . $e->getMessage());
                    $this->clearTokens();
                }
            } else {
                Log::warning('No refresh token available, clearing tokens');
                $this->clearTokens();
            }
        }
    }

    /**
     * Clear all stored tokens
     */
    private function clearTokens(): void
    {
        try {
            Redis::del('todoist:access_token');
            Redis::del('todoist:refresh_token');
            $this->token = null;
            $this->updateHttpClient();
            Log::info('All tokens cleared');
        } catch (\Exception $e) {
            Log::warning('Failed to clear tokens: ' . $e->getMessage());
        }
    }



    /**
     * Update HTTP client with new token
     */
    private function updateHttpClient(): void
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        // Add authorization header if token exists
        if ($this->token) {
            $headers['Authorization'] = "Bearer {$this->token}";
        }

        $this->httpClient = Http::withHeaders($headers)->timeout($this->timeout);
    }

    /**
     * Get all projects
     */
    public function getProjects(): Collection
    {
        $response = $this->makeRequest('GET', '/projects');

        return collect($response)->map(fn($project) => TodoistProject::fromArray($project));
    }

    /**
     * Get a specific project
     */
    public function getProject(string $projectId): TodoistProject
    {
        $response = $this->makeRequest('GET', "/projects/{$projectId}");

        return TodoistProject::fromArray($response);
    }

    /**
     * Create a new project
     */
    public function createProject(array $data): TodoistProject
    {
        $response = $this->makeRequest('POST', '/projects', $data);

        return TodoistProject::fromArray($response);
    }

    /**
     * Update a project
     */
    public function updateProject(string $projectId, array $data): TodoistProject
    {
        $response = $this->makeRequest('POST', "/projects/{$projectId}", $data);

        return TodoistProject::fromArray($response);
    }

    /**
     * Archive a project
     */
    public function archiveProject(string $projectId): bool
    {
        $this->makeRequest('POST', "/projects/{$projectId}/archive");

        return true;
    }

    /**
     * Unarchive a project
     */
    public function unarchiveProject(string $projectId): bool
    {
        $this->makeRequest('POST', "/projects/{$projectId}/unarchive");

        return true;
    }

    /**
     * Delete a project
     */
    public function deleteProject(string $projectId): bool
    {
        $this->makeRequest('DELETE', "/projects/{$projectId}");

        return true;
    }

    /**
     * Get all collaborators for a project
     */
    public function getProjectCollaborators(string $projectId): array
    {
        return $this->makeRequest('GET', "/projects/{$projectId}/collaborators");
    }

    /**
     * Get all sections
     */
    public function getSections(?string $projectId = null): array
    {
        $url = '/sections';
        if ($projectId) {
            $url .= "?project_id={$projectId}";
        }

        return $this->makeRequest('GET', $url);
    }

    /**
     * Get a specific section
     */
    public function getSection(string $sectionId): array
    {
        return $this->makeRequest('GET', "/sections/{$sectionId}");
    }

    /**
     * Create a new section
     */
    public function createSection(array $data): array
    {
        return $this->makeRequest('POST', '/sections', $data);
    }

    /**
     * Update a section
     */
    public function updateSection(string $sectionId, array $data): array
    {
        return $this->makeRequest('POST', "/sections/{$sectionId}", $data);
    }

    /**
     * Delete a section
     */
    public function deleteSection(string $sectionId): bool
    {
        $this->makeRequest('DELETE', "/sections/{$sectionId}");

        return true;
    }



    /**
     * Get active tasks
     */
    public function getTasks(array $filters = []): Collection
    {
        $query = http_build_query($filters);
        $url = '/tasks' . ($query ? "?{$query}" : '');

        $response = $this->makeRequest('GET', $url);

        return collect($response)->map(fn($task) => TodoistTask::fromArray($task));
    }

    /**
     * Get a specific task
     */
    public function getTask(string $taskId): TodoistTask
    {
        $response = $this->makeRequest('GET', "/tasks/{$taskId}");

        return TodoistTask::fromArray($response);
    }

    /**
     * Create a new task
     */
    public function createTask(array $data): TodoistTask
    {
        $response = $this->makeRequest('POST', '/tasks', $data);

        return TodoistTask::fromArray($response);
    }

    /**
     * Update a task
     */
    public function updateTask(string $taskId, array $data): TodoistTask
    {
        $response = $this->makeRequest('POST', "/tasks/{$taskId}", $data);

        return TodoistTask::fromArray($response);
    }

    /**
     * Close a task
     */
    public function closeTask(string $taskId): bool
    {
        $this->makeRequest('POST', "/tasks/{$taskId}/close");

        return true;
    }

    /**
     * Reopen a task
     */
    public function reopenTask(string $taskId): bool
    {
        $this->makeRequest('POST', "/tasks/{$taskId}/reopen");

        return true;
    }

    /**
     * Delete a task
     */
    public function deleteTask(string $taskId): bool
    {
        $this->makeRequest('DELETE', "/tasks/{$taskId}");

        return true;
    }

    /**
     * Get all comments
     */
    public function getComments(array $filters = []): array
    {
        $query = http_build_query($filters);
        $url = '/comments' . ($query ? "?{$query}" : '');

        return $this->makeRequest('GET', $url);
    }

    /**
     * Get a specific comment
     */
    public function getComment(string $commentId): array
    {
        return $this->makeRequest('GET', "/comments/{$commentId}");
    }

    /**
     * Create a new comment
     */
    public function createComment(array $data): array
    {
        return $this->makeRequest('POST', '/comments', $data);
    }

    /**
     * Update a comment
     */
    public function updateComment(string $commentId, array $data): array
    {
        return $this->makeRequest('POST', "/comments/{$commentId}", $data);
    }

    /**
     * Delete a comment
     */
    public function deleteComment(string $commentId): bool
    {
        $this->makeRequest('DELETE', "/comments/{$commentId}");

        return true;
    }

    /**
     * Get all personal labels
     */
    public function getPersonalLabels(): array
    {
        return $this->makeRequest('GET', '/labels');
    }

    /**
     * Get a specific personal label
     */
    public function getPersonalLabel(string $labelId): array
    {
        return $this->makeRequest('GET', "/labels/{$labelId}");
    }

    /**
     * Create a new personal label
     */
    public function createPersonalLabel(array $data): array
    {
        return $this->makeRequest('POST', '/labels', $data);
    }

    /**
     * Update a personal label
     */
    public function updatePersonalLabel(string $labelId, array $data): array
    {
        return $this->makeRequest('POST', "/labels/{$labelId}", $data);
    }

    /**
     * Delete a personal label
     */
    public function deletePersonalLabel(string $labelId): bool
    {
        $this->makeRequest('DELETE', "/labels/{$labelId}");

        return true;
    }

    /**
     * Get all shared labels
     */
    public function getSharedLabels(): array
    {
        return $this->makeRequest('GET', '/labels/shared');
    }

    /**
     * Rename shared labels
     */
    public function renameSharedLabels(string $name, string $newName): bool
    {
        $this->makeRequest('POST', '/labels/shared/rename', [
            'name' => $name,
            'new_name' => $newName,
        ]);

        return true;
    }

    /**
     * Remove shared labels
     */
    public function removeSharedLabels(string $name): bool
    {
        $this->makeRequest('POST', '/labels/shared/remove', [
            'name' => $name,
        ]);

        return true;
    }

    /**
     * Make HTTP request with retry logic
     */
    private function makeRequest(string $method, string $endpoint, array $data = []): array
    {
        $url = $this->apiUrl . $endpoint;
        $requestId = Str::uuid()->toString();

        $headers = ['X-Request-Id' => $requestId];

        // Add authorization header if token exists
        if ($this->token) {
            $headers['Authorization'] = "Bearer {$this->token}";
        }

        $attempt = 0;
        $lastException = null;

        while ($attempt < $this->retryAttempts) {
            try {
                $response = match ($method) {
                    'GET' => $this->httpClient->withHeaders($headers)->get($url),
                    'POST' => $this->httpClient->withHeaders($headers)->post($url, $data),
                    'DELETE' => $this->httpClient->withHeaders($headers)->delete($url),
                    default => throw new \InvalidArgumentException("Unsupported HTTP method: {$method}")
                };

                if ($response->successful()) {
                    $this->logRequest($method, $url, $data, $response, $requestId);

                    // Return empty array for 204 responses
                    if ($response->status() === 204) {
                        return [];
                    }

                    return $response->json() ?? [];
                }

                throw TodoistApiException::fromResponse($response);

            } catch (TodoistApiException $e) {
                $lastException = $e;

                // Don't retry on client errors (4xx)
                if ($e->getStatusCode() && $e->getStatusCode() >= 400 && $e->getStatusCode() < 500) {
                    break;
                }

                $attempt++;
                if ($attempt < $this->retryAttempts) {
                    usleep($this->retryDelay * 1000); // Convert to microseconds
                }
            } catch (\Exception $e) {
                $lastException = $e;
                $attempt++;
                if ($attempt < $this->retryAttempts) {
                    usleep($this->retryDelay * 1000);
                }
            }
        }

        $this->logError($method, $url, $data, $lastException, $requestId);
        throw $lastException;
    }

    /**
     * Log successful requests
     */
    private function logRequest(string $method, string $url, array $data, Response $response, string $requestId): void
    {
        Log::debug('Todoist API Request', [
            'request_id' => $requestId,
            'method' => $method,
            'url' => $url,
            'data' => $data,
            'status' => $response->status(),
            'response_size' => strlen($response->body()),
        ]);
    }

    /**
     * Log failed requests
     */
    private function logError(string $method, string $url, array $data, \Exception $exception, string $requestId): void
    {
        Log::error('Todoist API Error', [
            'request_id' => $requestId,
            'method' => $method,
            'url' => $url,
            'data' => $data,
            'error' => $exception->getMessage(),
            'code' => $exception->getCode(),
        ]);
    }
}
