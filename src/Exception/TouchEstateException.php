<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Exception;

use Exception;

/**
 * Base exception for TouchEstate SDK
 *
 * All SDK exceptions extend this class, allowing you to catch
 * any SDK-related error with a single catch block.
 *
 * Example:
 * ```php
 * try {
 *     $client->properties()->list();
 * } catch (TouchEstateException $e) {
 *     // Handle any SDK error
 *     Log::error('TouchEstate SDK error: ' . $e->getMessage());
 * }
 * ```
 */
class TouchEstateException extends Exception
{
}
