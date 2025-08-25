<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class AuthGuard
{
    public function handle($request, Closure $next, $guard)
    {
        Auth::shouldUse($guard);

        if (!Auth::check()) {
            return response()->apiResult(
                messages: [__('messages.unauthorized')],
                statusCode: 401
            );
        }

        return $next($request);
    }
}
