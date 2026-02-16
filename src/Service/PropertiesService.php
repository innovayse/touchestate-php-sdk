<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Service;

/**
 * Properties API service
 *
 * Provides methods for interacting with the Properties API.
 *
 * Usage:
 * ```php
 * // List properties with pagination
 * $properties = $client->properties()->list([
 *     'page' => 1,
 *     'pageSize' => 20,
 * ]);
 *
 * // Get single property
 * $property = $client->properties()->retrieve('prop_123');
 * ```
 */
class PropertiesService extends AbstractService
{
    /**
     * List properties with pagination
     *
     * Returns a paginated list of properties visible to your organization.
     *
     * Query parameters:
     * - page: Page number (default: 1)
     * - pageSize: Items per page (default: 10, max: 100)
     *
     * Response structure:
     * ```php
     * [
     *     'items' => [...],        // Array of property objects
     *     'pageNumber' => 1,       // Current page
     *     'pageSize' => 20,        // Items per page
     *     'totalCount' => 150,     // Total items
     *     'totalPages' => 8,       // Total pages
     *     'hasNextPage' => true,   // Has more pages
     *     'hasPreviousPage' => false,
     * ]
     * ```
     *
     * @param array<string, mixed> $params Query parameters for pagination and filtering
     * @return array<string, mixed> Paginated properties response with items and metadata
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\InvalidRequestException For invalid parameters (4xx)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function list(array $params = []): array
    {
        return $this->get('/api/external/properties', $params);
    }

    /**
     * Retrieve a single property by slug
     *
     * Returns detailed information about a specific property by its URL-friendly slug.
     *
     * @param string $slug Property slug (e.g., 'modern-villa-yerevan-123')
     * @return array<string, mixed> Property details including all fields
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\InvalidRequestException If property not found (404)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function retrieve(string $slug): array
    {
        return $this->get('/api/external/properties/' . $slug);
    }

    /**
     * Get platform statistics
     *
     * Returns aggregate statistics for your organization including:
     * - Total properties listed
     * - Organization metrics
     * - Performance indicators
     *
     * Response structure:
     * ```php
     * [
     *     'propertiesListed' => 127,
     *     'happyClients' => 45,
     *     'citiesCovered' => 12,
     *     'satisfactionRate' => 98,
     * ]
     * ```
     *
     * @return array<string, mixed> Platform statistics with counts and metrics
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function stats(): array
    {
        return $this->get('/api/external/properties/stats');
    }

    /**
     * Get similar properties
     *
     * Returns properties similar to the specified property using intelligent matching algorithm.
     * Uses weighted scoring based on:
     * - PropertyType (25%)
     * - TransactionType (20%)
     * - Location (15%)
     * - Price (15%)
     * - Size (10%)
     * - Rooms (10%)
     * - Amenities (5%)
     *
     * @param string $slug Property slug to find similar properties for (e.g., 'villa-yerevan-123')
     * @param int $limit Maximum number of similar properties to return (default: 6, max: 20)
     * @return array<int, array<string, mixed>> Array of similar property objects sorted by similarity score
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\InvalidRequestException If property not found (404)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function similar(string $slug, int $limit = 6): array
    {
        return $this->get('/api/external/properties/' . $slug . '/similar', [
            'limit' => $limit,
        ]);
    }
}
