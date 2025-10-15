<?php

require_once __DIR__ . '/vendor/autoload.php';

use Everest\Api\EverestApi;
use Everest\Api\EverestApiException;

// Configuration
$api = new EverestApi(
    'https://<your-domain>/api', // https://example.everst.io/api
    '<your-client-id>',
    '<your-client-secret>',
    true // Enable debug mode
);

// Disable SSL verification for development
$api->setVerifySSL(false);

try {
    echo "=== EVEREST API COMPLETE TEST ===\n\n";

    // ------------------------------------------------------------------
    // AUTHENTICATION
    // ------------------------------------------------------------------
    echo "1. Testing authentication...\n";
    // The token ($api->getToken()) can be put in cache and set via $api->setToken()
    // You don't need to call $api->auth() every time
    $authResponse = $api->auth(); 

    if (!$authResponse->isSuccess()) {
        die('Authentication failed: ' . $authResponse->getErrorMessage() . "\n");
    }

    echo "Authenticated successfully!\n";
    echo "Token: " . substr($api->getToken(), 0, 20) . "...\n\n";

    // ------------------------------------------------------------------
    // GET SERVICES LIST
    // ------------------------------------------------------------------
    echo "2. Getting services list...\n";
    $services = $api->post('/services');

    if ($services->isSuccess()) {
        $servicesList = $services->getData()->services ?? [];
        echo "Found " . count($servicesList) . " services\n";
        if (!empty($servicesList)) {
            $firstService = $servicesList[0];
            echo "Example: Service #{$firstService->id} - {$firstService->name}\n";
        }
    } else {
        echo "Failed to get services: " . $services->getErrorMessage() . "\n";
    }
    echo "\n";

    // ------------------------------------------------------------------
    // IS HANDLED ADDRESS
    // ------------------------------------------------------------------
    echo "3. Checking if address is handled...\n";
    $addressCheck = $api->post('/is-handled-address', [
        'address' => '18 Boulevard des Batignolles, 75017 Paris',
        'start_date' => time() + 3600,
        'service_id' => 2
    ]);

    if ($addressCheck->isSuccess()) {
        $isHandled = $addressCheck->getData()->success ?? false;
        if ($isHandled) {
            echo "Address is handled!\n";
            $price = $addressCheck->getData()->price ?? null;
            if ($price) {
                echo "Price: {$price->total_ttc} EUR\n";
            }
        } else {
            echo "Address is not handled\n";
        }
    } else {
        echo "Failed to check address: " . $addressCheck->getErrorMessage() . "\n";
    }
    echo "\n";

    // ------------------------------------------------------------------
    // MISSION CREATE
    // ------------------------------------------------------------------
    echo "4. Creating a new mission...\n";
    $missionCreate = $api->post('/missions/create', [
        'start_date' => time() + 7200, // 2 hours from now
        'service_id' => 2,
        'client_ref' => 'TEST-' . time(),
        'comment' => 'API wrapper test mission',
        'address_start' => '18 Boulevard des Batignolles, 75017 Paris',
        'address_start_name' => 'Sender Name',
        'address_start_email' => 'sender@test.com',
        'address_start_tel' => '0123456789',
        'address_end' => '55 Rue du Faubourg Saint-Honor�, 75008 Paris',
        'address_end_name' => 'John Doe',
        'address_end_tel' => '0666666666',
        'address_end_email' => 'johndoe@email.tld',
        'address_end_comment' => 'Code 2850 apt 108',
        'packages' => [
            [
                'name' => 'Test Package',
                'weight' => 0.5,
                'length' => 34,
                'width' => 26,
                'depth' => 3.25,
                'ref' => 'PKG-' . time(),
                'quantity' => 1,
            ],
        ],
        'custom_infos' => [
            [
                'name' => 'Test Info',
                'value' => 'Test Value ' . time(),
            ],
        ],
    ]);

    $missionRef = null;

    if ($missionCreate->isSuccess()) {
        $missionRef = $missionCreate->getData()->mission->ref ?? null;
        echo "Mission created successfully!\n";
        echo "Reference: {$missionRef}\n";

        $mission = $missionCreate->getData()->mission;
        if (isset($mission->price)) {
            echo "Price: {$mission->price->total_ttc} EUR\n";
        }
    } else {
        echo "Failed to create mission: " . $missionCreate->getErrorMessage() . "\n";
    }
    echo "\n";

    // ------------------------------------------------------------------
    // MISSION GET
    // ------------------------------------------------------------------
    if ($missionRef) {
        echo "5. Getting mission details...\n";
        $missionGet = $api->post('/missions/get', [
            'ref' => $missionRef,
        ]);

        if ($missionGet->isSuccess()) {
            echo "Mission details retrieved!\n";
            $mission = $missionGet->getData()->mission;
            echo "Status: {$mission->status}\n";
            echo "From: {$mission->address_start}\n";
            echo "To: {$mission->address_end}\n";

            if (isset($mission->packages) && !empty($mission->packages)) {
                echo "Packages: " . count($mission->packages) . "\n";
            }
        } else {
            echo "Failed to get mission: " . $missionGet->getErrorMessage() . "\n";
        }
        echo "\n";

        // ------------------------------------------------------------------
        // MISSION UPDATE
        // ------------------------------------------------------------------
        echo "6. Updating mission...\n";
        $missionUpdate = $api->post('/missions/update', [
            'ref' => $missionRef,
            'address_end_comment' => 'Updated comment via API wrapper test - ' . date('Y-m-d H:i:s'),
        ]);

        if ($missionUpdate->isSuccess()) {
            echo "Mission updated successfully!\n";
        } else {
            echo "Failed to update mission: " . $missionUpdate->getErrorMessage() . "\n";
        }
        echo "\n";

        // ------------------------------------------------------------------
        // MISSION CANCEL (if not already dispatched)
        // ------------------------------------------------------------------
        echo "7. Canceling mission...\n";
        $missionCancel = $api->post('/missions/cancel', [
            'ref' => $missionRef,
        ]);

        if ($missionCancel->isSuccess()) {
            echo "Mission canceled successfully!\n";
        } else {
            echo "Failed to cancel mission: " . $missionCancel->getErrorMessage() . "\n";
        }
        echo "\n";
    }

    // ------------------------------------------------------------------
    // LIST RECENT MISSIONS
    // ------------------------------------------------------------------
    echo "8. Listing recent missions...\n";
    $missionsList = $api->post('/missions', [
        'limit_start' => 0,
        'limit_end' => 50,
    ]);

    if ($missionsList->isSuccess()) {
        $missions = $missionsList->getData()->missions ?? [];
        echo "Retrieved " . count($missions) . " recent missions\n";

        foreach (array_slice($missions, 0, 3) as $idx => $mission) {
            echo "" . ($idx + 1) . ". {$mission->ref} - Status: {$mission->status}\n";
        }
    } else {
        echo "Failed to list missions: " . $missionsList->getErrorMessage() . "\n";
    }
    echo "\n";

    // ------------------------------------------------------------------
    // GET ACCOUNT INFO
    // ------------------------------------------------------------------
    echo "9. Getting account information...\n";
    $accountInfo = $api->post('/me');

    if ($accountInfo->isSuccess()) {
        echo "Account info retrieved!\n";
        $account = $accountInfo->getData();

        if (isset($account->platform)) {
            echo "Platform: {$account->platform->name}\n";
        }
        if (isset($account->client)) {
            echo "Client: {$account->client->name}\n";
        }
    } else {
        echo "Failed to get account info: " . $accountInfo->getErrorMessage() . "\n";
    }
    echo "\n";

    echo "=== ALL TESTS COMPLETED ===\n";

} catch (EverestApiException $e) {
    echo "\nException occurred: " . $e->getMessage() . "\n";
    exit(1);
}
