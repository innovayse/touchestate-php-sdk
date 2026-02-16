<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\HttpClient;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use TouchEstate\Sdk\Exception\ApiException;
use TouchEstate\Sdk\Exception\TouchEstateException;

/**
 * Guzzle HTTP client adapter
 *
 * Wraps GuzzleHTTP client to implement our ClientInterface.
 * Handles HTTP request/response and converts Guzzle exceptions to SDK exceptions.
 */
class GuzzleClient implements ClientInterface
{
    private Client $client;

    /**
     * Create new Guzzle client adapter
     *
     * @param array<string, mixed> $config Guzzle client configuration
     *   - timeout: Request timeout in seconds (default: 30)
     *   - connect_timeout: Connection timeout in seconds (default: 10)
     *   - verify: SSL certificate verification (default: true)
     */
    public function __construct(array $config = [])
    {
        $this->client = new Client($config);
    }

    /**
     * {@inheritDoc}
     */
    public function request(string $method, string $uri, array $options = []): array
    {
        try {
            // Disable Guzzle's automatic exception throwing for HTTP errors
            // We want to handle them ourselves in ApiRequestor
            $options['http_errors'] = false;

            // Send HTTP request via Guzzle
            $response = $this->client->request($method, $uri, $options);

            // Return normalized response (including errors like 4xx, 5xx)
            return [
                'status' => $response->getStatusCode(),
                'headers' => $response->getHeaders(),
                'body' => (string) $response->getBody(),
            ];
        } catch (GuzzleException $e) {
            // Network errors, connection timeouts, DNS failures, etc.
            // These are NOT HTTP errors (4xx, 5xx), but transport-level failures
            throw new TouchEstateException(
                'HTTP request failed: ' . $e->getMessage(),
                0,
                $e
            );
        } catch (\Throwable $e) {
            // Catch any other unexpected errors
            throw new TouchEstateException(
                'Unexpected error during HTTP request: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }
}
