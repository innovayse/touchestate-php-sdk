<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Service;

use TouchEstate\Sdk\ApiRequestor;

/**
 * Service factory - creates and caches API service instances
 *
 * Implements singleton pattern for services to avoid creating multiple instances.
 * Each service is created once and reused for subsequent calls.
 */
class ServiceFactory
{
    private ApiRequestor $requestor;

    /** @var array<string, AbstractService> Cached service instances */
    private array $services = [];

    /**
     * Create new service factory
     *
     * @param ApiRequestor $requestor API requestor for making signed requests
     */
    public function __construct(ApiRequestor $requestor)
    {
        $this->requestor = $requestor;
    }

    /**
     * Get Properties service
     *
     * @return PropertiesService Service for managing properties
     */
    public function properties(): PropertiesService
    {
        return $this->getServiceInstance(PropertiesService::class);
    }

    /**
     * Get Contacts service
     *
     * @return ContactsService Service for managing contacts
     */
    public function contacts(): ContactsService
    {
        return $this->getServiceInstance(ContactsService::class);
    }

    /**
     * Get Reviews service
     *
     * @return ReviewsService Service for managing property reviews
     */
    public function reviews(): ReviewsService
    {
        return $this->getServiceInstance(ReviewsService::class);
    }

    /**
     * Get Organizations service
     *
     * @return OrganizationsService Service for managing organization information
     */
    public function organizations(): OrganizationsService
    {
        return $this->getServiceInstance(OrganizationsService::class);
    }

    /**
     * Get or create service instance (singleton pattern)
     *
     * @template T of AbstractService
     * @param class-string<T> $serviceClass Service class name
     * @return T Service instance
     */
    private function getServiceInstance(string $serviceClass): AbstractService
    {
        if (!isset($this->services[$serviceClass])) {
            $this->services[$serviceClass] = new $serviceClass($this->requestor);
        }

        return $this->services[$serviceClass];
    }
}
