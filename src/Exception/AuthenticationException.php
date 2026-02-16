<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Exception;

/**
 * Exception thrown when authentication fails (HTTP 401)
 *
 * Common causes:
 * - Invalid public or secret key
 * - Expired access key
 * - Signature mismatch (clock skew, incorrect implementation)
 * - Inactive access key
 *
 * Actions to take:
 * - Verify your access keys are correct
 * - Check that keys haven't expired
 * - Ensure server time is synchronized (for signature calculation)
 * - Check access key status in dashboard
 *
 * Example:
 * ```php
 * try {
 *     $client->properties()->list();
 * } catch (AuthenticationException $e) {
 *     Log::error('Authentication failed: ' . $e->getMessage());
 *     // Notify admin to check access keys
 * }
 * ```
 */
class AuthenticationException extends TouchEstateException
{
}
