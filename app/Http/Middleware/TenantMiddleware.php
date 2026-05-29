<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        if (is_null($user)) {
            return response()->json([
                'error' => 'Unauthenticated.'
            ], Response::HTTP_UNAUTHORIZED); // 401
        }

        $tenantId = $user->tenant_id;

        if (is_null($tenantId) || trim($tenantId) === '') {
            return response()->json([
                'error' => 'Access Denied: User has no valid tenant association.'
            ], Response::HTTP_FORBIDDEN); // 403
        }
        TenantContext::setTenantId($tenantId);

        return $next($request);
    }
}
