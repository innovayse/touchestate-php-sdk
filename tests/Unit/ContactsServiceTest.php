<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use TouchEstate\Sdk\ApiRequestor;
use TouchEstate\Sdk\Service\ContactsService;
use TouchEstate\Sdk\Tests\TestCase;

class ContactsServiceTest extends TestCase
{
    private ContactsService $service;
    private ApiRequestor $requestor;

    protected function setUp(): void
    {
        $this->requestor = $this->createMock(ApiRequestor::class);
        $this->service = new ContactsService($this->requestor);
    }

    public function test_list_sends_get_request_with_params(): void
    {
        $params = ['page' => 1, 'pageSize' => 50];
        $expectedResponse = [
            'items' => [],
            'pageNumber' => 1,
            'pageSize' => 50,
            'totalCount' => 0,
            'totalPages' => 0,
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/contacts', $params)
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
            ->with('GET', '/api/external/contacts', [])
            ->willReturn($expectedResponse);

        $result = $this->service->list();

        $this->assertSame($expectedResponse, $result);
    }

    public function test_retrieve_sends_get_request_for_single_contact(): void
    {
        $contactId = 'contact_123';
        $expectedResponse = [
            'id' => $contactId,
            'firstName' => 'John',
            'lastName' => 'Doe',
            'email' => 'john@example.com',
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', '/api/external/contacts/' . $contactId, [])
            ->willReturn($expectedResponse);

        $result = $this->service->retrieve($contactId);

        $this->assertSame($expectedResponse, $result);
    }
}
