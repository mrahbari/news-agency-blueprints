<?php

namespace App\DTOs;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * Base DTO Class
 * Provides common functionality for all Data Transfer Objects
 */
abstract class BaseDto implements Arrayable, JsonSerializable
{
    /**
     * The data array
     *
     * @var array
     */
    protected array $data = [];
    
    /**
     * Constructor
     *
     * @param array $data
     */
    public function __construct(array $data = [])
    {
        $this->data = $data;
        $this->validate();
    }
    
    /**
     * Validate the DTO data
     *
     * @return void
     */
    protected function validate(): void
    {
        // Override in child classes for specific validation
    }
    
    /**
     * Get a value from the data array
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }
    
    /**
     * Check if a key exists in the data array
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return isset($this->data[$key]);
    }
    
    /**
     * Convert the DTO to an array
     *
     * @return array
     */
    public function toArray(): array
    {
        return $this->data;
    }
    
    /**
     * Convert the DTO to JSON
     *
     * @return string
     */
    public function toJson(): string
    {
        return json_encode($this->jsonSerialize());
    }
    
    /**
     * Specify data which should be serialized to JSON
     *
     * @return array
     */
    #[\ReturnTypeWillChange]
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
    
    /**
     * Magic getter
     *
     * @param string $property
     * @return mixed
     */
    public function __get(string $property)
    {
        return $this->get($property);
    }
    
    /**
     * Magic setter
     *
     * @param string $property
     * @param mixed $value
     * @return void
     */
    public function __set(string $property, $value): void
    {
        $this->data[$property] = $value;
    }
    
    /**
     * Magic isset
     *
     * @param string $property
     * @return bool
     */
    public function __isset(string $property): bool
    {
        return $this->has($property);
    }
}