<?php

namespace App\Contracts;

/**
 * Base Repository Interface
 * Defines the contract for all repository implementations
 */
interface RepositoryInterface
{
    /**
     * Find a record by ID
     *
     * @param int $id
     * @return mixed
     */
    public function findById(int $id);

    /**
     * Get all records
     *
     * @param array $columns
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function all(array $columns = ['*']);

    /**
     * Create a new record
     *
     * @param array $data
     * @return mixed
     */
    public function create(array $data);

    /**
     * Update an existing record
     *
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function update(int $id, array $data);

    /**
     * Delete a record
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id);

    /**
     * Get paginated results
     *
     * @param int $perPage
     * @param array $columns
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function paginate(int $perPage = 15, array $columns = ['*']);
}