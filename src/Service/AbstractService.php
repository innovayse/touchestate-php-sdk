<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Service;

use TouchEstate\Sdk\ApiRequestor;

/**
 * Base service class
 *
 * Provides convenient wrapper methods for HTTP verbs.
 * All child services inherit these methods for making API requests.
 */
abstract class AbstractService
{
    protected ApiRequestor $requestor;

    /**
     * Create new service
     *
     * @param ApiRequestor $requestor API requestor for making signed requests
     */
    public function __construct(ApiRequestor $requestor)
    {
        $this->requestor = $requestor;
    }

    /**
     * Send GET request
     *
     * @param string $path API endpoint path
     * @param array<string, mixed> $params Query parameters
     * @return array<string, mixed> Response data
     */
    protected function get(string $path, array $params = []): array
    {
        return $this->requestor->request('GET', $path, $params);
    }

    /**
     * Send POST request
     *
     * @param string $path API endpoint path
     * @param array<string, mixed> $params Request body data
     * @return array<string, mixed> Response data
     */
    protected function post(string $path, array $params = []): array
    {
        return $this->requestor->request('POST', $path, $params);
    }

    /**
     * Send PUT request
     *
     * @param string $path API endpoint path
     * @param array<string, mixed> $params Request body data
     * @return array<string, mixed> Response data
     */
    protected function put(string $path, array $params = []): array
    {
        return $this->requestor->request('PUT', $path, $params);
    }

    /**
     * Send DELETE request
     *
     * @param string $path API endpoint path
     * @param array<string, mixed> $params Query parameters
     * @return array<string, mixed> Response data
     */
    protected function delete(string $path, array $params = []): array
    {
        return $this->requestor->request('DELETE', $path, $params);
    }
}
