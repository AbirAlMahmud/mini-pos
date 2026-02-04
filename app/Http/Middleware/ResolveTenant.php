<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = $request->header('X-Tenant-ID');

        if (!$tenantId) {
            return response()->json([
                'message' => 'X-Tenant-ID header is required.'
            ], 400);
        }

        $tenant = Tenant::find($tenantId);

        if (!$tenant) {
            return response()->json([
                'message' => 'Invalid tenant.'
            ], 404);
        }

        // ✅ Store tenant in container (optional but useful)
        app()->instance('tenant', $tenant);

        // ✅ STORE TENANT ON THE REQUEST (THIS IS THE MISSING PIECE)
        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }
}
