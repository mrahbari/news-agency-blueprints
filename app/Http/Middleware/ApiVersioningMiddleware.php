<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * API Versioning Middleware
 * Handles API versioning and compatibility
 */
class ApiVersioningMiddleware
{
    /**
     * Handle an incoming request for API versioning
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Extract API version from header or URL
        $version = $this->extractVersion($request);
        
        // Validate the API version
        if (!$this->isValidVersion($version)) {
            return response()->json([
                'error' => 'Unsupported API Version',
                'message' => "The API version '{$version}' is not supported. Please use a supported version.",
                'supported_versions' => $this->getSupportedVersions(),
            ], 400);
        }
        
        // Set the version in the request for later use
        $request->attributes->set('api_version', $version);
        
        // Check for deprecated versions
        if ($this->isDeprecatedVersion($version)) {
            // Add warning header for deprecated versions
            $response = $next($request);
            $response->headers->set('Warning', "299 - \"API version {$version} is deprecated\"");
            
            return $response;
        }
        
        return $next($request);
    }
    
    /**
     * Extract the API version from the request
     *
     * @param \Illuminate\Http\Request $request
     * @return string
     */
    protected function extractVersion(Request $request): string
    {
        // Try to get version from header first
        $version = $request->header('Accept-Version');
        
        if ($version) {
            return trim($version, 'vV');
        }
        
        // Try to get version from URL parameter
        $version = $request->query('version');
        
        if ($version) {
            return trim($version, 'vV');
        }
        
        // Try to get version from URL path (e.g., /api/v1/resource)
        $segments = $request->segments();
        
        foreach ($segments as $segment) {
            if (preg_match('/^v\d+$/', $segment)) {
                return substr($segment, 1); // Remove 'v' prefix
            }
        }
        
        // Default to latest version if none specified
        return $this->getDefaultVersion();
    }
    
    /**
     * Get the default API version
     *
     * @return string
     */
    protected function getDefaultVersion(): string
    {
        return config('api.default_version', '1');
    }
    
    /**
     * Get all supported API versions
     *
     * @return array
     */
    protected function getSupportedVersions(): array
    {
        return config('api.supported_versions', ['1', '2']);
    }
    
    /**
     * Check if the version is valid
     *
     * @param string $version
     * @return bool
     */
    protected function isValidVersion(string $version): bool
    {
        $supportedVersions = $this->getSupportedVersions();
        return in_array($version, $supportedVersions);
    }
    
    /**
     * Check if the version is deprecated
     *
     * @param string $version
     * @return bool
     */
    protected function isDeprecatedVersion(string $version): bool
    {
        $deprecatedVersions = config('api.deprecated_versions', []);
        return in_array($version, $deprecatedVersions);
    }
}