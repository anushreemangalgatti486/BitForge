<?php

/**
 * Reports API Endpoints
 * 
 * Handles fraud report submission and retrieval.
 * Requirements: 9.1-9.8
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../ReportManager.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../FileUploadHandler.php';
require_once __DIR__ . '/../SessionManager.php';
require_once __DIR__ . '/../utils/SecurityUtils.php';

// Initialize dependencies
try {
    $db = new Database();
    $fileHandler = new FileUploadHandler('uploads/');
    $reportManager = new ReportManager($db, $fileHandler);
    $sessionManager = new SessionManager($db);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Service unavailable']);
    exit();
}

// Get request path
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));

// Determine endpoint
$method = $_SERVER['REQUEST_METHOD'];

// Route to appropriate handler
try {
    if ($method === 'POST' && end($pathParts) === 'submit') {
        handleSubmitReport($reportManager, $sessionManager);
    } elseif ($method === 'GET' && in_array('user', $pathParts)) {
        // GET /api/reports/user/{userId}
        $userId = (int) end($pathParts);
        handleGetUserReports($reportManager, $sessionManager, $userId);
    } elseif ($method === 'GET' && end($pathParts) === 'all') {
        // GET /api/reports/all (admin only)
        handleGetAllReports($reportManager, $sessionManager);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

/**
 * Handle report submission
 */
function handleSubmitReport(ReportManager $reportManager, SessionManager $sessionManager): void {
    // Validate session
    $sessionId = SecurityUtils::getBearerToken() ?? $_COOKIE['session_id'] ?? $_POST['sessionId'] ?? null;
    if (!$sessionId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        return;
    }
    
    $session = $sessionManager->validateSession($sessionId);
    if (!$session) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired session']);
        return;
    }
    
    $userId = $session['user_id'];
    
    // Get form data
    $name = isset($_POST['name']) ? SecurityUtils::sanitizeInput($_POST['name']) : null;
    $messageContent = isset($_POST['messageContent']) ? SecurityUtils::sanitizeInput($_POST['messageContent']) : '';
    $scamType = isset($_POST['scamType']) ? SecurityUtils::sanitizeInput($_POST['scamType']) : '';
    
    // Get screenshot if provided
    $screenshot = isset($_FILES['screenshot']) ? $_FILES['screenshot'] : null;
    
    // Validate required fields
    if (empty($messageContent)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Message content is required']);
        return;
    }
    
    if (empty($scamType)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Scam type is required']);
        return;
    }
    
    try {
        $reportId = $reportManager->submitReport($name, $messageContent, $scamType, $screenshot, $userId);
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'reportId' => $reportId,
            'message' => 'Report submitted successfully'
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle get user reports
 */
function handleGetUserReports(ReportManager $reportManager, SessionManager $sessionManager, int $userId): void {
    // Validate session
    $sessionId = SecurityUtils::getBearerToken() ?? $_COOKIE['session_id'] ?? $_GET['sessionId'] ?? null;
    if (!$sessionId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        return;
    }
    
    $session = $sessionManager->validateSession($sessionId);
    if (!$session) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired session']);
        return;
    }
    
    // Users can only view their own reports unless they're admin
    if ($session['user_id'] !== $userId && $session['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        return;
    }
    
    try {
        $reports = $reportManager->getReportsByUser($userId);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'reports' => $reports
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle get all reports (admin only)
 */
function handleGetAllReports(ReportManager $reportManager, SessionManager $sessionManager): void {
    // Validate session
    $sessionId = SecurityUtils::getBearerToken() ?? $_COOKIE['session_id'] ?? $_GET['sessionId'] ?? null;
    if (!$sessionId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        return;
    }
    
    $session = $sessionManager->validateSession($sessionId);
    if (!$session) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired session']);
        return;
    }
    
    // Check if user is admin
    if ($session['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        return;
    }
    
    try {
        $reports = $reportManager->getAllReports();
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'reports' => $reports
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
