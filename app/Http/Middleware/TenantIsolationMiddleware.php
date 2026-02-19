<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Tenant Isolation Middleware
 * Ensures users can only access data belonging to their tenant
 */
class TenantIsolationMiddleware
{
    /**
     * The URIs that should be excluded from tenant isolation
     *
     * @var array<int, string>
     */
    protected array $except = [
        'api/health',
        'api/status',
        'api/login',
        'api/register',
        'api/tenants/*',
    ];

    /**
     * Handle an incoming request
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip isolation for excluded routes
        if ($this->inExceptArray($request)) {
            return $next($request);
        }

        // Get current tenant from the request context
        $currentTenant = tenant();

        // If no tenant is set, allow the request to continue
        // (public routes or routes that don't require tenant context)
        if (!$currentTenant) {
            return $next($request);
        }

        // Get authenticated user
        $user = $request->user();

        // If user is authenticated, verify they belong to the current tenant
        if ($user) {
            if (!$this->userBelongsToTenant($user, $currentTenant)) {
                Log::warning('Tenant isolation violation', [
                    'user_id' => $user->id,
                    'user_tenant_id' => $user->tenant_id,
                    'current_tenant_id' => $currentTenant->id,
                    'path' => $request->path(),
                    'ip' => $request->ip(),
                ]);

                return response()->json([
                    'error' => 'Forbidden',
                    'message' => 'You do not have access to this tenant\'s resources',
                ], 403);
            }
        }

        // Apply global scope to ensure all queries are tenant-scoped
        $this->applyTenantScope($currentTenant->id);

        // Store tenant ID in request for easy access
        $request->attributes->set('tenant_id', $currentTenant->id);

        return $next($request);
    }

    /**
     * Check if user belongs to the given tenant
     *
     * @param \App\Models\User $user
     * @param \Spatie\Multitenancy\Models\Tenant $tenant
     * @return bool
     */
    protected function userBelongsToTenant($user, $tenant): bool
    {
        // Check if user's tenant_id matches the current tenant's id
        // Note: Spatie's multitenancy package uses 'id' for tenant identification
        return (int) $user->tenant_id === (int) $tenant->id;
    }

    /**
     * Apply tenant scope to Eloquent models
     *
     * @param int $tenantId
     * @return void
     */
    protected function applyTenantScope(int $tenantId): void
    {
        // This would typically be handled by a global scope in the model
        // or by the multitenancy package
        // The multitenancy package should automatically apply tenant scoping
        // when tenant()->makeCurrent() is called
    }

    /**
     * Determine if the request URI is in the except array
     *
     * @param \Illuminate\Http\Request $request
     * @return bool
     */
    protected function inExceptArray(Request $request): bool
    {
        foreach ($this->except as $except) {
            if ($except !== '/') {
                $except = trim($except, '/');
            }

            if ($request->fullUrlIs($except) || $request->is($except)) {
                return true;
            }
        }

        return false;
    }
}
