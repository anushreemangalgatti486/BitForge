<?php

/**
 * Authentication API Endpoints
 * 
 * Handles user registration, login, logout, and password reset.
 * Requirements: 3.1-3.12, 15.6
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../AuthController.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../PasswordHasher.php';
require_once __DIR__ . '/../SessionManager.php';
require_once __DIR__ . '/../utils/SecurityUtils.php';

// Initialize dependencies
try {
    $db = new Database();
    $passwordHasher = new PasswordHasher();
    $sessionManager = new SessionManager($db);
    $authController = new AuthController($db, $passwordHasher, $sessionManager);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Service unavailable']);
    exit();
}

// Get request path
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));
$endpoint = end($pathParts);

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get request body
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = [];

// Get action from query param or path
$action = $_GET['action'] ?? '';
if (!$action) {
    $pathParts = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
    $action = end($pathParts);
}

// Route to appropriate handler
try {
    switch ($action) {
        case 'register':
            handleRegister($authController, $input);
            break;
        case 'login':
            handleLogin($authController, $input);
            break;
        case 'logout':
            handleLogout($authController, $input);
            break;
        case 'reset-password-request':
            handlePasswordResetRequest($authController, $input);
            break;
        case 'reset-password':
            handlePasswordReset($authController, $input);
            break;
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

/**
 * Handle user registration
 */
function handleRegister(AuthController $authController, array $input): void {
    // Validate required fields
    if (!isset($input['username']) || !isset($input['email']) || 
        !isset($input['password']) || !isset($input['role'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    // Sanitize inputs
    $username = SecurityUtils::sanitizeInput($input['username']);
    $email = SecurityUtils::sanitizeInput($input['email']);
    $password = $input['password']; // Don't sanitize password
    $role = SecurityUtils::sanitizeInput($input['role']);
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    // Validate role
    if (!in_array($role, ['user', 'admin'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid role']);
        return;
    }
    
    try {
        $result = $authController->register($username, $email, $password, $role);
        
        if (!$result['success']) {
            http_response_code(400);
            echo json_encode($result);
            return;
        }

        // Auto-login after registration
        $loginResult = $authController->login($email, $password, $role);

        http_response_code(201);
        echo json_encode([
            'success'   => true,
            'userId'    => $result['userId'],
            'sessionId' => $loginResult['sessionId'] ?? '',
            'username'  => $username,
            'role'      => $role,
            'message'   => 'Registration successful'
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle user login
 */
function handleLogin(AuthController $authController, array $input): void {
    // Validate required fields
    if (!isset($input['email']) || !isset($input['password']) || !isset($input['role'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    // Sanitize inputs
    $email = SecurityUtils::sanitizeInput($input['email']);
    $password = $input['password']; // Don't sanitize password
    $role = SecurityUtils::sanitizeInput($input['role']);
    
    try {
        $result = $authController->login($email, $password, $role);
        
        if (!$result['success']) {
            http_response_code(401);
            echo json_encode($result);
            return;
        }
        
        http_response_code(200);
        echo json_encode([
            'success'    => true,
            'sessionId'  => $result['sessionId'] ?? '',
            'userId'     => $result['userId']    ?? '',
            'username'   => $result['username']  ?? '',
            'role'       => $result['role']      ?? 'user',
            'redirectUrl'=> ($result['role'] ?? $role) === 'admin' ? 'admin.html' : 'welcome.html',
            'message'    => 'Login successful'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle user logout
 */
function handleLogout(AuthController $authController, array $input): void {
    // Validate required fields
    if (!isset($input['sessionId'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Session ID required']);
        return;
    }
    
    $sessionId = SecurityUtils::sanitizeInput($input['sessionId']);
    
    try {
        $result = $authController->logout($sessionId);
        
        http_response_code(200);
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Logout successful' : 'Logout failed'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle password reset request
 */
function handlePasswordResetRequest(AuthController $authController, array $input): void {
    // Validate required fields
    if (!isset($input['email'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email required']);
        return;
    }
    
    $email = SecurityUtils::sanitizeInput($input['email']);
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    try {
        $result = $authController->requestPasswordReset($email);
        
        // Always return success to prevent email enumeration
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'If the email exists, a password reset link has been sent'
        ]);
    } catch (Exception $e) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'If the email exists, a password reset link has been sent'
        ]);
    }
}

/**
 * Handle password reset
 */
function handlePasswordReset(AuthController $authController, array $input): void {
    // Validate required fields
    if (!isset($input['token']) || !isset($input['newPassword'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Token and new password required']);
        return;
    }
    
    $token = SecurityUtils::sanitizeInput($input['token']);
    $newPassword = $input['newPassword']; // Don't sanitize password
    
    try {
        $result = $authController->resetPassword($token, $newPassword);
        
        if ($result) {
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Password reset successful'
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid or expired token'
            ]);
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
