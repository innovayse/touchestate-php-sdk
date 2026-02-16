<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Signer;

/**
 * TouchEstate Signature Version 4 (TE-SigV4) calculator.
 *
 * Implements cryptographic signature algorithm with credential scoping.
 * This ensures request authenticity and integrity by signing requests with
 * HMAC-SHA256 using derived keys scoped to date/region/service.
 *
 * Algorithm steps:
 * 1. Create canonical request (normalized representation)
 * 2. Create string to sign (with algorithm, timestamp, scope, hashed canonical request)
 * 3. Derive signing key (using key derivation function)
 * 4. Calculate signature (HMAC of string-to-sign with signing key)
 */
class SignatureV4Signer implements SignerInterface
{
    /** Algorithm identifier used in authorization header */
    private const ALGORITHM = 'TE-HMAC-SHA256';

    /** Service name for credential scoping */
    private const SERVICE = 'touchestate';

    /** Region name for credential scoping (global for TouchEstate) */
    private const REGION = 'global';

    /** Request type for credential scoping */
    private const REQUEST_TYPE = 'te_request';

    /**
     * {@inheritDoc}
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
    ): string {
        // Step 1: Create Canonical Request
        $canonicalRequest = $this->createCanonicalRequest(
            $method,
            $path,
            $queryString,
            $headers,
            $signedHeaders,
            $bodyHash
        );

        // Step 2: Create String to Sign
        $dateStamp = substr($timestamp, 0, 8); // YYYYMMDD
        $credentialScope = $this->getCredentialScope($dateStamp);
        $stringToSign = $this->createStringToSign($timestamp, $credentialScope, $canonicalRequest);

        // Step 3: Derive Signing Key
        $signingKey = $this->deriveSigningKey($secretKey, $dateStamp);

        // Step 4: Calculate Signature
        return $this->hmacSha256Hex($signingKey, $stringToSign);
    }

    /**
     * {@inheritDoc}
     */
    public function sha256Hex(string $data): string
    {
        return hash('sha256', $data);
    }

    /**
     * {@inheritDoc}
     */
    public function getCredentialScope(string $dateStamp): string
    {
        return sprintf('%s/%s/%s/%s', $dateStamp, self::REGION, self::SERVICE, self::REQUEST_TYPE);
    }

    /**
     * Creates canonical request (Step 1)
     *
     * Canonical request format:
     *   HTTPMethod\n
     *   CanonicalURI\n
     *   CanonicalQueryString\n
     *   CanonicalHeaders\n
     *   \n
     *   SignedHeaders\n
     *   HashedPayload
     *
     * @param string $method HTTP method (uppercase)
     * @param string $path Request path (URI-encoded)
     * @param string $queryString Canonical query string (sorted, encoded)
     * @param array<string, string> $headers Request headers (will be normalized)
     * @param string $signedHeaders Semicolon-separated list of signed header names
     * @param string $bodyHash SHA-256 hash of request body (hex)
     * @return string Canonical request string
     */
    private function createCanonicalRequest(
        string $method,
        string $path,
        string $queryString,
        array $headers,
        string $signedHeaders,
        string $bodyHash
    ): string {
        $canonicalHeaders = $this->buildCanonicalHeaders($headers);

        // Build canonical request with exact newline structure
        $parts = [
            strtoupper($method),
            $path,
            $queryString,
            $canonicalHeaders,
            '', // CRITICAL: Empty line separator between headers and signed header list
            $signedHeaders,
            $bodyHash,
        ];

        return implode("\n", $parts);
    }

    /**
     * Builds canonical headers string (lowercase, sorted, trimmed)
     *
     * Canonical headers format:
     *   headername1:value1\n
     *   headername2:value2\n
     *   ...
     *
     * Rules:
     * - Header names must be lowercase
     * - Headers must be sorted alphabetically by name
     * - Header values must be trimmed
     * - No trailing newline (caller adds separator)
     *
     * @param array<string, string> $headers Request headers
     * @return string Canonical headers (without trailing newline)
     */
    private function buildCanonicalHeaders(array $headers): string
    {
        // Normalize: lowercase keys, trim values
        $canonical = [];
        foreach ($headers as $key => $value) {
            $canonical[strtolower($key)] = trim($value);
        }

        // Sort alphabetically by header name
        ksort($canonical);

        // Build header lines
        $lines = [];
        foreach ($canonical as $key => $value) {
            $lines[] = $key . ':' . $value;
        }

        return implode("\n", $lines);
    }

    /**
     * Creates string to sign (Step 2)
     *
     * String to sign format:
     *   Algorithm\n
     *   RequestDateTime\n
     *   CredentialScope\n
     *   HashedCanonicalRequest
     *
     * @param string $timestamp Request timestamp in ISO 8601 format (yyyyMMddTHHmmssZ)
     * @param string $credentialScope Credential scope (date/region/service/request)
     * @param string $canonicalRequest Canonical request string
     * @return string String to sign
     */
    private function createStringToSign(
        string $timestamp,
        string $credentialScope,
        string $canonicalRequest
    ): string {
        // Hash the canonical request
        $hashedCanonicalRequest = $this->sha256Hex($canonicalRequest);

        $parts = [
            self::ALGORITHM,         // TE-HMAC-SHA256
            $timestamp,              // 20260215T140626Z
            $credentialScope,        // 20260215/global/touchestate/te_request
            $hashedCanonicalRequest, // sha256 of canonical request
        ];

        return implode("\n", $parts);
    }

    /**
     * Derives signing key using TE-SigV4 key derivation (Step 3)
     *
     * Creates scoped credential valid only for specific date/region/service.
     * This limits the impact of key compromise to a single day and service.
     *
     * Key derivation chain:
     *   kDate    = HMAC("TE4" + SecretKey, Date)
     *   kRegion  = HMAC(kDate, Region)
     *   kService = HMAC(kRegion, Service)
     *   kSigning = HMAC(kService, "te_request")
     *
     * @param string $secretKey Secret access key
     * @param string $dateStamp Date in YYYYMMDD format
     * @return string Derived signing key (binary)
     */
    private function deriveSigningKey(string $secretKey, string $dateStamp): string
    {
        // Chain HMAC operations to derive scoped signing key
        $key = $this->hmacSha256('TE4' . $secretKey, $dateStamp);
        $key = $this->hmacSha256($key, self::REGION);
        $key = $this->hmacSha256($key, self::SERVICE);

        return $this->hmacSha256($key, self::REQUEST_TYPE);
    }

    /**
     * Computes HMAC-SHA256 with binary key and returns hex string
     *
     * @param string $key HMAC key (binary)
     * @param string $data Data to sign
     * @return string Lowercase hex string of HMAC-SHA256
     */
    private function hmacSha256Hex(string $key, string $data): string
    {
        return hash_hmac('sha256', $data, $key);
    }

    /**
     * Computes HMAC-SHA256 with string or binary key
     *
     * @param string $key HMAC key
     * @param string $data Data to sign
     * @return string HMAC-SHA256 (binary)
     */
    private function hmacSha256(string $key, string $data): string
    {
        return hash_hmac('sha256', $data, $key, true);
    }
}
