<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;

/**
 * Base test case for TouchEstate SDK tests
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * Create a mock HTTP response
     *
     * @param int $status HTTP status code
     * @param array<string, mixed> $data Response data
     * @param array<string, array<string>> $headers Response headers
     * @return array{status: int, headers: array, body: string}
     */
    protected function mockResponse(int $status = 200, array $data = [], array $headers = []): array
    {
        return [
            'status' => $status,
            'headers' => $headers,
            'body' => json_encode($data),
        ];
    }

    /**
     * Create a mock error response
     *
     * @param int $status HTTP status code
     * @param string $message Error message
     * @return array{status: int, headers: array, body: string}
     */
    protected function mockErrorResponse(int $status, string $message): array
    {
        return $this->mockResponse($status, [
            'message' => $message,
        ]);
    }
}
