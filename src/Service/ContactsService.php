<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Service;

/**
 * Contacts API service
 *
 * Provides methods for interacting with the Contacts API.
 *
 * Usage:
 * ```php
 * // List contacts with pagination
 * $contacts = $client->contacts()->list([
 *     'page' => 1,
 *     'pageSize' => 50,
 * ]);
 *
 * // Get single contact
 * $contact = $client->contacts()->retrieve('contact_123');
 * ```
 */
class ContactsService extends AbstractService
{
    /**
     * List contacts with pagination
     *
     * Returns a paginated list of contacts visible to your organization.
     *
     * Query parameters:
     * - page: Page number (default: 1)
     * - pageSize: Items per page (default: 10, max: 100)
     *
     * Response structure:
     * ```php
     * [
     *     'items' => [...],        // Array of contact objects
     *     'pageNumber' => 1,       // Current page
     *     'pageSize' => 50,        // Items per page
     *     'totalCount' => 500,     // Total items
     *     'totalPages' => 10,      // Total pages
     *     'hasNextPage' => true,   // Has more pages
     *     'hasPreviousPage' => false,
     * ]
     * ```
     *
     * @param array<string, mixed> $params Query parameters for pagination and filtering
     * @return array<string, mixed> Paginated contacts response with items and metadata
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\InvalidRequestException For invalid parameters (4xx)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function list(array $params = []): array
    {
        return $this->get('/api/external/contacts', $params);
    }

    /**
     * Retrieve a single contact by ID
     *
     * Returns detailed information about a specific contact.
     *
     * @param string $id Contact ID (UUID format)
     * @return array<string, mixed> Contact details including all fields and relationships
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\InvalidRequestException If contact not found (404)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function retrieve(string $id): array
    {
        return $this->get('/api/external/contacts/' . $id);
    }
}
