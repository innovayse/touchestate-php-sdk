# TouchEstate SDK - Examples

This directory contains usage examples for the TouchEstate SDK.

## Directory Structure

```
examples/
├── laravel/
│   ├── PropertyController.php    # Laravel properties controller
│   └── ReviewsController.php     # Laravel reviews controller
├── php/
│   ├── standalone.php            # Quick start example (all features)
│   ├── properties.php            # Properties examples
│   ├── contacts.php              # Contacts examples
│   └── reviews.php               # Reviews examples
├── run.sh                        # Quick start script
├── .env.example                  # Environment configuration template
└── README.md                     # This file
```

## Files

### Laravel Examples

#### 1. `laravel/PropertyController.php`
Complete properties controller showing:
- ✅ Using Facade (`TouchEstate::properties()->list()`)
- ✅ Using Dependency Injection
- ✅ Error handling with Laravel Log
- ✅ Returning views and JSON responses

#### 2. `laravel/ReviewsController.php`
Complete reviews controller showing:
- ✅ Fetching review statistics
- ✅ Listing reviews with pagination
- ✅ API endpoints for reviews
- ✅ Error handling and logging

**Usage:** Copy code into your Laravel controllers and adapt to your needs.

### Standalone PHP Examples

#### 3. `php/standalone.php`
**Comprehensive API Test Suite** - Tests all available endpoints:
- ✅ Organization information retrieval
- ✅ Properties list with pagination
- ✅ Single property by slug
- ✅ Contacts list with pagination
- ✅ Property reviews list
- ✅ Review statistics
- ✅ Platform statistics
- ✅ Similar properties
- ✅ Single contact by ID
- ✅ Complete error handling with colored output
- ✅ Test results summary with pass/fail statistics

**Run:** `./run.sh` or `php php/standalone.php`

#### 4. `php/properties.php`
**Properties focused example:**
- ✅ List properties with pagination
- ✅ Get property by slug (detailed info)
- ✅ Filtering properties
- ✅ Display property features, amenities, media

**Run:** `php php/properties.php`

#### 5. `php/contacts.php`
**Contacts focused example:**
- ✅ List contacts with pagination
- ✅ Get contact by ID (detailed info)
- ✅ Filter/search contacts

**Run:** `php php/contacts.php`

#### 6. `php/reviews.php`
**Reviews focused example:**
- ✅ Get review statistics (rating, distribution)
- ✅ List reviews with pagination
- ✅ Display verified purchases
- ✅ Show review replies

**Run:** `php php/reviews.php`

### Configuration

#### 7. `run.sh`
Shell script to run the comprehensive test suite with `.env` configuration:
- ✅ Loads credentials from `.env` file automatically
- ✅ Validates API key configuration
- ✅ Runs the comprehensive test suite (`php/standalone.php`)
- ✅ Provides helpful error messages for missing configuration

**Usage:**
```bash
cd sdk/laravel/examples
./run.sh
```

#### 8. `.env` / `.env.example`
Environment configuration for API credentials:

```bash
# API Credentials (get from Settings → Access Keys)
TOUCHESTATE_PUBLIC_KEY=pk_live_xxx
TOUCHESTATE_SECRET_KEY=sk_live_xxx

# API Base URL
TOUCHESTATE_BASE_URL=http://localhost:5100

# Or production:
# TOUCHESTATE_BASE_URL=https://api.touchestate.am
```

**Setup:**
```bash
# Option 1: Using run.sh (recommended)
cd sdk/laravel/examples
cp .env.example .env
nano .env  # Add your credentials
./run.sh

# Option 2: Manual environment variables
export TOUCHESTATE_PUBLIC_KEY=pk_live_xxx
export TOUCHESTATE_SECRET_KEY=sk_live_xxx
export TOUCHESTATE_BASE_URL=http://localhost:5100
php php/standalone.php
```

## Quick Start

### Testing the SDK

The fastest way to test the SDK is using the comprehensive test suite:

```bash
cd sdk/laravel/examples

# 1. Configure your credentials
cp .env.example .env
nano .env  # Add your API keys

# 2. Run the test suite
./run.sh
```

**Expected Output:**
```
ℹ TouchEstate SDK initialized
ℹ API URL: http://localhost:5100

═══════════════════════════════════════════════════════════════
  TEST 1: Organization Information
═══════════════════════════════════════════════════════════════

✓ Organization retrieved
   • Name: TouchEstate
   • Slug: touchestate
   • Timezone: Asia/Yerevan
   • Active: Yes

═══════════════════════════════════════════════════════════════
  TEST 2: Properties List
═══════════════════════════════════════════════════════════════

✓ Properties listed
   • Total: 45
   • Page: 1/9
   • Items: 5

═══════════════════════════════════════════════════════════════
  TEST 3: Get Single Property by Slug
═══════════════════════════════════════════════════════════════

✓ Property retrieved
   • Slug: luxury-villa-yerevan-123
   • Title: Luxury Villa in Yerevan
   • Type: Villa
   • Status: Active

... (Tests 4-9 continue) ...

═══════════════════════════════════════════════════════════════
  TEST RESULTS
═══════════════════════════════════════════════════════════════

Total Tests:  9
Passed:       9
Failed:       0
Success Rate: 100.0%

🎉 All tests passed successfully!
```

### Laravel

```php
use TouchEstate\Sdk\Facades\TouchEstate;

$properties = TouchEstate::properties()->list(['page' => 1]);
```

### Standalone PHP

```php
use TouchEstate\Sdk\TouchEstateClient;

$client = new TouchEstateClient([
    'public_key' => 'pk_live_xxx',
    'secret_key' => 'sk_live_xxx',
]);

$properties = $client->properties()->list(['page' => 1]);
```

## Available Resources

The SDK provides access to the following resources:

### Properties
```php
// List properties
$client->properties()->list(['page' => 1, 'pageSize' => 20]);

// Get property by slug
$client->properties()->retrieve('modern-villa-yerevan-123');
```

### Contacts
```php
// List contacts
$client->contacts()->list(['page' => 1, 'pageSize' => 20]);

// Get contact by ID
$client->contacts()->retrieve('contact-id-here');
```

### Reviews
```php
// Get review statistics for a property
$client->reviews()->statistics('property-id-here');

// List reviews for a property
$client->reviews()->list('property-slug-here', ['page' => 1, 'pageSize' => 10]);
```

### Organizations
```php
// Get current organization information
$client->organizations()->retrieve();
```

## Testing

The `php/standalone.php` file serves as a comprehensive test suite for the SDK. It validates all major API endpoints and provides detailed feedback.

### What Gets Tested

1. **Organization Information** - Validates organization retrieval
   - Name, slug, timezone, active status
   - Confirms authentication is working

2. **Properties List** - Tests pagination and property listing
   - Retrieves properties with pagination
   - Validates response structure (totalCount, items, pages)

3. **Single Property** - Tests property detail retrieval
   - Retrieves property by slug
   - Validates detailed property information (title, type, status, price)

4. **Contacts List** - Tests contact management
   - Retrieves contacts with pagination
   - Validates contact data structure

5. **Property Reviews List** - Tests review listing functionality
   - Retrieves reviews for a property
   - Validates review data (rating, author, content)

6. **Review Statistics** - Tests review aggregation
   - Total count, average rating
   - Verified purchases, recommendation percentage

7. **Platform Statistics** - Tests organization-wide metrics
   - Properties listed, happy clients
   - Cities covered, satisfaction rate

8. **Similar Properties** - Tests recommendation engine
   - Retrieves similar properties using intelligent matching
   - Validates similarity scoring algorithm

9. **Single Contact** - Tests contact detail retrieval
   - Retrieves contact by ID
   - Validates detailed contact information (name, email, phone)

### Running Tests

```bash
# Configure credentials in .env
cp .env.example .env
nano .env

# Run test suite
./run.sh

# Or run directly
php php/standalone.php
```

### Test Results

The test suite provides:
- ✅ Color-coded output (green = pass, red = fail)
- 📊 Detailed results for each test
- 📈 Success rate percentage
- 🎯 Exit code (0 = all passed, 1 = failures)

Perfect for CI/CD pipelines and integration testing.

## Error Handling

All examples include proper error handling for:
- **AuthenticationException** (401) - Invalid credentials
- **RateLimitException** (429) - Too many requests
- **InvalidRequestException** (4xx) - Bad requests
- **ServerException** (5xx) - Server errors

## Logging

In Laravel, the SDK automatically logs to your configured logger.

See the main [README.md](../README.md) for complete documentation.
