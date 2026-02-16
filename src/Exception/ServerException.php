<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Exception;

/**
 * Exception thrown for server errors (5xx)
 *
 * Indicates server-side errors that are not the client's fault.
 * These are usually temporary issues with the API server.
 *
 * Common HTTP status codes:
 * - 500 Internal Server Error: Unexpected error on server
 * - 502 Bad Gateway: Upstream server error
 * - 503 Service Unavailable: Server temporarily unavailable (maintenance, overload)
 * - 504 Gateway Timeout: Upstream server didn't respond in time
 *
 * Actions to take:
 * - Retry with exponential backoff
 * - Alert monitoring system
 * - Log full error details for debugging
 * - Use circuit breaker pattern to prevent cascading failures
 *
 * Example with retry:
 * ```php
 * function retryableRequest(callable $request, int $maxRetries = 3): mixed
 * {
 *     for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
 *         try {
 *             return $request();
 *         } catch (ServerException $e) {
 *             if ($attempt === $maxRetries) {
 *                 // Log and alert
 *                 Log::error('Server error after retries', [
 *                     'attempt' => $attempt,
 *                     'error' => $e->getMessage(),
 *                     'response' => $e->getResponseData(),
 *                 ]);
 *                 throw $e;
 *             }
 *
 *             // Exponential backoff with jitter
 *             $delay = pow(2, $attempt - 1) + rand(0, 1000) / 1000;
 *             sleep($delay);
 *         }
 *     }
 * }
 *
 * // Usage
 * $properties = retryableRequest(fn() => $client->properties()->list());
 * ```
 *
 * Example with circuit breaker:
 * ```php
 * if (Cache::get('touchestate_circuit_breaker', false)) {
 *     // Circuit open - don't make request
 *     throw new \Exception('Circuit breaker open');
 * }
 *
 * try {
 *     $properties = $client->properties()->list();
 *     Cache::forget('touchestate_failures');
 * } catch (ServerException $e) {
 *     $failures = Cache::increment('touchestate_failures');
 *     if ($failures >= 5) {
 *         // Open circuit breaker for 5 minutes
 *         Cache::put('touchestate_circuit_breaker', true, 300);
 *     }
 *     throw $e;
 * }
 * ```
 */
class ServerException extends ApiException
{
}
