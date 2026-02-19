<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Multi-tenancy strategy
    |--------------------------------------------------------------------------
    */

    'tenant_finder' => null,

    /*
    |--------------------------------------------------------------------------
    | The database name to use for the tenant database
    |--------------------------------------------------------------------------
    */

    'tenant_database_name' => env('TENANT_DATABASE_NAME', 'tenant'),

    /*
    |--------------------------------------------------------------------------
    | Tenant database name prefix
    |--------------------------------------------------------------------------
    */

    'tenant_database_name_prefix' => env('TENANT_DATABASE_NAME_PREFIX', 'news_agency_tenant_'),

    /*
    |--------------------------------------------------------------------------
    | Switch tenant database on the fly
    |--------------------------------------------------------------------------
    */

    'switch_tenant_database_on_the_fly' => false,

    /*
    |--------------------------------------------------------------------------
    | Queue tenant awareness
    |--------------------------------------------------------------------------
    */

    'queue_tenant_awareness' => false,

    /*
    |--------------------------------------------------------------------------
    | Event tenant awareness
    |--------------------------------------------------------------------------
    */

    'event_tenant_awareness' => false,

    /*
    |--------------------------------------------------------------------------
    | Cache tenant awareness
    |--------------------------------------------------------------------------
    */

    'cache_tenant_awareness' => false,

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    */

    'features' => [
        // \Spatie\Multitenancy\Features\TenantConfig::class,
        // \Spatie\Multitenancy\Features\TenantCache::class,
        // \Spatie\Multitenancy\Features\TelescopeTags::class,
        // \Spatie\Multitenancy\Features\TenantRedirect::class,
    ],

];
