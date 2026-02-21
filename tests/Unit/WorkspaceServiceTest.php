<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use TouchEstate\Sdk\ApiRequestor;
use TouchEstate\Sdk\Service\WorkspaceService;
use TouchEstate\Sdk\Tests\TestCase;

class WorkspaceServiceTest extends TestCase
{
    private WorkspaceService $service;
    private ApiRequestor $requestor;

    protected function setUp(): void
    {
        $this->requestor = $this->createMock(ApiRequestor::class);
        $this->service = new WorkspaceService($this->requestor);
    }

    public function test_retrieve_sends_get_request_for_workspace_info(): void
    {
        $expectedResponse = [
            'id' => 'abc-123-def-456',
            'name' => 'Test Real Estate Agency',
            'slug' => 'test-agency',
            'logoUrl' => 'https://cdn.touchestate.am/logos/test.png',
            'description' => 'Leading real estate agency',
            'timezone' => 'Asia/Yerevan',
            'defaultCommissionPercent' => 5.0,
            'isActive' => true,
            'createdAt' => '2024-01-01T00:00:00Z',
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/workspace', [])
            ->willReturn($expectedResponse);

        $result = $this->service->retrieve();

        $this->assertSame($expectedResponse, $result);
    }

    public function test_info_is_alias_for_retrieve(): void
    {
        $expectedResponse = [
            'id' => 'abc-123-def-456',
            'name' => 'Test Real Estate Agency',
            'slug' => 'test-agency',
            'logoUrl' => null,
            'description' => null,
            'timezone' => 'UTC',
            'defaultCommissionPercent' => null,
            'isActive' => true,
            'createdAt' => '2024-01-01T00:00:00Z',
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/workspace', [])
            ->willReturn($expectedResponse);

        $result = $this->service->info();

        $this->assertSame($expectedResponse, $result);
    }

    public function test_retrieve_handles_minimal_workspace_data(): void
    {
        $expectedResponse = [
            'id' => 'minimal-workspace-id',
            'name' => 'Minimal Workspace',
            'slug' => null,
            'logoUrl' => null,
            'description' => null,
            'timezone' => 'UTC',
            'defaultCommissionPercent' => null,
            'isActive' => true,
            'createdAt' => '2024-01-01T00:00:00Z',
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/workspace', [])
            ->willReturn($expectedResponse);

        $result = $this->service->retrieve();

        $this->assertSame($expectedResponse, $result);
        $this->assertNull($result['logoUrl']);
        $this->assertNull($result['description']);
        $this->assertNull($result['defaultCommissionPercent']);
    }

    public function test_retrieve_handles_complete_workspace_data(): void
    {
        $expectedResponse = [
            'id' => 'complete-workspace-id',
            'name' => 'Complete Real Estate Agency',
            'slug' => 'complete-agency',
            'logoUrl' => 'https://cdn.touchestate.am/logos/complete.png',
            'description' => 'Full-service real estate agency with 20 years experience',
            'timezone' => 'Asia/Yerevan',
            'defaultCommissionPercent' => 7.5,
            'isActive' => true,
            'createdAt' => '2024-01-15T10:30:00Z',
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/workspace', [])
            ->willReturn($expectedResponse);

        $result = $this->service->retrieve();

        $this->assertSame($expectedResponse, $result);
        $this->assertSame('Complete Real Estate Agency', $result['name']);
        $this->assertSame('complete-agency', $result['slug']);
        $this->assertSame('https://cdn.touchestate.am/logos/complete.png', $result['logoUrl']);
        $this->assertSame(7.5, $result['defaultCommissionPercent']);
        $this->assertTrue($result['isActive']);
    }
}
