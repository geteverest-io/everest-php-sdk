# Everest API Client

Simple PHP client for the Everest TMS API.
https://geteverest.io

## Installation

```bash
composer require everest/api-client
```

Or add to your `composer.json`:

```json
{
    "require": {
        "everest/api-client": "*"
    }
}
```

Or download the zip and manually add the files to your project.

## Requirements

- PHP >= 7.1
- cURL extension
- JSON extension

## Usage

### Basic Setup

```php
<?php

require_once 'vendor/autoload.php';

use Everest\Api\EverestApi;
use Everest\Api\EverestApiException;

$api = new EverestApi(
    'https://your-platform.everst.io/api',
    'your-client-id',
    'your-client-secret'
);

// Disable SSL verification for development (not recommended for production)
$api->setVerifySSL(false);
```

### Authentication

```php
// Authenticate and store token automatically
$response = $api->auth();

if ($response->isSuccess()) {
    echo "Authenticated! Token: " . $api->getToken();
} else {
    echo "Authentication failed: " . $response->getErrorMessage();
}

// Or manually set a token
$api->setToken('your-existing-token');
```

### Making API Calls

The client supports all HTTP methods through simple methods:

```php
// POST request
$response = $api->post('/missions/create', [
    'start_date' => time() + 3600,
    'service_id' => 2,
    'client_ref' => '12456XX',
    'address_start' => '18 Boulevard des Batignolles, 75017 Paris',
    'address_end' => '55 Rue du Faubourg Saint-Honoré, 75008 Paris',
    'packages' => [
        [
            'name' => 'Package name',
            'weight' => 0.5,
            'quantity' => 1,
        ]
    ]
]);

// GET request
$response = $api->post('/missions', [
        'limit_start' => 0,
        'limit_end' => 50,
    ]);

// PUT request
$response = $api->post('/missions/update', [
    'ref' => 'MISSION-REF',
    'address_end_comment' => 'Updated comment'
]);

// DELETE request
$response = $api->post('/missions/delete', [
    'ref' => 'MISSION-REF'
]);
```

### Working with Responses

```php
$response = $api->post('/missions/create', $params);

// Check if request was successful
if ($response->isSuccess()) {
    // Get parsed JSON data
    $data = $response->getData();
    echo "Mission created: " . $data->mission->ref;
}

// Check for errors
if ($response->hasError()) {
    echo "Error: " . $response->getErrorMessage();
}

// Get HTTP status code
echo "Status: " . $response->getStatusCode();

// Get response headers
$headers = $response->getHeaders();
$contentType = $response->getHeader('content-type');

// Get raw response body
$rawBody = $response->getRawBody();
```

### Debug Mode

Enable debug mode to see detailed request/response information:

```php
$api = new EverestApi(
    'https://your-platform.everst.io/api',
    'your-client-id',
    'your-client-secret',
    true  // Enable debug mode
);
```

## Complete Example

```php
<?php

require_once 'vendor/autoload.php';

use Everest\Api\EverestApi;

$api = new EverestApi(
    'https://sinerlogic.everst.io/api',
    'your-client-id',
    'your-client-secret'
);

// Authenticate
$authResponse = $api->auth();

if (!$authResponse->isSuccess()) {
    die('Authentication failed: ' . $authResponse->getErrorMessage());
}

// Check if address is handled
$addressCheck = $api->post('/is-handled-address', [
    'address' => '42 fake street, 75001 Paris',
    'start_date' => time() + 3600,
    'service_id' => 61
]);

if ($addressCheck->getData()->success) {
    echo "Address is handled!\n";

    // Create a mission
    $mission = $api->post('/missions/create', [
        'start_date' => time() + 3600,
        'service_id' => 2,
        'client_ref' => 'ORDER-' . time(),
        'address_start' => '18 Boulevard des Batignolles, 75017 Paris',
        'address_end' => '42 fake street, 75001 Paris',
        'address_end_name' => 'John Doe',
        'address_end_tel' => '0666666666',
        'packages' => [
            [
                'name' => 'Package',
                'weight' => 0.5,
                'quantity' => 1,
            ]
        ]
    ]);

    if ($mission->isSuccess()) {
        $missionRef = $mission->getData()->mission->ref;
        echo "Mission created: {$missionRef}\n";

        // Get mission details
        $details = $api->post('/missions/get', [
            'ref' => $missionRef
        ]);

        print_r($details->getData());
    }
}
```

## API Methods

### EverestApi

- `__construct(string $baseUrl, string $clientId, string $clientSecret, bool $debug = false)`
- `auth(): EverestApiResponse` - Authenticate and store token
- `setToken(string $token): self` - Manually set authentication token
- `getToken(): ?string` - Get current authentication token
- `setVerifySSL(bool $verify): self` - Enable/disable SSL verification
- `get(string $endpoint, array $params = []): EverestApiResponse`
- `post(string $endpoint, array $params = []): EverestApiResponse`
- `put(string $endpoint, array $params = []): EverestApiResponse`
- `delete(string $endpoint, array $params = []): EverestApiResponse`

### EverestApiResponse

- `getData(): ?object` - Get parsed JSON response
- `getRawBody(): string` - Get raw response body
- `getStatusCode(): int` - Get HTTP status code
- `getHeaders(): array` - Get all response headers
- `getHeader(string $name): ?array` - Get specific header
- `isSuccess(): bool` - Check if status code is 2xx
- `isError(): bool` - Check if status code is not 2xx
- `hasError(): bool` - Check if response contains error
- `getErrorMessage(): ?string` - Get error message if available

## Error Handling

```php
try {
    $response = $api->post('/missions/create', $params);

    if ($response->hasError()) {
        // Handle API errors
        echo "API Error: " . $response->getErrorMessage();
    }
} catch (EverestApiException $e) {
    // Handle connection/curl errors
    echo "Connection Error: " . $e->getMessage();
}
```

## License

MIT
