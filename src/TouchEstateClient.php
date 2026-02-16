<?php

declare(strict_types=1);

namespace TouchEstate\Sdk;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use TouchEstate\Sdk\HttpClient\ClientInterface;
use TouchEstate\Sdk\HttpClient\GuzzleClient;
use TouchEstate\Sdk\Service\ContactsService;
use TouchEstate\Sdk\Service\OrganizationsService;
use TouchEstate\Sdk\Service\PropertiesService;
use TouchEstate\Sdk\Service\ReviewsService;
use TouchEstate\Sdk\Service\ServiceFactory;
use TouchEstate\Sdk\Signer\SignatureV4Signer;
use TouchEstate\Sdk\Signer\SignerInterface;

/**
 * Main TouchEstate SDK client
 *
 * Entry point for accessing all TouchEstate API services.
 * Handles initialization, authentication setup, and service access.
 *
 * Usage:
 *   $client = new TouchEstateClient([
 *       'public_key' => 'pk_live_...',
 *       'secret_key' => 'sk_live_...',
 *       'base_url' => 'https://api.touchestate.am',
 *   ]);
 *
 *   // List properties
 *   $properties = $client->properties()->list(['page' => 1, 'pageSize' => 10]);
 *
 *   // Get single property
 *   $property = $client->properties()->retrieve('prop_123');
 *
 * @property-read PropertiesService $properties Properties service (magic accessor)
 * @property-read ContactsService $contacts Contacts service (magic accessor)
 * @property-read ReviewsService $reviews Reviews service (magic accessor)
 * @property-read OrganizationsService $organizations Organizations service (magic accessor)
 */
class TouchEstateClient
{
    private ServiceFactory $serviceFactory;
    private ApiRequestor $requestor;
    private LoggerInterface $logger;

    /**
     * Create new TouchEstate client
     *
     * @param array<string, mixed> $config Configuration options:
     *   - public_key: Public access key (required) - starts with pk_live_ or pk_test_
     *   - secret_key: Secret access key (required) - starts with sk_live_ or sk_test_
     *   - base_url: API base URL (default: https://api.touchestate.am)
     *   - timeout: Request timeout in seconds (default: 30)
     *   - connect_timeout: Connection timeout in seconds (default: 10)
     *   - http_client: Custom HTTP client implementing ClientInterface (optional)
     *   - signer: Custom signer implementing SignerInterface (optional)
     *   - logger: PSR-3 logger for request/response logging (optional, uses NullLogger by default)
     *
     * @throws \InvalidArgumentException If required config is missing or invalid
     */
    public function __construct(array $config)
    {
        // Validate required configuration
        if (empty($config['public_key'])) {
            throw new \InvalidArgumentException('public_key is required');
        }

        if (empty($config['secret_key'])) {
            throw new \InvalidArgumentException('secret_key is required');
        }

        $publicKey = $config['public_key'];
        $secretKey = $config['secret_key'];
        $baseUrl = $config['base_url'] ?? 'https://api.touchestate.am';

        // Initialize logger (NullLogger by default if not provided)
        $this->logger = $config['logger'] ?? new NullLogger();

        if (!$this->logger instanceof LoggerInterface) {
            throw new \InvalidArgumentException('logger must implement Psr\Log\LoggerInterface');
        }

        // Initialize HTTP client (Guzzle by default, can be overridden)
        $httpClient = $config['http_client'] ?? new GuzzleClient([
            'timeout' => $config['timeout'] ?? 30,
            'connect_timeout' => $config['connect_timeout'] ?? 10,
        ]);

        if (!$httpClient instanceof ClientInterface) {
            throw new \InvalidArgumentException('http_client must implement ClientInterface');
        }

        // Initialize signature calculator (TE-SigV4 by default, can be overridden)
        $signer = $config['signer'] ?? new SignatureV4Signer();

        if (!$signer instanceof SignerInterface) {
            throw new \InvalidArgumentException('signer must implement SignerInterface');
        }

        // Create API requestor (orchestrates signing and HTTP requests)
        $this->requestor = new ApiRequestor(
            $httpClient,
            $signer,
            $publicKey,
            $secretKey,
            $baseUrl,
            $this->logger
        );

        // Create service factory (provides access to all API services)
        $this->serviceFactory = new ServiceFactory($this->requestor);

        $this->logger->debug('TouchEstate SDK initialized', [
            'base_url' => $baseUrl,
            'public_key' => substr($publicKey, 0, 15) . '...',
        ]);
    }

    /**
     * Magic getter for services
     *
     * Allows accessing services via property syntax: $client->properties
     *
     * @param string $name Service name
     * @return PropertiesService|ContactsService|ReviewsService|OrganizationsService Service instance
     * @throws \InvalidArgumentException If service does not exist
     */
    public function __get(string $name)
    {
        if (method_exists($this->serviceFactory, $name)) {
            return $this->serviceFactory->$name();
        }

        throw new \InvalidArgumentException("Service '{$name}' does not exist");
    }

    /**
     * Get Properties service
     *
     * @return PropertiesService Service for managing properties
     */
    public function properties(): PropertiesService
    {
        return $this->serviceFactory->properties();
    }

    /**
     * Get Contacts service
     *
     * @return ContactsService Service for managing contacts
     */
    public function contacts(): ContactsService
    {
        return $this->serviceFactory->contacts();
    }

    /**
     * Get Reviews service
     *
     * @return ReviewsService Service for managing property reviews
     */
    public function reviews(): ReviewsService
    {
        return $this->serviceFactory->reviews();
    }

    /**
     * Get Organizations service
     *
     * @return OrganizationsService Service for managing organization information
     */
    public function organizations(): OrganizationsService
    {
        return $this->serviceFactory->organizations();
    }
}
