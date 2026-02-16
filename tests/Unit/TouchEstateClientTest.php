<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use TouchEstate\Sdk\Service\ContactsService;
use TouchEstate\Sdk\Service\OrganizationsService;
use TouchEstate\Sdk\Service\PropertiesService;
use TouchEstate\Sdk\Service\ReviewsService;
use TouchEstate\Sdk\Tests\TestCase;
use TouchEstate\Sdk\TouchEstateClient;

class TouchEstateClientTest extends TestCase
{
    public function test_requires_public_key(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('public_key is required');

        new TouchEstateClient([
            'secret_key' => 'sk_test_secret',
        ]);
    }

    public function test_requires_secret_key(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('secret_key is required');

        new TouchEstateClient([
            'public_key' => 'pk_test_123',
        ]);
    }

    public function test_creates_client_with_valid_config(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $this->assertInstanceOf(TouchEstateClient::class, $client);
    }

    public function test_uses_default_base_url(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $this->assertInstanceOf(TouchEstateClient::class, $client);
    }

    public function test_accepts_custom_base_url(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
            'base_url' => 'http://localhost:5100',
        ]);

        $this->assertInstanceOf(TouchEstateClient::class, $client);
    }

    public function test_properties_returns_properties_service(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $service = $client->properties();

        $this->assertInstanceOf(PropertiesService::class, $service);
    }

    public function test_contacts_returns_contacts_service(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $service = $client->contacts();

        $this->assertInstanceOf(ContactsService::class, $service);
    }

    public function test_reviews_returns_reviews_service(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $service = $client->reviews();

        $this->assertInstanceOf(ReviewsService::class, $service);
    }

    public function test_organizations_returns_organizations_service(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $service = $client->organizations();

        $this->assertInstanceOf(OrganizationsService::class, $service);
    }

    public function test_magic_getter_returns_properties_service(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $service = $client->properties;

        $this->assertInstanceOf(PropertiesService::class, $service);
    }

    public function test_magic_getter_returns_contacts_service(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $service = $client->contacts;

        $this->assertInstanceOf(ContactsService::class, $service);
    }

    public function test_magic_getter_returns_reviews_service(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $service = $client->reviews;

        $this->assertInstanceOf(ReviewsService::class, $service);
    }

    public function test_magic_getter_returns_organizations_service(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $service = $client->organizations;

        $this->assertInstanceOf(OrganizationsService::class, $service);
    }

    public function test_magic_getter_throws_for_unknown_service(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Service 'unknown' does not exist");

        $client->unknown;
    }

    public function test_services_are_singletons(): void
    {
        $client = new TouchEstateClient([
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_secret',
        ]);

        $service1 = $client->properties();
        $service2 = $client->properties();

        $this->assertSame($service1, $service2);
    }
}
