<?php
/**
 * Example Webhook Endpoint for Everest API
 * Event: mission_status
 */

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Log webhook data
$log = true;
if ($log) {
    $logFile = __DIR__ . '/webhook-logs.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = sprintf(
        "[%s] Webhook received:\n%s\n\n",
        $timestamp,
        json_encode($_POST, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

// ======================================================================
// YOUR BUSINESS LOGIC HERE
// ======================================================================

// Access all webhook fields directly from $_POST

// Required fields
$event = $_POST['event'] ?? null;
$ref = $_POST['ref'] ?? null;
$type = $_POST['type'] ?? null;
$start_date = $_POST['start_date'] ?? null;
$status = $_POST['status'] ?? null;
$client_id = $_POST['client_id'] ?? null;
$service_id = $_POST['service_id'] ?? null;
$date = $_POST['date'] ?? null;
$agent_id = $_POST['agent_id'] ?? null;
$agent_name = $_POST['agent_name'] ?? null;

// Optional fields
$start_date_max = $_POST['start_date_max'] ?? null;
$status_slug = $_POST['status_slug'] ?? null;
$client_ref = $_POST['client_ref'] ?? null;
$medias = $_POST['medias'] ?? null;
$lat = $_POST['lat'] ?? null;
$lon = $_POST['lon'] ?? null;
$extras = $_POST['extras'] ?? null;
$extras_fields = $_POST['extras_fields'] ?? null;

// Parse dates (timestamps in Europe/Paris timezone)
if ($start_date) {
    $startDateTime = new DateTime('@' . $start_date);
    $startDateTime->setTimezone(new DateTimeZone('Europe/Paris'));
    $startDateFormatted = $startDateTime->format('Y-m-d H:i:s'); // Example: "2025-10-15 14:30:00"
}

if ($start_date_max) {
    $startDateMaxDateTime = new DateTime('@' . $start_date_max);
    $startDateMaxDateTime->setTimezone(new DateTimeZone('Europe/Paris'));
    $startDateMaxFormatted = $startDateMaxDateTime->format('Y-m-d H:i:s');
}

if ($date) {
    $dateDateTime = new DateTime('@' . $date);
    $dateDateTime->setTimezone(new DateTimeZone('Europe/Paris'));
    $dateFormatted = $dateDateTime->format('Y-m-d H:i:s');
}

// Example: Process based on status
if ($status === 'completed') {
    // Handle completed missions
    // sendEmail($client_id, "Mission $ref completed by $agent_name on $dateFormatted");
}

// Example: Process medias if present
if (!empty($medias) && is_array($medias)) {
    foreach ($medias as $media) {
        // Process each media
        // downloadMedia($media);
    }
}

// Example: Process GPS coordinates if present
if (!empty($lat) && !empty($lon)) {
    // saveLocation($ref, $lat, $lon);
}

// Example: Process extras fields if present
if (!empty($extras_fields) && is_array($extras_fields)) {
    foreach ($extras_fields as $field) {
        // Process each extra field
    }
}
