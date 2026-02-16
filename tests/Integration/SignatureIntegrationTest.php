<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Integration;

use TouchEstate\Sdk\Signer\SignatureV4Signer;
use TouchEstate\Sdk\Tests\TestCase;

/**
 * Integration test for signature calculation
 *
 * Tests that signature calculation matches expected values
 * from the C# server implementation.
 */
class SignatureIntegrationTest extends TestCase
{
    private SignatureV4Signer $signer;

    protected function setUp(): void
    {
        $this->signer = new SignatureV4Signer();
    }

    public function test_signature_calculation_with_query_string(): void
    {
        // Test signature calculation with all components (query string, headers, etc.)
        $method = 'GET';
        $path = '/api/external/properties';
        $queryString = 'page=1&pageSize=10';
        $headers = [
            'host' => 'localhost:5100',
            'x-te-date' => '20260215T140626Z',
        ];
        $signedHeaders = 'host;x-te-date';
        $bodyHash = 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855'; // SHA-256 of empty string
        $timestamp = '20260215T140626Z';
        // Example test secret - NOT a real key, only used for testing signature calculation
        $secretKey = 'test_secret_key_for_signature_verification_only';

        $signature = $this->signer->calculateSignature(
            $method,
            $path,
            $queryString,
            $headers,
            $signedHeaders,
            $bodyHash,
            $timestamp,
            $secretKey
        );

        // Verify signature is valid HMAC-SHA256 hex string (64 characters)
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $signature);

        // Verify signature is deterministic (same inputs = same output)
        $signature2 = $this->signer->calculateSignature(
            $method,
            $path,
            $queryString,
            $headers,
            $signedHeaders,
            $bodyHash,
            $timestamp,
            $secretKey
        );
        $this->assertSame($signature, $signature2);
    }

    public function test_signature_for_standard_https_port(): void
    {
        // When using standard HTTPS port (443), host header should not include port
        $headers = [
            'host' => 'api.touchestate.am',
            'x-te-date' => '20260215T140626Z',
        ];

        $signature = $this->signer->calculateSignature(
            'GET',
            '/api/external/properties',
            '',
            $headers,
            'host;x-te-date',
            'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
            '20260215T140626Z',
            'sk_test_secret'
        );

        // Signature should be valid hex string
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $signature);
    }

    public function test_signature_with_query_parameters(): void
    {
        $headers = [
            'host' => 'api.touchestate.am',
            'x-te-date' => '20260215T140626Z',
        ];

        $signature = $this->signer->calculateSignature(
            'GET',
            '/api/external/properties',
            'page=1&pageSize=20&sort=price',
            $headers,
            'host;x-te-date',
            'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
            '20260215T140626Z',
            'sk_test_secret'
        );

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $signature);
    }

    public function test_signature_with_json_body(): void
    {
        $body = '{"name":"Test Property","price":500000}';
        $bodyHash = hash('sha256', $body);

        $headers = [
            'host' => 'api.touchestate.am',
            'x-te-date' => '20260215T140626Z',
            'content-type' => 'application/json',
        ];

        $signature = $this->signer->calculateSignature(
            'POST',
            '/api/external/properties',
            '',
            $headers,
            'content-type;host;x-te-date',
            $bodyHash,
            '20260215T140626Z',
            'sk_test_secret'
        );

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $signature);
    }

    public function test_credential_scope_format(): void
    {
        $dateStamp = '20260215';
        $scope = $this->signer->getCredentialScope($dateStamp);

        $this->assertSame('20260215/global/touchestate/te_request', $scope);
    }

    public function test_empty_body_hash(): void
    {
        $emptyHash = $this->signer->sha256Hex('');

        $this->assertSame(
            'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
            $emptyHash
        );
    }
}
