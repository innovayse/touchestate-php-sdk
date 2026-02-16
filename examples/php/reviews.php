<?php

/**
 * Property Reviews Example
 *
 * Shows how to work with property reviews using the SDK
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

// First, get a property to work with
try {
    echo "Fetching properties to get a property slug...\n";

    $properties = $client->properties()->list([
        'page' => 1,
        'pageSize' => 1,
    ]);

    if (empty($properties['items'])) {
        echo "No properties found. Please add some properties first.\n";
        exit(0);
    }

    $property = $properties['items'][0];
    $propertySlug = $property['slug'];

    echo "Using property: {$property['title']} (Slug: {$propertySlug})\n\n";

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

// Example 1: Get review statistics
try {
    echo "Fetching review statistics...\n";

    $stats = $client->reviews()->statistics($propertySlug);

    echo "Total Reviews: {$stats['totalReviews']}\n";
    echo "Average Rating: {$stats['averageRating']}/5\n";
    echo "Recommendation Rate: {$stats['recommendationRate']}%\n\n";

    if (!empty($stats['ratingDistribution'])) {
        echo "Rating Distribution:\n";
        foreach ($stats['ratingDistribution'] as $rating => $count) {
            echo "  {$rating} stars: {$count} reviews\n";
        }
        echo "\n";
    }

} catch (InvalidRequestException $e) {
    echo "No reviews found for this property\n\n";
} catch (\Exception $e) {
    echo "ERROR: {$e->getMessage()}\n\n";
}

// Example 2: List reviews with pagination
try {
    echo "Fetching reviews (page 1)...\n";

    $reviews = $client->reviews()->list($propertySlug, [
        'page' => 1,
        'pageSize' => 5,
    ]);

    echo "Found {$reviews['totalCount']} reviews\n\n";

    foreach ($reviews['items'] as $review) {
        echo "─────────────────────────────────────────\n";
        echo "Rating: {$review['rating']}/5 stars\n";
        echo "By: {$review['authorName']}";
        if ($review['isVerifiedPurchase']) {
            echo " ✓ Verified Purchase";
        }
        echo "\n";
        echo "Date: {$review['createdAt']}\n";
        echo "\nReview:\n{$review['comment']}\n";

        if ($review['wouldRecommend']) {
            echo "\n👍 Would recommend this property\n";
        }

        if (!empty($review['replies'])) {
            echo "\nReplies: {$review['repliesCount']}\n";
        }
        echo "\n";
    }

    // Show pagination info
    if ($reviews['totalPages'] > 1) {
        echo "─────────────────────────────────────────\n";
        echo "Page {$reviews['pageNumber']} of {$reviews['totalPages']}\n";
        echo "Showing {$reviews['pageSize']} reviews per page\n";
    }

} catch (InvalidRequestException $e) {
    echo "No reviews found for this property\n";
} catch (\Exception $e) {
    echo "ERROR: {$e->getMessage()}\n";
}
