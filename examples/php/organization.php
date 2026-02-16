<?php

/**
 * Organization Information Example
 *
 * Demonstrates how to retrieve organization information using the TouchEstate SDK.
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use TouchEstate\Sdk\TouchEstateClient;
use TouchEstate\Sdk\Exception\TouchEstateException;

try {
    // Initialize client with your API credentials
    $client = new TouchEstateClient([
        'public_key' => getenv('TOUCHESTATE_PUBLIC_KEY') ?: 'pk_test_your_key_here',
        'secret_key' => getenv('TOUCHESTATE_SECRET_KEY') ?: 'sk_test_your_key_here',
        'base_url' => getenv('TOUCHESTATE_API_URL') ?: 'http://localhost:5100',
    ]);

    echo "==========================================\n";
    echo "TouchEstate SDK - Organization Example\n";
    echo "==========================================\n\n";

    // Get organization information
    echo "Fetching organization information...\n\n";
    $organization = $client->organizations()->retrieve();

    echo "Organization Details:\n";
    echo "-------------------\n";
    echo sprintf("ID: %s\n", $organization['id']);
    echo sprintf("Name: %s\n", $organization['name']);
    echo sprintf("Slug: %s\n", $organization['slug'] ?? 'N/A');
    echo sprintf("Description: %s\n", $organization['description'] ?? 'N/A');
    echo sprintf("Timezone: %s\n", $organization['timezone']);
    echo sprintf("Default Commission: %s%%\n", $organization['defaultCommissionPercent'] ?? 'N/A');
    echo sprintf("Status: %s\n", $organization['isActive'] ? 'Active' : 'Inactive');
    echo sprintf("Created: %s\n", $organization['createdAt']);

    if (!empty($organization['logoUrl'])) {
        echo sprintf("Logo URL: %s\n", $organization['logoUrl']);
    }

    echo "\n✓ Organization information retrieved successfully!\n\n";

    // Alternative usage with info() alias
    echo "Using info() alias method...\n";
    $orgInfo = $client->organizations()->info();
    echo sprintf("Organization Name: %s\n", $orgInfo['name']);

    echo "\n";
    echo "==========================================\n";
    echo "Use Cases:\n";
    echo "==========================================\n";
    echo "• Display organization branding in apps\n";
    echo "• Sync organization settings\n";
    echo "• Validate organization configuration\n";
    echo "• Show organization details in CRM\n";
    echo "\n";

} catch (TouchEstateException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Type: " . get_class($e) . "\n";

    if (method_exists($e, 'getHttpStatusCode')) {
        echo "HTTP Status: " . $e->getHttpStatusCode() . "\n";
    }

    exit(1);
} catch (\Exception $e) {
    echo "Unexpected error: " . $e->getMessage() . "\n";
    exit(1);
}
