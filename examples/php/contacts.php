<?php

/**
 * Contacts Example
 *
 * Shows how to work with contacts using the SDK
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use TouchEstate\Sdk\TouchEstateClient;
use TouchEstate\Sdk\Exception\AuthenticationException;
use TouchEstate\Sdk\Exception\RateLimitException;
use TouchEstate\Sdk\Exception\InvalidRequestException;
use TouchEstate\Sdk\Exception\ServerException;

// Initialize client
$client = new TouchEstateClient([
    'public_key' => getenv('TOUCHESTATE_PUBLIC_KEY') ?: 'pk_live_your_key',
    'secret_key' => getenv('TOUCHESTATE_SECRET_KEY') ?: 'sk_live_your_key',
    'base_url' => getenv('TOUCHESTATE_BASE_URL') ?: 'https://api.touchestate.am',
]);

// Example 1: List contacts with pagination
try {
    echo "═══════════════════════════════════════════\n";
    echo " Example 1: List Contacts\n";
    echo "═══════════════════════════════════════════\n\n";

    $contacts = $client->contacts()->list([
        'page' => 1,
        'pageSize' => 10,
    ]);

    echo "Found {$contacts['totalCount']} total contacts\n";
    echo "Showing page {$contacts['pageNumber']} of {$contacts['totalPages']}\n\n";

    foreach ($contacts['items'] as $contact) {
        echo "─────────────────────────────────────────\n";
        echo "Name: {$contact['firstName']} {$contact['lastName']}\n";
        echo "Email: {$contact['email']}\n";

        if (!empty($contact['phone'])) {
            echo "Phone: {$contact['phone']}\n";
        }

        if (!empty($contact['company'])) {
            echo "Company: {$contact['company']}\n";
        }

        if (!empty($contact['contactType'])) {
            echo "Type: {$contact['contactType']}\n";
        }

        echo "\n";
    }

} catch (AuthenticationException $e) {
    echo "ERROR: Authentication failed - {$e->getMessage()}\n";
    exit(1);

} catch (RateLimitException $e) {
    echo "WARNING: Rate limit exceeded - {$e->getMessage()}\n";
    exit(1);

} catch (InvalidRequestException $e) {
    echo "ERROR: Invalid request - {$e->getMessage()}\n";
    exit(1);

} catch (ServerException $e) {
    echo "ERROR: Server error - {$e->getMessage()}\n";
    exit(1);

} catch (\Exception $e) {
    echo "ERROR: {$e->getMessage()}\n";
    exit(1);
}

// Example 2: Get single contact by ID
try {
    if (!empty($contacts['items'])) {
        echo "═══════════════════════════════════════════\n";
        echo " Example 2: Get Contact by ID\n";
        echo "═══════════════════════════════════════════\n\n";

        $contactId = $contacts['items'][0]['id'];

        echo "Fetching contact: {$contactId}\n\n";

        $contact = $client->contacts()->retrieve($contactId);

        echo "─────────────────────────────────────────\n";
        echo "Full Name: {$contact['firstName']} {$contact['lastName']}\n";
        echo "Email: {$contact['email']}\n";

        if (!empty($contact['phone'])) {
            echo "Phone: {$contact['phone']}\n";
        }

        if (!empty($contact['alternativePhone'])) {
            echo "Alternative Phone: {$contact['alternativePhone']}\n";
        }

        if (!empty($contact['company'])) {
            echo "Company: {$contact['company']}\n";
        }

        if (!empty($contact['position'])) {
            echo "Position: {$contact['position']}\n";
        }

        if (!empty($contact['address'])) {
            echo "Address: {$contact['address']}\n";
        }

        if (!empty($contact['city'])) {
            echo "City: {$contact['city']}\n";
        }

        if (!empty($contact['notes'])) {
            echo "\nNotes:\n" . substr($contact['notes'], 0, 200);
            if (strlen($contact['notes']) > 200) {
                echo "...";
            }
            echo "\n";
        }

        echo "\nContact Type: {$contact['contactType']}\n";
        echo "Source: {$contact['source']}\n";
        echo "Created: {$contact['createdAt']}\n";
    }

} catch (InvalidRequestException $e) {
    echo "ERROR: Contact not found - {$e->getMessage()}\n";
} catch (\Exception $e) {
    echo "ERROR: {$e->getMessage()}\n";
}

// Example 3: Search/filter contacts
try {
    echo "\n\n═══════════════════════════════════════════\n";
    echo " Example 3: Filter Contacts\n";
    echo "═══════════════════════════════════════════\n\n";

    $filtered = $client->contacts()->list([
        'page' => 1,
        'pageSize' => 5,
        // Add filters here when available
        // 'contactType' => 'Buyer',
        // 'source' => 'Website',
        // 'search' => 'john',
    ]);

    echo "Found {$filtered['totalCount']} contacts matching filters\n\n";

    foreach ($filtered['items'] as $contact) {
        echo "• {$contact['firstName']} {$contact['lastName']} ({$contact['email']})\n";
    }

} catch (\Exception $e) {
    echo "ERROR: {$e->getMessage()}\n";
}

echo "\n" . str_repeat("═", 45) . "\n";
echo "Done!\n";
