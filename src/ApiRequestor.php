<?php

declare(strict_types=1);

namespace TouchEstate\Sdk;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use TouchEstate\Sdk\Exception\AuthenticationException;
use TouchEstate\Sdk\Exception\InvalidRequestException;
use TouchEstate\Sdk\Exception\RateLimitException;
use TouchEstate\Sdk\Exception\ServerException;
use TouchEstate\Sdk\HttpClient\ClientInterface;
use TouchEstate\Sdk\Signer\SignerInterface;
use TouchEstate\Sdk\Util\RequestOptions;

/**
 * Handles API requests with automatic TE-SigV4 signature signing
 *
 * This class orchestrates the request signing process:
 * 1. Builds request components (headers, body, query)
 * 2. Calculates TE-SigV4 signature
 * 3. Adds Authorization header
 * 4. Sends HTTP request
 * 5. Handles response and errors
 */
class ApiRequestor
{
    private ClientInterface $httpClient;
    private SignerInterface $signer;
    private string $publicKey;
    private string $secretKey;
    private string $baseUrl;
    private LoggerInterface $logger;

    /**
     * Create new API requestor
     *
     * @param ClientInterface $httpClient HTTP client for making requests
     * @param SignerInterface $signer Signature calculator (TE-SigV4)
     * @param string $publicKey Public access key
     * @param string $secretKey Secret access key (never sent over network)
     * @param string $baseUrl API base URL (e.g., https://api.touchestate.am)
     * @param LoggerInterface|null $logger PSR-3 logger for request/response logging
     */
    public function __construct(
        ClientInterface $httpClient,
        SignerInterface $signer,
        string $publicKey,
        string $secretKey,
        string $baseUrl,
        ?LoggerInterface $logger = null
    ) {
        $this->httpClient = $httpClient;
        $this->signer = $signer;
        $this->publicKey = $publicKey;
        $this->secretKey = $secretKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Send signed API request
     *
     * Request flow:
     * 1. Build request components (URI, headers, body)
     * 2. Calculate body hash (SHA-256)
     * 3. Build canonical headers
     * 4. Calculate TE-SigV4 signature
     * 5. Add Authorization header
     * 6. Send HTTP request
     * 7. Parse and return response
     *
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param string $path Request path (e.g., '/api/external/properties')
     * @param array<string, mixed> $params Request parameters (query for GET, body for POST/PUT/PATCH)
     * @param RequestOptions|null $options Additional request options (custom headers)
     * @return array<string, mixed> Decoded JSON response
     * @throws AuthenticationException If authentication fails (401)
     * @throws \TouchEstate\Sdk\Exception\ApiException If API returns error
     * @throws \TouchEstate\Sdk\Exception\TouchEstateException If request fails
     */
    public function request(
        string $method,
        string $path,
        array $params = [],
        ?RequestOptions $options = null
    ): array {
        $options = $options ?? new RequestOptions();

        // Step 1: Build request components
        $uri = $this->baseUrl . $path;
        $timestamp = $this->getTimestamp();
        $queryString = '';
        $body = '';

        // For GET requests: params go in query string
        if ($method === 'GET' && !empty($params)) {
            $queryString = http_build_query($params);
            $uri .= '?' . $queryString;
        }

        // For POST/PUT/PATCH: params go in JSON body
        if (in_array($method, ['POST', 'PUT', 'PATCH']) && !empty($params)) {
            $body = json_encode($params, JSON_THROW_ON_ERROR);
        }

        // Step 2: Calculate body hash (required for signature)
        $bodyHash = $this->signer->sha256Hex($body);

        // Step 3: Build required headers
        $headers = [
            'host' => $this->buildHostHeader(),           // Required: API host
            'x-te-date' => $timestamp,                     // Required: Request timestamp
        ];

        // Add content-type for requests with body
        if (!empty($body)) {
            $headers['content-type'] = 'application/json';
        }

        // Merge any custom headers from options
        $headers = array_merge($headers, $options->getHeaders());

        // Step 4: Build signed headers list (lowercase, sorted alphabetically)
        $signedHeaderNames = array_keys($headers);
        sort($signedHeaderNames);
        $signedHeaders = implode(';', array_map('strtolower', $signedHeaderNames));

        // Step 5: Calculate TE-SigV4 signature
        $signature = $this->signer->calculateSignature(
            $method,
            $path,
            $queryString,
            $headers,
            $signedHeaders,
            $bodyHash,
            $timestamp,
            $this->secretKey
        );

        // Step 6: Build Authorization header
        // Format: TE-HMAC-SHA256 Credential=<public_key>/<scope>, SignedHeaders=<headers>, Signature=<sig>
        $dateStamp = substr($timestamp, 0, 8);
        $credentialScope = $this->signer->getCredentialScope($dateStamp);
        $credential = $this->publicKey . '/' . $credentialScope;

        $headers['authorization'] = sprintf(
            'TE-HMAC-SHA256 Credential=%s, SignedHeaders=%s, Signature=%s',
            $credential,
            $signedHeaders,
            $signature
        );

        // Step 7: Prepare HTTP client options
        $guzzleOptions = [
            'headers' => $headers,
        ];

        if (!empty($body)) {
            $guzzleOptions['body'] = $body;
        }

        // Log request
        $this->logger->info('TouchEstate API request', [
            'method' => $method,
            'path' => $path,
            'params_count' => count($params),
        ]);

        // Step 8: Send HTTP request
        $startTime = microtime(true);
        $response = $this->httpClient->request($method, $uri, $guzzleOptions);
        $duration = round((microtime(true) - $startTime) * 1000, 2); // milliseconds

        // Log response
        $this->logger->info('TouchEstate API response', [
            'method' => $method,
            'path' => $path,
            'status' => $response['status'],
            'duration_ms' => $duration,
        ]);

        // Step 9: Handle HTTP errors
        $this->handleResponseErrors($response);

        // Step 10: Decode JSON response
        return $this->decodeResponse($response['body']);
    }

    /**
     * Handle HTTP response errors
     *
     * Throws appropriate exceptions based on HTTP status code:
     * - 401: AuthenticationException (invalid credentials)
     * - 4xx: InvalidRequestException (client errors)
     * - 429: RateLimitException (too many requests)
     * - 5xx: ServerException (server errors)
     *
     * @param array{status: int, headers: array, body: string} $response HTTP response
     * @throws AuthenticationException For authentication failures
     * @throws InvalidRequestException For client errors
     * @throws RateLimitException For rate limit errors
     * @throws ServerException For server errors
     */
    private function handleResponseErrors(array $response): void
    {
        $statusCode = $response['status'];

        // Success status codes (2xx)
        if ($statusCode >= 200 && $statusCode < 300) {
            return;
        }

        // Extract error message from response body
        $errorMessage = $this->extractErrorMessage($response['body'], $statusCode);

        // Authentication error (401)
        if ($statusCode === 401) {
            $this->logger->error('TouchEstate API authentication failed', [
                'status' => $statusCode,
                'message' => $errorMessage,
            ]);

            throw new AuthenticationException(
                $errorMessage ?: 'Authentication failed. Please check your access keys.',
                $statusCode
            );
        }

        // Rate limit error (429)
        if ($statusCode === 429) {
            $this->logger->warning('TouchEstate API rate limit exceeded', [
                'status' => $statusCode,
                'message' => $errorMessage,
            ]);

            throw new RateLimitException(
                $errorMessage ?: 'Rate limit exceeded. Please retry after some time.',
                $statusCode,
                null,
                $response['body']
            );
        }

        // Client errors (4xx)
        if ($statusCode >= 400 && $statusCode < 500) {
            $this->logger->error('TouchEstate API client error', [
                'status' => $statusCode,
                'message' => $errorMessage,
            ]);

            throw new InvalidRequestException(
                $errorMessage ?: $this->getDefaultErrorMessage($statusCode),
                $statusCode,
                null,
                $response['body']
            );
        }

        // Server errors (5xx)
        if ($statusCode >= 500) {
            $this->logger->error('TouchEstate API server error', [
                'status' => $statusCode,
                'message' => $errorMessage,
            ]);

            throw new ServerException(
                $errorMessage ?: 'Server error occurred. Please try again later.',
                $statusCode,
                null,
                $response['body']
            );
        }
    }

    /**
     * Extract error message from response body
     *
     * Attempts to parse JSON error response and extract message.
     * Supports common formats:
     * - { "message": "Error description" }
     * - { "error": "Error description" }
     * - { "error": { "message": "Error description" } }
     *
     * @param string $body Response body
     * @param int $statusCode HTTP status code
     * @return string|null Error message or null if not found
     */
    private function extractErrorMessage(string $body, int $statusCode): ?string
    {
        if (empty($body)) {
            return null;
        }

        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

            // Try common error message fields
            if (isset($data['message']) && is_string($data['message'])) {
                return $data['message'];
            }

            if (isset($data['error'])) {
                // error as string
                if (is_string($data['error'])) {
                    return $data['error'];
                }

                // error as object with message
                if (is_array($data['error']) && isset($data['error']['message'])) {
                    return $data['error']['message'];
                }
            }

            // Fallback: return HTTP status text
            return null;
        } catch (\JsonException $e) {
            // Not JSON or invalid JSON, return null
            return null;
        }
    }

    /**
     * Get default error message for HTTP status code
     *
     * @param int $statusCode HTTP status code
     * @return string Default error message
     */
    private function getDefaultErrorMessage(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'Bad request. Please check your request parameters.',
            403 => 'Permission denied. You do not have access to this resource.',
            404 => 'Resource not found.',
            422 => 'Validation failed. Please check your request data.',
            default => "Request failed with status code {$statusCode}.",
        };
    }

    /**
     * Decode JSON response body
     *
     * @param string $body Response body
     * @return array<string, mixed> Decoded response data
     * @throws \TouchEstate\Sdk\Exception\TouchEstateException If JSON decoding fails
     */
    private function decodeResponse(string $body): array
    {
        if (empty($body)) {
            return [];
        }

        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            return is_array($data) ? $data : [];
        } catch (\JsonException $e) {
            throw new \TouchEstate\Sdk\Exception\TouchEstateException(
                'Failed to decode JSON response: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * Get current timestamp in ISO 8601 format (yyyyMMddTHHmmssZ)
     *
     * Example: 20260215T140626Z
     *
     * @return string UTC timestamp
     */
    private function getTimestamp(): string
    {
        return gmdate('Ymd\THis\Z');
    }

    /**
     * Builds host header with port if non-standard
     *
     * For standard ports (80 for HTTP, 443 for HTTPS), returns just the host.
     * For non-standard ports, includes the port number (e.g., "localhost:5100").
     *
     * This is critical for signature calculation - the host header MUST match
     * exactly what the server expects, including port for non-standard ports.
     *
     * @return string Host header value (e.g., "api.touchestate.am" or "localhost:5100")
     * @throws \InvalidArgumentException If base URL is invalid
     */
    private function buildHostHeader(): string
    {
        $urlParts = parse_url($this->baseUrl);

        if (!isset($urlParts['host'])) {
            throw new \InvalidArgumentException('Invalid base URL: missing host');
        }

        $host = $urlParts['host'];
        $port = $urlParts['port'] ?? null;
        $scheme = $urlParts['scheme'] ?? 'https';

        // Include port only if it's not the default for the scheme
        $defaultPort = ($scheme === 'https') ? 443 : 80;
        if ($port !== null && $port !== $defaultPort) {
            return sprintf('%s:%d', $host, $port);
        }

        return $host;
    }
}
