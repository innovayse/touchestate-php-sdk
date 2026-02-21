<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Service;

/**
 * Workspace API service
 *
 * Provides methods for interacting with the Workspace API.
 *
 * Usage:
 * ```php
 * // Get current workspace information
 * $workspace = $client->workspace()->retrieve();
 * ```
 */
class WorkspaceService extends AbstractService
{
    /**
     * Get current workspace information
     *
     * Returns information about the workspace associated with the API key.
     * Workspace is determined from the authenticated access key.
     *
     * Response structure:
     * ```php
     * [
     *     'id' => 'uuid-string',
     *     'name' => 'My Real Estate Agency',
     *     'slug' => 'my-agency',
     *     'logoUrl' => 'https://...',
     *     'description' => 'About our agency...',
     *     'timezone' => 'UTC',
     *     'defaultCommissionPercent' => 5.0,
     *     'isActive' => true,
     *     'createdAt' => '2024-01-01T00:00:00Z',
     * ]
     * ```
     *
     * @return array<string, mixed> Workspace information including name, settings, and status
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\InvalidRequestException If workspace not found (404)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function retrieve(): array
    {
        return $this->get('/api/external/workspace');
    }

    /**
     * Get current workspace information (alias for retrieve)
     *
     * @return array<string, mixed> Workspace information
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\InvalidRequestException If workspace not found (404)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function info(): array
    {
        return $this->retrieve();
    }
}
