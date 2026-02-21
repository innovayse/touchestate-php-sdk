<?php

/**
 * Workspace Information Example
 *
 * Demonstrates how to retrieve workspace information using the TouchEstate SDK.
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
    echo "TouchEstate SDK - Workspace Example\n";
    echo "==========================================\n\n";

    // Get workspace information
    echo "Fetching workspace information...\n\n";
    $workspace = $client->workspace()->retrieve();

    echo "Workspace Details:\n";
    echo "-------------------\n";
    echo sprintf("ID: %s\n", $workspace['id']);
    echo sprintf("Name: %s\n", $workspace['name']);
    echo sprintf("Slug: %s\n", $workspace['slug'] ?? 'N/A');
    echo sprintf("Description: %s\n", $workspace['description'] ?? 'N/A');
    echo sprintf("Timezone: %s\n", $workspace['timezone']);
    echo sprintf("Default Commission: %s%%\n", $workspace['defaultCommissionPercent'] ?? 'N/A');
    echo sprintf("Status: %s\n", $workspace['isActive'] ? 'Active' : 'Inactive');
    echo sprintf("Created: %s\n", $workspace['createdAt']);

    if (!empty($workspace['logoUrl'])) {
        echo sprintf("Logo URL: %s\n", $workspace['logoUrl']);
    }

    echo "\n✓ Workspace information retrieved successfully!\n\n";

    // Alternative usage with info() alias
    echo "Using info() alias method...\n";
    $wsInfo = $client->workspace()->info();
    echo sprintf("Workspace Name: %s\n", $wsInfo['name']);

    echo "\n";
    echo "==========================================\n";
    echo "Use Cases:\n";
    echo "==========================================\n";
    echo "• Display workspace branding in apps\n";
    echo "• Sync workspace settings\n";
    echo "• Validate workspace configuration\n";
    echo "• Show workspace details in CRM\n";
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
