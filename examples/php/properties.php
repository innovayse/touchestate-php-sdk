<?php

/**
 * Properties Example
 *
 * Shows how to work with properties using the SDK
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

// Example 1: List properties with pagination
try {
    echo "═══════════════════════════════════════════\n";
    echo " Example 1: List Properties\n";
    echo "═══════════════════════════════════════════\n\n";

    $properties = $client->properties()->list([
        'page' => 1,
        'pageSize' => 10,
    ]);

    echo "Found {$properties['totalCount']} total properties\n";
    echo "Showing page {$properties['pageNumber']} of {$properties['totalPages']}\n\n";

    foreach ($properties['items'] as $property) {
        echo "─────────────────────────────────────────\n";
        echo "Title: {$property['title']}\n";
        echo "Type: {$property['propertyType']} - {$property['transactionType']}\n";
        echo "Price: {$property['price']} {$property['currency']}\n";
        echo "Location: {$property['city']}";
        if (!empty($property['district'])) {
            echo ", {$property['district']}";
        }
        echo "\n";
        echo "Slug: {$property['slug']}\n\n";
    }

} catch (AuthenticationException $e) {
    echo "ERROR: Authentication failed - {$e->getMessage()}\n";
    echo "Please check your API credentials.\n";
    exit(1);

} catch (RateLimitException $e) {
    echo "WARNING: Rate limit exceeded - {$e->getMessage()}\n";
    echo "Please wait before making more requests.\n";
    exit(1);

} catch (InvalidRequestException $e) {
    echo "ERROR: Invalid request - {$e->getMessage()}\n";
    exit(1);

} catch (ServerException $e) {
    echo "ERROR: Server error - {$e->getMessage()}\n";
    exit(1);
}

// Example 2: Get single property by slug
try {
    if (!empty($properties['items'])) {
        echo "\n═══════════════════════════════════════════\n";
        echo " Example 2: Get Property by Slug\n";
        echo "═══════════════════════════════════════════\n\n";

        $slug = $properties['items'][0]['slug'];

        echo "Fetching property: {$slug}\n\n";

        $property = $client->properties()->retrieve($slug);

        echo "─────────────────────────────────────────\n";
        echo "Title: {$property['title']}\n";
        echo "Type: {$property['propertyType']} ({$property['transactionType']})\n";
        echo "Status: {$property['status']}\n";
        echo "Price: {$property['price']} {$property['currency']}\n";
        echo "Location: {$property['city']}, {$property['district']}\n";
        echo "Address: {$property['address']}\n";
        echo "\nDescription:\n" . substr($property['description'], 0, 200) . "...\n";

        if (!empty($property['features'])) {
            echo "\nFeatures:\n";
            foreach (array_slice($property['features'], 0, 5) as $feature) {
                echo "  • {$feature}\n";
            }
        }

        if (!empty($property['amenities'])) {
            echo "\nAmenities: " . implode(', ', array_slice($property['amenities'], 0, 5));
            if (count($property['amenities']) > 5) {
                echo " and " . (count($property['amenities']) - 5) . " more";
            }
            echo "\n";
        }

        if (!empty($property['media'])) {
            echo "\nMedia: {$property['mediaCount']} photos/videos\n";
        }

        echo "\nAssigned Agent: {$property['assignedAgent']['firstName']} {$property['assignedAgent']['lastName']}\n";
        echo "Contact: {$property['assignedAgent']['email']}\n";
    }

} catch (InvalidRequestException $e) {
    echo "ERROR: Property not found - {$e->getMessage()}\n";
} catch (\Exception $e) {
    echo "ERROR: {$e->getMessage()}\n";
}

// Example 3: Filtering properties
try {
    echo "\n\n═══════════════════════════════════════════\n";
    echo " Example 3: Filter Properties\n";
    echo "═══════════════════════════════════════════\n\n";

    $filtered = $client->properties()->list([
        'page' => 1,
        'pageSize' => 5,
        // Add filters here when available
        // 'propertyType' => 'Apartment',
        // 'transactionType' => 'Sale',
        // 'minPrice' => 100000,
        // 'maxPrice' => 500000,
    ]);

    echo "Found {$filtered['totalCount']} properties matching filters\n\n";

    foreach ($filtered['items'] as $property) {
        echo "• {$property['title']} - {$property['price']} {$property['currency']}\n";
    }

} catch (\Exception $e) {
    echo "ERROR: {$e->getMessage()}\n";
}

// Example 4: Get platform statistics
try {
    echo "\n\n═══════════════════════════════════════════\n";
    echo " Example 4: Platform Statistics\n";
    echo "═══════════════════════════════════════════\n\n";

    $stats = $client->properties()->stats();

    echo "─────────────────────────────────────────\n";
    echo "Properties Listed: {$stats['propertiesListed']}\n";
    echo "Happy Clients: {$stats['happyClients']}\n";
    echo "Cities Covered: {$stats['citiesCovered']}\n";
    echo "Satisfaction Rate: {$stats['satisfactionRate']}%\n";

} catch (\Exception $e) {
    echo "ERROR: {$e->getMessage()}\n";
}

// Example 5: Get similar properties
try {
    if (!empty($properties['items'])) {
        echo "\n\n═══════════════════════════════════════════\n";
        echo " Example 5: Similar Properties\n";
        echo "═══════════════════════════════════════════\n\n";

        $slug = $properties['items'][0]['slug'];

        echo "Finding properties similar to: {$slug}\n\n";

        $similar = $client->properties()->similar($slug, 5);

        echo "Found " . count($similar) . " similar properties\n\n";

        foreach ($similar as $property) {
            echo "─────────────────────────────────────────\n";
            echo "Title: {$property['title']}\n";
            echo "Type: {$property['propertyType']} - {$property['transactionType']}\n";
            echo "Price: {$property['price']} {$property['currency']}\n";
            echo "Location: {$property['city']}";
            if (!empty($property['district'])) {
                echo ", {$property['district']}";
            }
            echo "\n";
            echo "Area: {$property['areaTotal']} m²\n";
            echo "Rooms: {$property['rooms']}, Bedrooms: {$property['bedrooms']}\n\n";
        }
    }

} catch (\Exception $e) {
    echo "ERROR: {$e->getMessage()}\n";
}

echo "\n" . str_repeat("═", 45) . "\n";
echo "Done!\n";
