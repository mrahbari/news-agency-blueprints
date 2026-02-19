<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Spatie\Multitenancy\Models\Tenant;
use Illuminate\Support\Str;

/**
 * Tenant Database Manager
 * Handles database switching and management for multi-tenancy
 */
class TenantDatabaseManager
{
    /**
     * Switch to the specified tenant's database
     *
     * @param \Spatie\Multitenancy\Models\Tenant $tenant
     * @return bool
     */
    public function switchToTenantDatabase(Tenant $tenant): bool
    {
        if (!$tenant->database) {
            \Log::error('Tenant does not have a database assigned', [
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
            ]);
            
            return false;
        }
        
        // Update the database connection configuration
        Config::set('database.connections.tenant.database', $tenant->database);
        
        // Reconnect to the tenant database
        DB::purge('tenant');
        DB::reconnect('tenant');
        
        // Set the default connection to tenant
        DB::setDefaultConnection('tenant');
        
        \Log::debug('Switched to tenant database', [
            'tenant_id' => $tenant->id,
            'database' => $tenant->database,
        ]);
        
        return true;
    }
    
    /**
     * Switch back to the central database
     *
     * @return void
     */
    public function switchToCentralDatabase(): void
    {
        DB::setDefaultConnection('mysql');
        DB::purge('tenant');
        
        \Log::debug('Switched back to central database');
    }
    
    /**
     * Create a database for the tenant
     *
     * @param \Spatie\Multitenancy\Models\Tenant $tenant
     * @return bool
     */
    public function createTenantDatabase(Tenant $tenant): bool
    {
        try {
            // Generate a unique database name for the tenant
            $databaseName = 'tenant_' . $tenant->uuid;
            $databaseName = Str::replace('-', '_', $databaseName);
            
            // Create the database
            DB::statement("CREATE DATABASE IF NOT EXISTS `{$databaseName}`");
            
            // Update the tenant record with the database name
            $tenant->update(['database' => $databaseName]);
            
            // Run migrations for the tenant
            $this->runTenantMigrations($tenant);
            
            \Log::info('Tenant database created', [
                'tenant_id' => $tenant->id,
                'database_name' => $databaseName,
            ]);
            
            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to create tenant database: ' . $e->getMessage(), [
                'tenant_id' => $tenant->id,
                'exception' => $e,
            ]);
            
            return false;
        }
    }
    
    /**
     * Run migrations for the tenant
     *
     * @param \Spatie\Multitenancy\Models\Tenant $tenant
     * @return void
     */
    public function runTenantMigrations(Tenant $tenant): void
    {
        // Temporarily switch to tenant database
        $originalConnection = DB::getDefaultConnection();
        
        if ($this->switchToTenantDatabase($tenant)) {
            // Run tenant-specific migrations
            \Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => database_path('migrations/tenant'),
                '--force' => true, // Required for production
            ]);
            
            // Switch back to original connection
            DB::setDefaultConnection($originalConnection);
        }
    }
    
    /**
     * Drop the tenant's database
     *
     * @param \Spatie\Multitenancy\Models\Tenant $tenant
     * @return bool
     */
    public function dropTenantDatabase(Tenant $tenant): bool
    {
        try {
            if (!$tenant->database) {
                return true; // Nothing to drop
            }
            
            // Drop the database
            DB::statement("DROP DATABASE IF EXISTS `{$tenant->database}`");
            
            \Log::info('Tenant database dropped', [
                'tenant_id' => $tenant->id,
                'database_name' => $tenant->database,
            ]);
            
            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to drop tenant database: ' . $e->getMessage(), [
                'tenant_id' => $tenant->id,
                'exception' => $e,
            ]);
            
            return false;
        }
    }
    
    /**
     * Check if tenant database exists
     *
     * @param \Spatie\Multitenancy\Models\Tenant $tenant
     * @return bool
     */
    public function tenantDatabaseExists(Tenant $tenant): bool
    {
        if (!$tenant->database) {
            return false;
        }
        
        try {
            $databases = DB::select("SHOW DATABASES LIKE '{$tenant->database}'");
            return count($databases) > 0;
        } catch (\Exception $e) {
            \Log::error('Error checking if tenant database exists: ' . $e->getMessage(), [
                'tenant_id' => $tenant->id,
                'exception' => $e,
            ]);
            
            return false;
        }
    }
    
    /**
     * Get tenant database statistics
     *
     * @param \Spatie\Multitenancy\Models\Tenant $tenant
     * @return array
     */
    public function getTenantDatabaseStats(Tenant $tenant): array
    {
        if (!$this->tenantDatabaseExists($tenant)) {
            return [];
        }
        
        // Temporarily switch to tenant database
        $originalConnection = DB::getDefaultConnection();
        $stats = [];
        
        if ($this->switchToTenantDatabase($tenant)) {
            // Get table sizes
            $tableSizes = DB::select("
                SELECT 
                    table_name AS 'Table',
                    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
                FROM information_schema.tables
                WHERE table_schema = ?
                ORDER BY (data_length + index_length) DESC
            ", [$tenant->database]);
            
            // Count records in key tables
            $recordCounts = [
                'users' => DB::table('users')->count(),
                'articles' => DB::table('articles')->count(),
                'categories' => DB::table('categories')->count(),
                'tags' => DB::table('tags')->count(),
                'subscriptions' => DB::table('subscriptions')->count(),
            ];
            
            $stats = [
                'table_sizes' => $tableSizes,
                'record_counts' => $recordCounts,
            ];
            
            // Switch back to original connection
            DB::setDefaultConnection($originalConnection);
        }
        
        return $stats;
    }
}