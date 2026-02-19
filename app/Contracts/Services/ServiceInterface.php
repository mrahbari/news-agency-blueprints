<?php

namespace App\Contracts\Services;

/**
 * Base Service Interface
 * Defines the contract for all service implementations
 */
interface ServiceInterface
{
    /**
     * Execute the service operation
     *
     * @param mixed ...$args
     * @return mixed
     */
    public function execute(...$args);
}