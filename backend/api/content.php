<?php

/**
 * Content API Endpoints
 * 
 * Handles educational content (articles and videos) management.
 * Requirements: 5.1-5.7, 13.2-13.5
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

require_once __DIR__ . '/../ContentManager.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../SessionManager.php';
require_once __DIR__ . '/../utils/SecurityUtils.php';

use StaySafeHub\Database;
use StaySafeHub\SessionManager;

// Initialize dependencies
try {
    $db = Database::getInstance();
    $contentManager = new ContentManager($db);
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
    if ($method === 'GET' && in_array('articles', $pathParts)) {
        handleGetArticles($contentManager, $queryParams);
    } elseif ($method === 'GET' && in_array('videos', $pathParts)) {
        handleGetVideos($contentManager, $queryParams);
    } elseif ($method === 'POST' && in_array('articles', $pathParts)) {
        handleCreateArticle($contentManager, $sessionManager);
    } elseif ($method === 'POST' && in_array('videos', $pathParts)) {
        handleCreateVideo($contentManager, $sessionManager);
    } elseif ($method === 'PUT' && in_array('articles', $pathParts)) {
        $articleId = (int) end($pathParts);
        handleUpdateArticle($contentManager, $sessionManager, $articleId);
    } elseif ($method === 'PUT' && in_array('videos', $pathParts)) {
        $videoId = (int) end($pathParts);
        handleUpdateVideo($contentManager, $sessionManager, $videoId);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

/**
 * Handle get articles
 */
function handleGetArticles(ContentManager $contentManager, array $queryParams): void {
    $category = isset($queryParams['category']) ? SecurityUtils::sanitizeInput($queryParams['category']) : null;
    
    try {
        $articles = $contentManager->getArticles($category);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'articles' => $articles
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle get videos
 */
function handleGetVideos(ContentManager $contentManager, array $queryParams): void {
    $category = isset($queryParams['category']) ? SecurityUtils::sanitizeInput($queryParams['category']) : null;
    
    try {
        $videos = $contentManager->getVideos($category);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'videos' => $videos
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle create article (admin only)
 */
function handleCreateArticle(ContentManager $contentManager, SessionManager $sessionManager): void {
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
    if (!isset($input['title']) || !isset($input['content']) || !isset($input['category'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $title = SecurityUtils::sanitizeInput($input['title']);
    $content = $input['content']; // Don't sanitize content too aggressively, but check for XSS
    $category = SecurityUtils::sanitizeInput($input['category']);
    
    // Check for XSS in content
    if (SecurityUtils::detectXss($content)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Content contains potentially malicious code']);
        return;
    }
    
    try {
        $articleId = $contentManager->addArticle($title, $content, $category, $session['user_id']);
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'articleId' => $articleId,
            'message' => 'Article created successfully'
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle update article (admin only)
 */
function handleUpdateArticle(ContentManager $contentManager, SessionManager $sessionManager, int $articleId): void {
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
    if (!isset($input['title']) || !isset($input['content'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $title = SecurityUtils::sanitizeInput($input['title']);
    $content = $input['content'];
    
    // Check for XSS in content
    if (SecurityUtils::detectXss($content)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Content contains potentially malicious code']);
        return;
    }
    
    try {
        $contentManager->updateArticle($articleId, $title, $content);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Article updated successfully'
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle create video (admin only)
 */
function handleCreateVideo(ContentManager $contentManager, SessionManager $sessionManager): void {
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
    if (!isset($input['title']) || !isset($input['url']) || !isset($input['category'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $title = SecurityUtils::sanitizeInput($input['title']);
    $url = SecurityUtils::sanitizeInput($input['url']);
    $category = SecurityUtils::sanitizeInput($input['category']);
    
    try {
        $videoId = $contentManager->addVideo($title, $url, $category, $session['user_id']);
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'videoId' => $videoId,
            'message' => 'Video created successfully'
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle update video (admin only)
 */
function handleUpdateVideo(ContentManager $contentManager, SessionManager $sessionManager, int $videoId): void {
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
    if (!isset($input['title']) || !isset($input['url'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $title = SecurityUtils::sanitizeInput($input['title']);
    $url = SecurityUtils::sanitizeInput($input['url']);
    
    try {
        $contentManager->updateVideo($videoId, $title, $url);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Video updated successfully'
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
    $sessionId = $_COOKIE['session_id'] ?? null;
    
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
