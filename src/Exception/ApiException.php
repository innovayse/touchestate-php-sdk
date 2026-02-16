<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Exception;

use Throwable;

/**
 * Exception thrown when API request fails
 *
 * Base class for all API-related errors. Stores the full HTTP response
 * for detailed error analysis.
 *
 * Subclasses:
 * - InvalidRequestException (4xx errors)
 * - RateLimitException (429 errors)
 * - ServerException (5xx errors)
 *
 * Example:
 * ```php
 * try {
 *     $property = $client->properties()->retrieve($id);
 * } catch (ApiException $e) {
 *     // Get HTTP status code
 *     $statusCode = $e->getCode();
 *
 *     // Get error message
 *     $message = $e->getMessage();
 *
 *     // Get full response data
 *     $data = $e->getResponseData();
 *     if ($data) {
 *         Log::error('API error details', $data);
 *     }
 * }
 * ```
 */
class ApiException extends TouchEstateException
{
    /** @var string Raw HTTP response body */
    private string $responseBody;

    /**
     * Create new API exception
     *
     * @param string $message Error message
     * @param int $code HTTP status code
     * @param Throwable|null $previous Previous exception
     * @param string $responseBody Raw HTTP response body
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        string $responseBody = ''
    ) {
        parent::__construct($message, $code, $previous);
        $this->responseBody = $responseBody;
    }

    /**
     * Get raw API response body
     *
     * @return string Raw HTTP response body
     */
    public function getResponseBody(): string
    {
        return $this->responseBody;
    }

    /**
     * Get decoded response body as array
     *
     * Attempts to parse the response body as JSON. Returns null if:
     * - Response body is empty
     * - Response body is not valid JSON
     * - Parsed JSON is not an array
     *
     * @return array<string, mixed>|null Decoded response data or null
     */
    public function getResponseData(): ?array
    {
        if (empty($this->responseBody)) {
            return null;
        }

        try {
            $data = json_decode($this->responseBody, true, 512, JSON_THROW_ON_ERROR);
            return is_array($data) ? $data : null;
        } catch (\JsonException $e) {
            return null;
        }
    }
}
