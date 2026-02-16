<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use TouchEstate\Sdk\ApiRequestor;
use TouchEstate\Sdk\Service\PropertiesService;
use TouchEstate\Sdk\Tests\TestCase;

class PropertiesServiceTest extends TestCase
{
    private PropertiesService $service;
    private ApiRequestor $requestor;

    protected function setUp(): void
    {
        $this->requestor = $this->createMock(ApiRequestor::class);
        $this->service = new PropertiesService($this->requestor);
    }

    public function test_list_sends_get_request_with_params(): void
    {
        $params = ['page' => 1, 'pageSize' => 20];
        $expectedResponse = [
            'items' => [],
            'pageNumber' => 1,
            'pageSize' => 20,
            'totalCount' => 0,
            'totalPages' => 0,
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/properties', $params)
            ->willReturn($expectedResponse);

        $result = $this->service->list($params);

        $this->assertSame($expectedResponse, $result);
    }

    public function test_list_works_without_params(): void
    {
        $expectedResponse = [
            'items' => [],
            'pageNumber' => 1,
            'pageSize' => 10,
            'totalCount' => 0,
            'totalPages' => 0,
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/properties', [])
            ->willReturn($expectedResponse);

        $result = $this->service->list();

        $this->assertSame($expectedResponse, $result);
    }

    public function test_retrieve_sends_get_request_for_single_property(): void
    {
        $slug = 'modern-villa-yerevan-123';
        $expectedResponse = [
            'id' => 'abc-123',
            'slug' => $slug,
            'title' => 'Test Property',
            'price' => 500000,
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/properties/' . $slug, [])
            ->willReturn($expectedResponse);

        $result = $this->service->retrieve($slug);

        $this->assertSame($expectedResponse, $result);
    }

    public function test_stats_sends_get_request_for_platform_stats(): void
    {
        $expectedResponse = [
            'propertiesListed' => 127,
            'happyClients' => 45,
            'citiesCovered' => 12,
            'satisfactionRate' => 98,
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/properties/stats', [])
            ->willReturn($expectedResponse);

        $result = $this->service->stats();

        $this->assertSame($expectedResponse, $result);
    }

    public function test_similar_sends_get_request_for_similar_properties(): void
    {
        $slug = 'modern-villa-yerevan-123';
        $limit = 6;
        $expectedResponse = [
            ['id' => '1', 'title' => 'Similar Property 1'],
            ['id' => '2', 'title' => 'Similar Property 2'],
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/properties/' . $slug . '/similar', ['limit' => $limit])
            ->willReturn($expectedResponse);

        $result = $this->service->similar($slug, $limit);

        $this->assertSame($expectedResponse, $result);
    }

    public function test_similar_uses_default_limit(): void
    {
        $slug = 'modern-villa-yerevan-123';
        $expectedResponse = [];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/properties/' . $slug . '/similar', ['limit' => 6])
            ->willReturn($expectedResponse);

        $result = $this->service->similar($slug);

        $this->assertSame($expectedResponse, $result);
    }
}
