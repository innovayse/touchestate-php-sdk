<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Signer;

/**
 * Interface for request signature calculators
 *
 * Defines the contract for implementing signature algorithms.
 * The default implementation is SignatureV4Signer (TE-SigV4).
 *
 * Custom implementations can be provided to TouchEstateClient via config:
 * ```php
 * $client = new TouchEstateClient([
 *     'public_key' => 'pk_test_123',
 *     'secret_key' => 'sk_test_secret',
 *     'signer' => new CustomSigner(), // Must implement SignerInterface
 * ]);
 * ```
 */
interface SignerInterface
{
    /**
     * Calculate signature for HTTP request
     *
     * @param string $method HTTP method (GET, POST, etc.)
     * @param string $path Request path
     * @param string $queryString Query string
     * @param array<string, string> $headers Request headers
     * @param string $signedHeaders Semicolon-separated list of signed header names
     * @param string $bodyHash SHA-256 hash of request body (hex)
     * @param string $timestamp Request timestamp (ISO 8601: yyyyMMddTHHmmssZ)
     * @param string $secretKey Secret access key
     * @return string Calculated signature (hex)
     */
    public function calculateSignature(
        string $method,
        string $path,
        string $queryString,
        array $headers,
        string $signedHeaders,
        string $bodyHash,
        string $timestamp,
        string $secretKey
    ): string;

    /**
     * Calculate SHA-256 hash of data
     *
     * @param string $data Data to hash
     * @return string Lowercase hex string of SHA-256 hash
     */
    public function sha256Hex(string $data): string;

    /**
     * Get credential scope for given date
     *
     * @param string $dateStamp Date in YYYYMMDD format
     * @return string Credential scope (date/region/service/request)
     */
    public function getCredentialScope(string $dateStamp): string;
}
