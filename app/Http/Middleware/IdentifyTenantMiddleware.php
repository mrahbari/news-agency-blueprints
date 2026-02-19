<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Database\TenantDatabaseManagers\PostgreSQL;
use Spatie\Multitenancy\Models\Tenant;
use Spatie\Multitenancy\Concerns\UsesMultitenancyConfig;

/**
 * Tenant Identification Middleware
 * Identifies the tenant from the request and sets up the context
 */
class IdentifyTenantMiddleware
{
    use UsesMultitenancyConfig;
    
    /**
     * Handle an incoming request to identify the tenant
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            // Try to identify tenant by domain first
            $tenant = $this->identifyTenantByDomain($request);
            
            // If not found by domain, try by header
            if (!$tenant) {
                $tenant = $this->identifyTenantByHeader($request);
            }
            
            // If still not found, try by subdomain
            if (!$tenant) {
                $tenant = $this->identifyTenantBySubdomain($request);
            }
            
            if ($tenant) {
                // Switch to the identified tenant
                $tenant->makeCurrent();
                
                // Log tenant identification for debugging
                \Log::debug('Tenant identified', [
                    'tenant_id' => $tenant->id,
                    'tenant_name' => $tenant->name,
                    'identified_by' => $this->getIdentificationMethod($request),
                ]);
            } else {
                // No tenant identified - could be a public route or error
                \Log::warning('No tenant identified for request', [
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'ip' => $request->ip(),
                ]);
                
                // For public routes, we might want to continue
                // For tenant-required routes, we should return an error
                if ($this->requiresTenant($request)) {
                    return response()->json([
                        'error' => 'Tenant not found',
                        'message' => 'Unable to identify the tenant for this request'
                    ], 400);
                }
            }
            
            return $next($request);
        } catch (\Exception $e) {
            \Log::error('Error in tenant identification middleware: ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all(),
            ]);
            
            return response()->json([
                'error' => 'Tenant identification failed',
                'message' => 'There was an error identifying the tenant'
            ], 500);
        }
    }
    
    /**
     * Identify tenant by domain
     *
     * @param \Illuminate\Http\Request $request
     * @return \Spatie\Multitenancy\Models\Tenant|null
     */
    private function identifyTenantByDomain(Request $request): ?Tenant
    {
        $host = $request->getHost();
        
        return Tenant::where('domain', $host)->first();
    }
    
    /**
     * Identify tenant by header
     *
     * @param \Illuminate\Http\Request $request
     * @return \Spatie\Multitenancy\Models\Tenant|null
     */
    private function identifyTenantByHeader(Request $request): ?Tenant
    {
        $tenantKey = $request->header('X-Tenant-Key');
        
        if (!$tenantKey) {
            return null;
        }
        
        return Tenant::where('uuid', $tenantKey)->first();
    }
    
    /**
     * Identify tenant by subdomain
     *
     * @param \Illuminate\Http\Request $request
     * @return \Spatie\Multitenancy\Models\Tenant|null
     */
    private function identifyTenantBySubdomain(Request $request): ?Tenant
    {
        $host = $request->getHost();
        $parts = explode('.', $host);
        
        if (count($parts) < 3) {
            // Not a subdomain request (e.g., localhost, example.com)
            return null;
        }
        
        $subdomain = $parts[0];
        
        return Tenant::where('domain', 'LIKE', "{$subdomain}.%")->first();
    }
    
    /**
     * Determine the identification method used
     *
     * @param \Illuminate\Http\Request $request
     * @return string
     */
    private function getIdentificationMethod(Request $request): string
    {
        if ($request->getHost()) {
            $host = $request->getHost();
            $parts = explode('.', $host);
            
            if (count($parts) >= 3) {
                return 'subdomain';
            }
            
            return 'domain';
        }
        
        if ($request->header('X-Tenant-Key')) {
            return 'header';
        }
        
        return 'unknown';
    }
    
    /**
     * Determine if the request requires a tenant
     *
     * @param \Illuminate\Http\Request $request
     * @return bool
     */
    private function requiresTenant(Request $request): bool
    {
        // Define routes that don't require a tenant
        $publicRoutes = [
            'api/health',
            'api/status',
            'api/register',
            'api/login',
            'api/tenants/create',
        ];
        
        foreach ($publicRoutes as $route) {
            if ($request->is($route)) {
                return false;
            }
        }
        
        // Assume all API routes require a tenant except explicitly public ones
        return $request->is('api/*');
    }
}