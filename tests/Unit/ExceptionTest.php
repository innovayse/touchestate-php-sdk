<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use TouchEstate\Sdk\Exception\ApiException;
use TouchEstate\Sdk\Exception\AuthenticationException;
use TouchEstate\Sdk\Exception\InvalidRequestException;
use TouchEstate\Sdk\Exception\RateLimitException;
use TouchEstate\Sdk\Exception\ServerException;
use TouchEstate\Sdk\Exception\TouchEstateException;
use TouchEstate\Sdk\Tests\TestCase;

class ExceptionTest extends TestCase
{
    public function test_touchestate_exception_extends_exception(): void
    {
        $exception = new TouchEstateException('Test message');

        $this->assertInstanceOf(\Exception::class, $exception);
        $this->assertSame('Test message', $exception->getMessage());
    }

    public function test_authentication_exception_extends_touchestate_exception(): void
    {
        $exception = new AuthenticationException('Auth failed', 401);

        $this->assertInstanceOf(TouchEstateException::class, $exception);
        $this->assertSame('Auth failed', $exception->getMessage());
        $this->assertSame(401, $exception->getCode());
    }

    public function test_api_exception_stores_response_body(): void
    {
        $responseBody = '{"error": "Not found"}';
        $exception = new ApiException('API Error', 404, null, $responseBody);

        $this->assertSame($responseBody, $exception->getResponseBody());
    }

    public function test_api_exception_decodes_json_response(): void
    {
        $responseBody = '{"error": "Not found", "code": "RESOURCE_NOT_FOUND"}';
        $exception = new ApiException('API Error', 404, null, $responseBody);

        $data = $exception->getResponseData();

        $this->assertIsArray($data);
        $this->assertSame('Not found', $data['error']);
        $this->assertSame('RESOURCE_NOT_FOUND', $data['code']);
    }

    public function test_api_exception_returns_null_for_invalid_json(): void
    {
        $exception = new ApiException('API Error', 404, null, 'Not valid JSON');

        $data = $exception->getResponseData();

        $this->assertNull($data);
    }

    public function test_api_exception_returns_null_for_empty_body(): void
    {
        $exception = new ApiException('API Error', 404, null, '');

        $data = $exception->getResponseData();

        $this->assertNull($data);
    }

    public function test_invalid_request_exception_extends_api_exception(): void
    {
        $exception = new InvalidRequestException('Bad request', 400);

        $this->assertInstanceOf(ApiException::class, $exception);
        $this->assertInstanceOf(TouchEstateException::class, $exception);
    }

    public function test_rate_limit_exception_extends_api_exception(): void
    {
        $exception = new RateLimitException('Too many requests', 429);

        $this->assertInstanceOf(ApiException::class, $exception);
        $this->assertInstanceOf(TouchEstateException::class, $exception);
    }

    public function test_server_exception_extends_api_exception(): void
    {
        $exception = new ServerException('Internal error', 500);

        $this->assertInstanceOf(ApiException::class, $exception);
        $this->assertInstanceOf(TouchEstateException::class, $exception);
    }
}
