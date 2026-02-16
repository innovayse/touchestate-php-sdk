<?php

/**
 * Comprehensive TouchEstate SDK Test
 * Tests all available API endpoints
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use TouchEstate\Sdk\TouchEstateClient;
use TouchEstate\Sdk\Exception\TouchEstateException;

// ANSI color codes
$GREEN = "\033[0;32m";
$RED = "\033[0;31m";
$YELLOW = "\033[1;33m";
$BLUE = "\033[0;34m";
$CYAN = "\033[0;36m";
$RESET = "\033[0m";

function success($message) {
    global $GREEN, $RESET;
    echo "{$GREEN}✓{$RESET} {$message}\n";
}

function error($message) {
    global $RED, $RESET;
    echo "{$RED}✗{$RESET} {$message}\n";
}

function info($message) {
    global $CYAN, $RESET;
    echo "{$CYAN}ℹ{$RESET} {$message}\n";
}

function section($title) {
    global $BLUE, $RESET;
    echo "\n{$BLUE}═══════════════════════════════════════════════════════════════{$RESET}\n";
    echo "{$BLUE}  {$title}{$RESET}\n";
    echo "{$BLUE}═══════════════════════════════════════════════════════════════{$RESET}\n\n";
}

try {
    // Initialize client
    $client = new TouchEstateClient([
        'public_key' => getenv('TOUCHESTATE_PUBLIC_KEY') ?: 'pk_live_your_key',
        'secret_key' => getenv('TOUCHESTATE_SECRET_KEY') ?: 'sk_live_your_key',
        'base_url' => getenv('TOUCHESTATE_API_URL') ?: 'http://localhost:5100',
    ]);

    info("TouchEstate SDK initialized");
    info("API URL: " . (getenv('TOUCHESTATE_API_URL') ?: 'http://localhost:5100'));

    $totalTests = 0;
    $passedTests = 0;

    // Variables to store data for subsequent tests
    $properties = null;
    $contacts = null;
    $testPropertySlug = null;
    $testContactId = null;

    // ==========================================
    // Test 1: Organization Info
    // ==========================================
    section("TEST 1: Organization Information");
    try {
        $org = $client->organizations()->retrieve();
        success("Organization retrieved");
        echo "   • Name: {$org['name']}\n";
        echo "   • Slug: {$org['slug']}\n";
        echo "   • Timezone: {$org['timezone']}\n";
        echo "   • Active: " . ($org['isActive'] ? 'Yes' : 'No') . "\n";
        echo "   • Created: {$org['createdAt']}\n";
        $passedTests++;
    } catch (Exception $e) {
        error("Organization test failed: {$e->getMessage()}");
    }
    $totalTests++;

    // ==========================================
    // Test 2: Properties List
    // ==========================================
    section("TEST 2: Properties List");
    try {
        $properties = $client->properties()->list([
            'page' => 1,
            'pageSize' => 5
        ]);
        success("Properties listed");
        echo "   • Total: {$properties['totalCount']}\n";
        echo "   • Page: " . ($properties['page'] ?? 1) . "/" . ($properties['totalPages'] ?? '?') . "\n";
        echo "   • Items: " . count($properties['items']) . "\n";

        if (!empty($properties['items'])) {
            echo "   • First property: {$properties['items'][0]['title']}\n";
            $testPropertySlug = $properties['items'][0]['slug'] ?? null;
        }
        $passedTests++;
    } catch (Exception $e) {
        error("Properties list test failed: {$e->getMessage()}");
    }
    $totalTests++;

    // ==========================================
    // Test 3: Single Property
    // ==========================================
    if ($testPropertySlug) {
        section("TEST 3: Get Single Property by Slug");
        try {
            $property = $client->properties()->retrieve($testPropertySlug);
            success("Property retrieved");
            echo "   • Slug: {$property['slug']}\n";
            echo "   • Title: {$property['title']}\n";
            echo "   • Type: {$property['propertyType']}\n";
            echo "   • Status: {$property['status']}\n";
            if (isset($property['price'])) {
                echo "   • Price: {$property['price']} {$property['currency']}\n";
            }
            $passedTests++;
        } catch (Exception $e) {
            error("Single property test failed: {$e->getMessage()}");
        }
        $totalTests++;
    }

    // ==========================================
    // Test 4: Contacts List
    // ==========================================
    section("TEST 4: Contacts List");
    try {
        $contacts = $client->contacts()->list([
            'page' => 1,
            'pageSize' => 5
        ]);
        success("Contacts listed");
        echo "   • Total: {$contacts['totalCount']}\n";
        echo "   • Page: " . ($contacts['page'] ?? 1) . "/" . ($contacts['totalPages'] ?? '?') . "\n";
        echo "   • Items: " . count($contacts['items']) . "\n";

        if (!empty($contacts['items'])) {
            $contact = $contacts['items'][0];
            echo "   • First contact: {$contact['firstName']} {$contact['lastName']}\n";
            $testContactId = $contact['id'] ?? null;
        }
        $passedTests++;
    } catch (Exception $e) {
        error("Contacts list test failed: {$e->getMessage()}");
    }
    $totalTests++;

    // ==========================================
    // Test 5: Property Reviews List
    // ==========================================
    if ($testPropertySlug) {
        section("TEST 5: Property Reviews List");
        try {
            $reviews = $client->reviews()->list($testPropertySlug);
            success("Reviews retrieved");
            echo "   • Total: {$reviews['totalCount']}\n";
            echo "   • Items: " . count($reviews['items']) . "\n";

            if (!empty($reviews['items'])) {
                $review = $reviews['items'][0];
                echo "   • First review: {$review['authorName']}\n";
                echo "   • Rating: {$review['rating']}/5\n";
            }
            $passedTests++;
        } catch (Exception $e) {
            error("Reviews list test failed: {$e->getMessage()}");
        }
        $totalTests++;
    }

    // ==========================================
    // Test 6: Review Statistics
    // ==========================================
    if ($testPropertySlug) {
        section("TEST 6: Review Statistics");
        try {
            $stats = $client->reviews()->statistics($testPropertySlug);
            success("Review statistics retrieved");
            echo "   • Total Reviews: {$stats['totalCount']}\n";
            echo "   • Average Rating: {$stats['averageRating']}/5\n";
            if (isset($stats['verifiedPurchaseCount'])) {
                echo "   • Verified Purchases: {$stats['verifiedPurchaseCount']}\n";
            }
            if (isset($stats['recommendationPercentage'])) {
                echo "   • Recommendation Rate: {$stats['recommendationPercentage']}%\n";
            }
            $passedTests++;
        } catch (Exception $e) {
            error("Review statistics test failed: {$e->getMessage()}");
        }
        $totalTests++;
    }

    // ==========================================
    // Test 7: Platform Statistics
    // ==========================================
    section("TEST 7: Platform Statistics");
    try {
        $stats = $client->properties()->stats();
        success("Platform statistics retrieved");
        echo "   • Properties Listed: {$stats['propertiesListed']}\n";
        if (isset($stats['happyClients'])) {
            echo "   • Happy Clients: {$stats['happyClients']}\n";
        }
        if (isset($stats['citiesCovered'])) {
            echo "   • Cities Covered: {$stats['citiesCovered']}\n";
        }
        if (isset($stats['satisfactionRate'])) {
            echo "   • Satisfaction Rate: {$stats['satisfactionRate']}%\n";
        }
        $passedTests++;
    } catch (Exception $e) {
        error("Platform statistics test failed: {$e->getMessage()}");
    }
    $totalTests++;

    // ==========================================
    // Test 8: Similar Properties
    // ==========================================
    if ($testPropertySlug) {
        section("TEST 8: Similar Properties");
        try {
            $similar = $client->properties()->similar($testPropertySlug, 5);
            success("Similar properties retrieved");
            echo "   • Count: " . count($similar) . "\n";

            if (!empty($similar)) {
                echo "   • First similar property: {$similar[0]['title']}\n";
                if (isset($similar[0]['similarityScore'])) {
                    echo "   • Similarity score: {$similar[0]['similarityScore']}%\n";
                }
            }
            $passedTests++;
        } catch (Exception $e) {
            error("Similar properties test failed: {$e->getMessage()}");
        }
        $totalTests++;
    }

    // ==========================================
    // Test 9: Single Contact
    // ==========================================
    if ($testContactId) {
        section("TEST 9: Get Single Contact by ID");
        try {
            $contact = $client->contacts()->retrieve($testContactId);
            success("Contact retrieved");
            echo "   • ID: {$contact['id']}\n";
            echo "   • Name: {$contact['firstName']} {$contact['lastName']}\n";
            if (isset($contact['email'])) {
                echo "   • Email: {$contact['email']}\n";
            }
            if (isset($contact['phone'])) {
                echo "   • Phone: {$contact['phone']}\n";
            }
            $passedTests++;
        } catch (Exception $e) {
            error("Single contact test failed: {$e->getMessage()}");
        }
        $totalTests++;
    }

    // ==========================================
    // Final Results
    // ==========================================
    section("TEST RESULTS");

    $percentage = round(($passedTests / $totalTests) * 100, 1);

    echo "Total Tests:  {$totalTests}\n";
    echo "Passed:       {$GREEN}{$passedTests}{$RESET}\n";
    echo "Failed:       " . ($totalTests - $passedTests) . "\n";
    echo "Success Rate: {$percentage}%\n";

    if ($passedTests === $totalTests) {
        echo "\n{$GREEN}🎉 All tests passed successfully!{$RESET}\n";
        exit(0);
    } else {
        echo "\n{$YELLOW}⚠ Some tests failed. Check the output above.{$RESET}\n";
        exit(1);
    }

} catch (TouchEstateException $e) {
    error("SDK Error: {$e->getMessage()}");
    echo "Type: " . get_class($e) . "\n";

    if (method_exists($e, 'getHttpStatusCode')) {
        echo "HTTP Status: {$e->getHttpStatusCode()}\n";
    }

    exit(1);
} catch (Exception $e) {
    error("Unexpected error: {$e->getMessage()}");
    exit(1);
}
