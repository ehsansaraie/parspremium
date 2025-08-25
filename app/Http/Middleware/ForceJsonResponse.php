<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Force UTF-8 encoding for all responses
        $response->headers->set('Content-Type', 'application/json; charset=UTF-8');

        return $response;
    }
}
