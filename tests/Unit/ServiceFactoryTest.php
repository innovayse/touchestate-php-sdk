<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use TouchEstate\Sdk\ApiRequestor;
use TouchEstate\Sdk\Service\ContactsService;
use TouchEstate\Sdk\Service\OrganizationsService;
use TouchEstate\Sdk\Service\PropertiesService;
use TouchEstate\Sdk\Service\ReviewsService;
use TouchEstate\Sdk\Service\ServiceFactory;
use TouchEstate\Sdk\Tests\TestCase;

class ServiceFactoryTest extends TestCase
{
    private ServiceFactory $factory;

    protected function setUp(): void
    {
        $requestor = $this->createMock(ApiRequestor::class);
        $this->factory = new ServiceFactory($requestor);
    }

    public function test_properties_returns_properties_service(): void
    {
        $service = $this->factory->properties();

        $this->assertInstanceOf(PropertiesService::class, $service);
    }

    public function test_contacts_returns_contacts_service(): void
    {
        $service = $this->factory->contacts();

        $this->assertInstanceOf(ContactsService::class, $service);
    }

    public function test_reviews_returns_reviews_service(): void
    {
        $service = $this->factory->reviews();

        $this->assertInstanceOf(ReviewsService::class, $service);
    }

    public function test_organizations_returns_organizations_service(): void
    {
        $service = $this->factory->organizations();

        $this->assertInstanceOf(OrganizationsService::class, $service);
    }

    public function test_services_are_cached(): void
    {
        $service1 = $this->factory->properties();
        $service2 = $this->factory->properties();

        $this->assertSame($service1, $service2);
    }

    public function test_different_services_are_different_instances(): void
    {
        $propertiesService = $this->factory->properties();
        $contactsService = $this->factory->contacts();

        $this->assertNotSame($propertiesService, $contactsService);
    }
}
