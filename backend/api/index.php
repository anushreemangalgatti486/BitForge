<?php
// API Router - handles all API requests

// Load environment variables
if (file_exists(__DIR__ . '/../../.env')) {
    $lines = file(__DIR__ . '/../../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($key, $value) = explode('=', $line, 2);
        putenv(trim($key) . '=' . trim($value));
    }
}

// Load Composer autoloader
require_once __DIR__ . '/../../vendor/autoload.php';

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get request URI and method
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Remove query string
$requestUri = strtok($requestUri, '?');

// Route requests
if (strpos($requestUri, '/api/auth') !== false) {
    require_once __DIR__ . '/auth.php';
} elseif (strpos($requestUri, '/api/scam') !== false) {
    require_once __DIR__ . '/scam.php';
} elseif (strpos($requestUri, '/api/reports') !== false) {
    require_once __DIR__ . '/reports.php';
} elseif (strpos($requestUri, '/api/content') !== false) {
    require_once __DIR__ . '/content.php';
} elseif (strpos($requestUri, '/api/alerts') !== false) {
    require_once __DIR__ . '/alerts.php';
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint not found']);
}
