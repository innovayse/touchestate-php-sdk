<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Util;

/**
 * Request options for API calls
 *
 * Allows customization of API requests with additional headers.
 * Useful for adding custom metadata or debugging information.
 *
 * Example:
 * ```php
 * // Add custom header to single request
 * $options = new RequestOptions(['X-Request-ID' => 'abc123']);
 * $properties = $client->properties()->list(['page' => 1], $options);
 *
 * // Using fluent interface
 * $options = RequestOptions::withHeaders(['X-Custom' => 'value'])
 *     ->setHeader('X-Debug', 'true');
 * ```
 *
 * Note: Required headers (host, x-te-date, authorization) are added
 * automatically by the SDK and cannot be overridden.
 */
class RequestOptions
{
    /** @var array<string, string> Custom HTTP headers */
    private array $headers = [];

    /**
     * Create new request options
     *
     * @param array<string, string> $headers Initial custom headers
     */
    public function __construct(array $headers = [])
    {
        $this->headers = $headers;
    }

    /**
     * Get all custom headers
     *
     * @return array<string, string> Custom headers map
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Set a custom header
     *
     * @param string $name Header name (e.g., 'X-Request-ID')
     * @param string $value Header value
     * @return self Fluent interface
     */
    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Create new instance with custom headers (static factory)
     *
     * @param array<string, string> $headers Custom headers
     * @return self New RequestOptions instance
     */
    public static function withHeaders(array $headers): self
    {
        return new self($headers);
    }
}
