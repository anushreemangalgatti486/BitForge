<?php

/**
 * Alerts API Endpoints
 * 
 * Handles security alert creation, updates, and retrieval.
 * Requirements: 13.6, 13.7, 14.1-14.5
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../AlertPublisher.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../SessionManager.php';
require_once __DIR__ . '/../utils/SecurityUtils.php';

// Initialize dependencies
try {
    $db = new Database();
    $alertPublisher = new AlertPublisher($db);
    $sessionManager = new SessionManager($db);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Service unavailable']);
    exit();
}

// Get request details
$method = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));

// Get query parameters
$queryParams = [];
parse_str(parse_url($requestUri, PHP_URL_QUERY) ?? '', $queryParams);

// Route to appropriate handler
try {
    if ($method === 'GET' && end($pathParts) === 'recent') {
        handleGetRecentAlerts($alertPublisher, $queryParams);
    } elseif ($method === 'POST' && end($pathParts) === 'create') {
        handleCreateAlert($alertPublisher, $sessionManager);
    } elseif ($method === 'PUT' && is_numeric(end($pathParts))) {
        $alertId = (int) end($pathParts);
        handleUpdateAlert($alertPublisher, $sessionManager, $alertId);
    } elseif ($method === 'GET' && end($pathParts) === 'broadcast') {
        handleGetBroadcastedAlerts($alertPublisher, $queryParams);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

/**
 * Handle get recent alerts
 */
function handleGetRecentAlerts(AlertPublisher $alertPublisher, array $queryParams): void {
    $limit = isset($queryParams['limit']) ? (int) $queryParams['limit'] : 10;
    
    // Validate limit
    if ($limit < 1 || $limit > 100) {
        $limit = 10;
    }
    
    try {
        $alerts = $alertPublisher->getRecentAlerts($limit);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'alerts' => $alerts
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle get broadcasted alerts (for polling)
 */
function handleGetBroadcastedAlerts(AlertPublisher $alertPublisher, array $queryParams): void {
    $since = isset($queryParams['since']) ? (int) $queryParams['since'] : 0;
    
    try {
        $alerts = $alertPublisher->getBroadcastedAlerts($since);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'alerts' => $alerts,
            'timestamp' => time()
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle create alert (admin only)
 */
function handleCreateAlert(AlertPublisher $alertPublisher, SessionManager $sessionManager): void {
    // Validate admin session
    $session = validateAdminSession($sessionManager);
    if ($session === null) {
        return;
    }
    
    // Get request body
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate CSRF token
    if (!isset($input['csrf_token']) || !SecurityUtils::validateCsrfToken($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        return;
    }
    
    // Validate required fields
    if (!isset($input['title']) || !isset($input['message']) || !isset($input['threatType'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $title = SecurityUtils::sanitizeInput($input['title']);
    $message = SecurityUtils::sanitizeInput($input['message']);
    $threatType = SecurityUtils::sanitizeInput($input['threatType']);
    
    try {
        $alertId = $alertPublisher->createAlert($title, $message, $threatType, $session['user_id']);
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'alertId' => $alertId,
            'message' => 'Alert created and broadcasted successfully'
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle update alert (admin only)
 */
function handleUpdateAlert(AlertPublisher $alertPublisher, SessionManager $sessionManager, int $alertId): void {
    // Validate admin session
    $session = validateAdminSession($sessionManager);
    if ($session === null) {
        return;
    }
    
    // Get request body
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate CSRF token
    if (!isset($input['csrf_token']) || !SecurityUtils::validateCsrfToken($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        return;
    }
    
    // Validate required fields
    if (!isset($input['title']) || !isset($input['message'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $title = SecurityUtils::sanitizeInput($input['title']);
    $message = SecurityUtils::sanitizeInput($input['message']);
    
    try {
        $alertPublisher->updateAlert($alertId, $title, $message);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Alert updated and broadcasted successfully'
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Validate admin session
 * 
 * @return array|null Session data if valid admin, null otherwise
 */
function validateAdminSession(SessionManager $sessionManager): ?array {
    $sessionId = SecurityUtils::getBearerToken() ?? $_COOKIE['session_id'] ?? null;
    
    if (!$sessionId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        return null;
    }
    
    $session = $sessionManager->validateSession($sessionId);
    
    if (!$session) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired session']);
        return null;
    }
    
    if ($session['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        return null;
    }
    
    return $session;
}
