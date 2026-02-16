<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use TouchEstate\Sdk\ApiRequestor;
use TouchEstate\Sdk\Exception\AuthenticationException;
use TouchEstate\Sdk\Exception\InvalidRequestException;
use TouchEstate\Sdk\Exception\RateLimitException;
use TouchEstate\Sdk\Exception\ServerException;
use TouchEstate\Sdk\HttpClient\ClientInterface;
use TouchEstate\Sdk\Signer\SignerInterface;
use TouchEstate\Sdk\Tests\TestCase;

class ApiRequestorTest extends TestCase
{
    private ApiRequestor $requestor;
    private ClientInterface $httpClient;
    private SignerInterface $signer;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(ClientInterface::class);
        $this->signer = $this->createMock(SignerInterface::class);

        $this->requestor = new ApiRequestor(
            $this->httpClient,
            $this->signer,
            'pk_test_123',
            'sk_test_secret',
            'https://api.touchestate.am'
        );
    }

    public function test_successful_get_request(): void
    {
        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('calculateSignature')->willReturn('signature123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with(
                'GET',
                $this->stringContains('/api/properties'),
                $this->callback(function ($options) {
                    return isset($options['headers']['authorization'])
                        && isset($options['headers']['host'])
                        && isset($options['headers']['x-te-date']);
                })
            )
            ->willReturn($this->mockResponse(200, ['items' => [], 'total' => 0]));

        $result = $this->requestor->request('GET', '/api/properties', ['page' => 1]);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('items', $result);
    }

    public function test_successful_post_request_with_body(): void
    {
        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('calculateSignature')->willReturn('signature123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                $this->anything(),
                $this->callback(function ($options) {
                    return isset($options['headers']['content-type'])
                        && $options['headers']['content-type'] === 'application/json'
                        && isset($options['body']);
                })
            )
            ->willReturn($this->mockResponse(201, ['id' => '123', 'name' => 'Test']));

        $result = $this->requestor->request('POST', '/api/contacts', ['name' => 'Test']);

        $this->assertArrayHasKey('id', $result);
    }

    public function test_throws_authentication_exception_on_401(): void
    {
        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('calculateSignature')->willReturn('signature123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        $this->httpClient
            ->method('request')
            ->willReturn($this->mockErrorResponse(401, 'Invalid credentials'));

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionCode(401);

        $this->requestor->request('GET', '/api/properties');
    }

    public function test_throws_invalid_request_exception_on_404(): void
    {
        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('calculateSignature')->willReturn('signature123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        $this->httpClient
            ->method('request')
            ->willReturn($this->mockErrorResponse(404, 'Resource not found'));

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionCode(404);
        $this->expectExceptionMessage('Resource not found');

        $this->requestor->request('GET', '/api/properties/invalid');
    }

    public function test_throws_invalid_request_exception_on_400(): void
    {
        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('calculateSignature')->willReturn('signature123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        $this->httpClient
            ->method('request')
            ->willReturn($this->mockErrorResponse(400, 'Invalid parameters'));

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionCode(400);

        $this->requestor->request('GET', '/api/properties');
    }

    public function test_throws_rate_limit_exception_on_429(): void
    {
        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('calculateSignature')->willReturn('signature123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        $this->httpClient
            ->method('request')
            ->willReturn($this->mockErrorResponse(429, 'Too many requests'));

        $this->expectException(RateLimitException::class);
        $this->expectExceptionCode(429);

        $this->requestor->request('GET', '/api/properties');
    }

    public function test_throws_server_exception_on_500(): void
    {
        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('calculateSignature')->willReturn('signature123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        $this->httpClient
            ->method('request')
            ->willReturn($this->mockErrorResponse(500, 'Internal server error'));

        $this->expectException(ServerException::class);
        $this->expectExceptionCode(500);

        $this->requestor->request('GET', '/api/properties');
    }

    public function test_handles_empty_response_body(): void
    {
        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('calculateSignature')->willReturn('signature123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        $this->httpClient
            ->method('request')
            ->willReturn([
                'status' => 204,
                'headers' => [],
                'body' => '',
            ]);

        $result = $this->requestor->request('DELETE', '/api/properties/123');

        $this->assertSame([], $result);
    }

    public function test_includes_port_in_host_header_for_non_standard_port(): void
    {
        $requestor = new ApiRequestor(
            $this->httpClient,
            $this->signer,
            'pk_test_123',
            'sk_test_secret',
            'http://localhost:5100'
        );

        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        // Capture the headers passed to calculateSignature
        $this->signer
            ->expects($this->once())
            ->method('calculateSignature')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->callback(function ($headers) {
                    return $headers['host'] === 'localhost:5100';
                }),
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->anything()
            )
            ->willReturn('signature123');

        $this->httpClient
            ->method('request')
            ->willReturn($this->mockResponse(200, []));

        $requestor->request('GET', '/api/properties');
    }

    public function test_omits_port_for_standard_https_port(): void
    {
        $requestor = new ApiRequestor(
            $this->httpClient,
            $this->signer,
            'pk_test_123',
            'sk_test_secret',
            'https://api.touchestate.am:443'
        );

        $this->signer->method('sha256Hex')->willReturn('hash123');
        $this->signer->method('getCredentialScope')->willReturn('20260215/global/touchestate/te_request');

        $this->signer
            ->expects($this->once())
            ->method('calculateSignature')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->callback(function ($headers) {
                    return $headers['host'] === 'api.touchestate.am';
                }),
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->anything()
            )
            ->willReturn('signature123');

        $this->httpClient
            ->method('request')
            ->willReturn($this->mockResponse(200, []));

        $requestor->request('GET', '/api/properties');
    }
}
