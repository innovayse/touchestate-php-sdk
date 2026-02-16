<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Exception;

/**
 * Exception thrown for invalid request (4xx errors)
 *
 * Indicates client-side errors that can be fixed by correcting the request.
 *
 * Common HTTP status codes:
 * - 400 Bad Request: Invalid parameters or malformed request
 * - 403 Forbidden: Permission denied (valid credentials, insufficient permissions)
 * - 404 Not Found: Resource doesn't exist
 * - 422 Unprocessable Entity: Validation failed
 *
 * Actions to take:
 * - Validate request parameters before sending
 * - Check resource exists before accessing
 * - Verify permissions for the operation
 * - Review validation errors in response body
 *
 * Example:
 * ```php
 * try {
 *     $property = $client->properties()->retrieve('invalid-id');
 * } catch (InvalidRequestException $e) {
 *     if ($e->getCode() === 404) {
 *         // Resource not found
 *         return response()->json(['error' => 'Property not found'], 404);
 *     }
 *
 *     // Log validation errors
 *     $errors = $e->getResponseData();
 *     Log::warning('Invalid request', ['errors' => $errors]);
 * }
 * ```
 */
class InvalidRequestException extends ApiException
{
}
