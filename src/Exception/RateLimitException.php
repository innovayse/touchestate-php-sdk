<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Exception;

/**
 * Exception thrown when rate limit is exceeded (HTTP 429)
 *
 * Indicates too many requests in a given time period.
 * This is a temporary error - the request should be retried after a delay.
 *
 * Recommended handling:
 * - Implement exponential backoff (1s, 2s, 4s, 8s, ...)
 * - Add jitter to prevent thundering herd
 * - Cache frequently accessed data
 * - Monitor rate limit usage
 *
 * Example with retry logic:
 * ```php
 * $maxRetries = 3;
 * $attempt = 0;
 *
 * while ($attempt < $maxRetries) {
 *     try {
 *         $properties = $client->properties()->list();
 *         break; // Success
 *     } catch (RateLimitException $e) {
 *         $attempt++;
 *         if ($attempt >= $maxRetries) {
 *             throw $e; // Give up
 *         }
 *
 *         // Exponential backoff: 1s, 2s, 4s
 *         $delay = pow(2, $attempt - 1);
 *         Log::info("Rate limited, retrying in {$delay}s...");
 *         sleep($delay);
 *     }
 * }
 * ```
 *
 * Example with queue:
 * ```php
 * try {
 *     $properties = $client->properties()->list();
 * } catch (RateLimitException $e) {
 *     // Defer to background job
 *     FetchPropertiesJob::dispatch()->delay(now()->addSeconds(60));
 * }
 * ```
 */
class RateLimitException extends ApiException
{
}
