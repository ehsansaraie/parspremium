<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Todoist API Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for Todoist REST API v2
    |
    */

    'api_url' => env('TODOIST_API_URL', 'https://api.todoist.com/rest/v2'),

    'token' => env('TODOIST_TOKEN', ''),

    'timeout' => env('TODOIST_TIMEOUT', 15),

    // OAuth2 Configuration
    'oauth' => [
        'client_id' => env('TODOIST_CLIENT_ID'),
        'client_secret' => env('TODOIST_CLIENT_SECRET'),
        'redirect_uri' => env('TODOIST_REDIRECT_URI'),
        'authorization_url' => 'https://todoist.com/oauth/authorize',
        'token_url' => 'https://todoist.com/oauth/access_token',
        'scopes' => env('TODOIST_SCOPES', 'data:read,data:read_write'),
    ],

    'retry_attempts' => env('TODOIST_RETRY_ATTEMPTS', 3),

    'retry_delay' => env('TODOIST_RETRY_DELAY', 1000),

    'rate_limit' => [
        'requests_per_15min' => 1000,
        'request_body_limit' => 1024 * 1024,
        'header_size_limit' => 65 * 1024,
    ],

    'default_headers' => [
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
    ],
];
