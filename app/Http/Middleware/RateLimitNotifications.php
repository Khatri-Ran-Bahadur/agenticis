<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class RateLimitNotifications
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = TenantContext::getTenantId();
        $user = $request->user();

        if (!$tenantId || !$user) {
            return $next($request);
        }

        // Securely identify rate limit key using the authenticated user's ID
        $rateLimitKey = "tenant:{$tenantId}:user:{$user->id}:notifications";

        if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
            return response()->json([
                'error' => 'Rate limit exceeded. Maximum of 10 notifications per user per hour.'
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        return $next($request);
    }
}
