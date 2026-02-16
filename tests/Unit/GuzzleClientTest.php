<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use TouchEstate\Sdk\Exception\TouchEstateException;
use TouchEstate\Sdk\HttpClient\GuzzleClient;
use TouchEstate\Sdk\Tests\TestCase;

class GuzzleClientTest extends TestCase
{
    public function test_successful_request_returns_normalized_response(): void
    {
        $mockGuzzle = $this->createMock(Client::class);
        $mockGuzzle
            ->expects($this->once())
            ->method('request')
            ->with('GET', 'https://api.test.com/properties', ['http_errors' => false])
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], '{"data": "test"}'));

        $client = new GuzzleClient();
        $reflection = new \ReflectionClass($client);
        $property = $reflection->getProperty('client');
        $property->setValue($client, $mockGuzzle);

        $result = $client->request('GET', 'https://api.test.com/properties', []);

        $this->assertSame(200, $result['status']);
        $this->assertArrayHasKey('headers', $result);
        $this->assertSame('{"data": "test"}', $result['body']);
    }

    public function test_http_error_response_returned_not_thrown(): void
    {
        $mockGuzzle = $this->createMock(Client::class);
        $mockGuzzle
            ->method('request')
            ->willReturn(new Response(404, [], '{"error": "Not found"}'));

        $client = new GuzzleClient();
        $reflection = new \ReflectionClass($client);
        $property = $reflection->getProperty('client');
        $property->setValue($client, $mockGuzzle);

        // Should NOT throw exception, should return response
        $result = $client->request('GET', 'https://api.test.com/properties', []);

        $this->assertSame(404, $result['status']);
        $this->assertSame('{"error": "Not found"}', $result['body']);
    }

    public function test_network_error_throws_touchestate_exception(): void
    {
        $mockGuzzle = $this->createMock(Client::class);
        $mockGuzzle
            ->method('request')
            ->willThrowException(new ConnectException(
                'Connection timeout',
                new Request('GET', 'https://api.test.com')
            ));

        $client = new GuzzleClient();
        $reflection = new \ReflectionClass($client);
        $property = $reflection->getProperty('client');
        $property->setValue($client, $mockGuzzle);

        $this->expectException(TouchEstateException::class);
        $this->expectExceptionMessage('HTTP request failed');

        $client->request('GET', 'https://api.test.com/properties', []);
    }

    public function test_unexpected_error_throws_touchestate_exception(): void
    {
        $mockGuzzle = $this->createMock(Client::class);
        $mockGuzzle
            ->method('request')
            ->willThrowException(new \RuntimeException('Unexpected error'));

        $client = new GuzzleClient();
        $reflection = new \ReflectionClass($client);
        $property = $reflection->getProperty('client');
        $property->setValue($client, $mockGuzzle);

        $this->expectException(TouchEstateException::class);
        $this->expectExceptionMessage('Unexpected error during HTTP request');

        $client->request('GET', 'https://api.test.com/properties', []);
    }

    public function test_http_errors_disabled_automatically(): void
    {
        $mockGuzzle = $this->createMock(Client::class);
        $mockGuzzle
            ->expects($this->once())
            ->method('request')
            ->with(
                'GET',
                'https://api.test.com',
                $this->callback(function ($options) {
                    return $options['http_errors'] === false;
                })
            )
            ->willReturn(new Response(200));

        $client = new GuzzleClient();
        $reflection = new \ReflectionClass($client);
        $property = $reflection->getProperty('client');
        $property->setValue($client, $mockGuzzle);

        $client->request('GET', 'https://api.test.com', []);
    }
}
