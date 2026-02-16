<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\HttpClient;

/**
 * Interface for HTTP clients
 *
 * Defines the contract for making HTTP requests.
 * The default implementation is GuzzleClient.
 *
 * Custom implementations can be provided to TouchEstateClient via config:
 * ```php
 * $client = new TouchEstateClient([
 *     'public_key' => 'pk_test_123',
 *     'secret_key' => 'sk_test_secret',
 *     'http_client' => new CustomHttpClient(), // Must implement ClientInterface
 * ]);
 * ```
 *
 * Requirements:
 * - MUST return response for all HTTP status codes (2xx, 4xx, 5xx)
 * - MUST NOT throw exceptions for HTTP errors (handled by ApiRequestor)
 * - SHOULD throw TouchEstateException for network/transport errors
 */
interface ClientInterface
{
    /**
     * Send HTTP request
     *
     * @param string $method HTTP method
     * @param string $uri Request URI
     * @param array<string, mixed> $options Request options (headers, body, query, etc.)
     * @return array{status: int, headers: array<string, array<string>>, body: string} Response
     * @throws \TouchEstate\Sdk\Exception\TouchEstateException
     */
    public function request(string $method, string $uri, array $options = []): array;
}
