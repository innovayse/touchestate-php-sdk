<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TouchEstate\Sdk\Signer\SignatureV4Signer;

class SignatureV4SignerTest extends TestCase
{
    private SignatureV4Signer $signer;

    protected function setUp(): void
    {
        $this->signer = new SignatureV4Signer();
    }

    public function test_sha256_hex_produces_correct_hash(): void
    {
        $data = 'test data';
        $expected = hash('sha256', $data);

        $result = $this->signer->sha256Hex($data);

        $this->assertSame($expected, $result);
    }

    public function test_sha256_hex_returns_lowercase(): void
    {
        $result = $this->signer->sha256Hex('test');

        $this->assertSame(strtolower($result), $result);
    }

    public function test_get_credential_scope_format(): void
    {
        $dateStamp = '20260215';
        $expected = '20260215/global/touchestate/te_request';

        $result = $this->signer->getCredentialScope($dateStamp);

        $this->assertSame($expected, $result);
    }

    public function test_calculate_signature_returns_hex_string(): void
    {
        $signature = $this->signer->calculateSignature(
            'GET',
            '/api/external/properties',
            '',
            ['host' => 'api.touchestate.am', 'x-te-date' => '20260215T120000Z'],
            'host;x-te-date',
            hash('sha256', ''),
            '20260215T120000Z',
            'sk_test_secret'
        );

        // Signature should be a 64-character hex string
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $signature);
    }

    public function test_signature_is_deterministic(): void
    {
        $params = [
            'GET',
            '/api/external/properties',
            '',
            ['host' => 'api.touchestate.am', 'x-te-date' => '20260215T120000Z'],
            'host;x-te-date',
            hash('sha256', ''),
            '20260215T120000Z',
            'sk_test_secret'
        ];

        $signature1 = $this->signer->calculateSignature(...$params);
        $signature2 = $this->signer->calculateSignature(...$params);

        $this->assertSame($signature1, $signature2);
    }

    public function test_signature_changes_with_different_secret(): void
    {
        $baseParams = [
            'GET',
            '/api/external/properties',
            '',
            ['host' => 'api.touchestate.am', 'x-te-date' => '20260215T120000Z'],
            'host;x-te-date',
            hash('sha256', ''),
            '20260215T120000Z',
        ];

        $signature1 = $this->signer->calculateSignature(...$baseParams, secretKey: 'sk_test_secret1');
        $signature2 = $this->signer->calculateSignature(...$baseParams, secretKey: 'sk_test_secret2');

        $this->assertNotSame($signature1, $signature2);
    }
}
