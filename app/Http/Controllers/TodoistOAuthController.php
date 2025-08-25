<?php

namespace App\Http\Controllers;

use App\Services\TodoistService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class TodoistOAuthController extends Controller
{
    public function __construct(
        private TodoistService $todoistService
    ) {
    }

    /**
     * Redirect user to Todoist authorization page
     */
    public function redirect(Request $request)
    {
        try {
            if (!$this->todoistService->isOAuthConfigured()) {
                return response()->json([
                    'error' => 'OAuth2 is not properly configured. Please check your configuration.'
                ], 400);
            }

            $state = $request->get('state', null);
            $authorizationUrl = $this->todoistService->getAuthorizationUrl($state);

            // Store state in session for security
            Session::put('todoist_oauth_state', $state);

            return response()->json([
                'authorization_url' => $authorizationUrl,
                'state' => $state
            ]);

        } catch (\Exception $e) {
            Log::error('Todoist OAuth redirect error: ' . $e->getMessage());

            return response()->json([
                'error' => 'Failed to generate authorization URL: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle callback from Todoist after user authorization
     */
    public function callback(Request $request)
    {
        try {
            $code = $request->get('code');
            $state = $request->get('state');
            $error = $request->get('error');

            // Check for authorization errors
            if ($error) {
                Log::warning('Todoist OAuth error: ' . $error);
                return response()->json([
                    'error' => 'Authorization failed: ' . $error
                ], 400);
            }

            // Validate state parameter for security
            $storedState = Session::get('todoist_oauth_state');
            if ($state !== $storedState) {
                Log::warning('Todoist OAuth state mismatch');
                return response()->json([
                    'error' => 'Invalid state parameter'
                ], 400);
            }

            if (!$code) {
                return response()->json([
                    'error' => 'Authorization code is required'
                ], 400);
            }

            // Exchange code for access token
            $tokenData = $this->todoistService->exchangeCodeForToken($code);

            // Clear stored state
            Session::forget('todoist_oauth_state');

            Log::info('Todoist OAuth OAuth successful', [
                'user_id' => $tokenData['user_id'] ?? null,
                'token_type' => $tokenData['token_type'] ?? null
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Successfully authenticated with Todoist',
                'data' => [
                    'access_token' => $tokenData['access_token'] ?? null,
                    'token_type' => $tokenData['token_type'] ?? null,
                    'expires_in' => $tokenData['expires_in'] ?? null,
                    'user_id' => $tokenData['user_id'] ?? null,
                    'scope' => $tokenData['scope'] ?? null
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Todoist OAuth callback error: ' . $e->getMessage());

            return response()->json([
                'error' => 'Failed to complete authorization: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Refresh access token
     */
    public function refresh(Request $request)
    {
        try {
            $refreshToken = $request->get('refresh_token');

            if (!$refreshToken) {
                return response()->json([
                    'error' => 'Refresh token is required'
                ], 400);
            }

            $tokenData = $this->todoistService->refreshToken($refreshToken);

            return response()->json([
                'success' => true,
                'message' => 'Token refreshed successfully',
                'data' => [
                    'access_token' => $tokenData['access_token'] ?? null,
                    'code' => $tokenData['access_token'] ?? null,
                    'expires_in' => $tokenData['expires_in'] ?? null,
                    'scope' => $tokenData['scope'] ?? null
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Todoist OAuth refresh error: ' . $e->getMessage());

            return response()->json([
                'error' => 'Failed to refresh token: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get current OAuth configuration status
     */
    public function status()
    {
        try {
            $isConfigured = $this->todoistService->isOAuthConfigured();
            $hasToken = !empty($this->todoistService->getAccessToken());

            return response()->json([
                'oauth_configured' => $isConfigured,
                'has_access_token' => $hasToken,
                'scopes' => config('todoist.oauth.scopes'),
                'redirect_uri' => config('todoist.oauth.redirect_uri')
            ]);

        } catch (\Exception $e) {
            Log::error('Todoist OAuth status error: ' . $e->getMessage());

            return response()->json([
                'error' => 'Failed to get OAuth status: ' . $e->getMessage()
            ], 500);
        }
    }
}
