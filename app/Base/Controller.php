<?php

declare(strict_types=1);

namespace App\Base;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Base Controller Class
 * Provides common functionality for all API controllers
 */
abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Default success status code.
     *
     * @var int
     */
    protected int $successStatusCode = 200;

    /**
     * Default error status code.
     *
     * @var int
     */
    protected int $errorStatusCode = 400;

    /**
     * Return a success JSON response.
     *
     * @param mixed $data
     * @param string|null $message
     * @param int|null $statusCode
     * @param array $headers
     * @return \Illuminate\Http\JsonResponse
     */
    protected function success(
        mixed $data = null,
        ?string $message = null,
        ?int $statusCode = null,
        array $headers = []
    ): JsonResponse {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        // Remove null message
        if ($message === null) {
            unset($response['message']);
        }

        // Handle JsonResource
        if ($data instanceof JsonResource) {
            return $data->toResponse(
                request()->merge(['success' => true, 'message' => $message])
            )->setStatusCode($statusCode ?? $this->successStatusCode);
        }

        // Handle resource collections
        if ($data instanceof \Illuminate\Resources\Json\ResourceCollection) {
            return $data->toResponse(
                request()->merge(['success' => true, 'message' => $message])
            )->setStatusCode($statusCode ?? $this->successStatusCode);
        }

        return response()->json($response, $statusCode ?? $this->successStatusCode, $headers);
    }

    /**
     * Return an error JSON response.
     *
     * @param string $message
     * @param int|null $statusCode
     * @param mixed $errors
     * @param array $headers
     * @return \Illuminate\Http\JsonResponse
     */
    protected function error(
        string $message,
        ?int $statusCode = null,
        mixed $errors = null,
        array $headers = []
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $statusCode ?? $this->errorStatusCode, $headers);
    }

    /**
     * Return a validation error response.
     *
     * @param \Illuminate\Contracts\Support\MessageBag|array $errors
     * @param string|null $message
     * @return \Illuminate\Http\JsonResponse
     */
    protected function validationError(
        $errors,
        ?string $message = 'Validation failed'
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors instanceof \Illuminate\Contracts\Support\MessageBag
                ? $errors->toArray()
                : $errors,
        ], 422);
    }

    /**
     * Return a not found response.
     *
     * @param string|null $message
     * @return \Illuminate\Http\JsonResponse
     */
    protected function notFound(?string $message = 'Resource not found'): JsonResponse
    {
        return $this->error($message, 404);
    }

    /**
     * Return a forbidden response.
     *
     * @param string|null $message
     * @return \Illuminate\Http\JsonResponse
     */
    protected function forbidden(?string $message = 'Forbidden'): JsonResponse
    {
        return $this->error($message, 403);
    }

    /**
     * Return an unauthorized response.
     *
     * @param string|null $message
     * @return \Illuminate\Http\JsonResponse
     */
    protected function unauthorized(?string $message = 'Unauthorized'): JsonResponse
    {
        return $this->error($message, 401);
    }

    /**
     * Get the authenticated user.
     *
     * @return \App\Models\User|null
     */
    protected function user(): ?\App\Models\User
    {
        return request()->user();
    }

    /**
     * Get the tenant ID from the authenticated user.
     *
     * @return int
     * @throws \RuntimeException
     */
    protected function tenantId(): int
    {
        $user = $this->user();

        if (!$user || !$user->tenant_id) {
            throw new \RuntimeException('Tenant ID not found. Ensure tenant middleware is applied.');
        }

        return $user->tenant_id;
    }
}
