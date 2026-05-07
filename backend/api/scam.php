<?php

/**
 * Advanced Scam Detection API Endpoint
 * 
 * Features:
 * - Advanced risk scoring with confidence levels
 * - Threat category classification
 * - Detection history logging
 * - Rate limiting (20 requests/minute per IP)
 * - Multiple endpoints: analyze, history, trends, stats
 * 
 * Requirements: 7.1, 7.2, 17.2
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

require_once __DIR__ . '/../ScamDetector.php';
require_once __DIR__ . '/../KeywordDictionary.php';
require_once __DIR__ . '/../PatternMatcher.php';
require_once __DIR__ . '/../KeywordAnalyzer.php';
require_once __DIR__ . '/../RiskScorer.php';
require_once __DIR__ . '/../DetectionLogger.php';
require_once __DIR__ . '/../BlockchainVerifier.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../utils/SecurityUtils.php';
require_once __DIR__ . '/../utils/RateLimiter.php';

use StaySafeHub\ScamDetector;
use StaySafeHub\DetectionLogger;
use StaySafeHub\BlockchainVerifier;
use StaySafeHub\Utils\RateLimiter;

// Initialize rate limiter (20 requests per minute)
$rateLimiter = new RateLimiter(20, 60);
$clientIp = RateLimiter::getClientIp();

// Check rate limit
if (!$rateLimiter->isAllowed($clientIp)) {
    http_response_code(429);
    echo json_encode([
        'success' => false,
        'message' => 'Rate limit exceeded. Please try again later.',
        'retryAfter' => $rateLimiter->getResetTime($clientIp)
    ]);
    exit();
}

// Route the request based on path
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);

// Extract action from path or query parameter
$action = 'analyze'; // default action

if (strpos($path, '/history') !== false) {
    $action = 'history';
} elseif (strpos($path, '/trends') !== false) {
    $action = 'trends';
} elseif (strpos($path, '/stats') !== false) {
    $action = 'stats';
} elseif (isset($_GET['action'])) {
    $action = $_GET['action'];
}

// Route to appropriate handler
try {
    switch ($action) {
        case 'analyze':
            handleAnalyze();
            break;
        case 'history':
            handleHistory();
            break;
        case 'trends':
            handleTrends();
            break;
        case 'stats':
            handleStats();
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log('Scam API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}

/**
 * Handle scam analysis request
 */
function handleAnalyze(): void
{
    global $clientIp;
    
    // Only allow POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit();
    }

    // Get request body
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate input
    if (!isset($input['message'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Message is required']);
        exit();
    }

    $message = $input['message'];
    $userId = $input['userId'] ?? null; // Optional user ID if logged in

    // Validate message length (max 5000 characters)
    if (strlen($message) > 5000) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Message exceeds maximum length of 5000 characters'
        ]);
        exit();
    }

    // Validate message is not empty
    if (empty(trim($message))) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Please enter a message to analyze'
        ]);
        exit();
    }

    // Initialize scam detector
    $detector = new ScamDetector();
    
    // Analyze message
    $startTime = microtime(true);
    $result = $detector->analyzeMessage($message);
    $endTime = microtime(true);
    
    // Calculate analysis time in milliseconds
    $analysisTimeMs = (int)round(($endTime - $startTime) * 1000);
    
    // Generate message hash and preview
    $messageHash = DetectionLogger::generateMessageHash($message);
    $messagePreview = DetectionLogger::generateMessagePreview($message);
    
    // Initialize blockchain verifier
    $blockchainVerifier = new BlockchainVerifier();
    
    // Check if this scam exists on blockchain
    $blockchainVerification = $blockchainVerifier->verifyScamHash($messageHash);
    
    // If high-risk scam (score > 70), store on blockchain
    if ($result->riskScore > 70) {
        $blockchainResult = $blockchainVerifier->storeScamHash($messageHash, $result->riskScore);
        
        // Update verification data if stored successfully
        if ($blockchainResult['success']) {
            $blockchainVerification = [
                'verified' => true,
                'verificationCount' => $blockchainResult['verificationCount'],
                'transactionHash' => $blockchainResult['transactionHash'],
                'message' => "⚠️ This scam has been verified {$blockchainResult['verificationCount']} times on blockchain"
            ];
        }
    }
    
    // Log detection to database
    try {
        $logger = new DetectionLogger();
        
        $detectionData = [
            'user_id' => $userId,
            'message_hash' => $messageHash,
            'message_preview' => $messagePreview,
            'risk_score' => $result->riskScore,
            'confidence_score' => $result->confidence,
            'status' => $result->status,
            'severity' => $result->severity,
            'threat_categories' => $result->threatCategories,
            'detected_patterns' => [
                'urls' => $result->flaggedUrls,
                'keywords' => $result->flaggedKeywords,
            ],
            'analysis_time_ms' => $analysisTimeMs,
            'ip_address' => $clientIp,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'blockchain_verified' => $blockchainVerification['verified'] ? 1 : 0,
            'verification_count' => $blockchainVerification['verificationCount'] ?? 0,
            'blockchain_tx_hash' => $blockchainVerification['transactionHash'] ?? null,
        ];
        
        $detectionId = $logger->logDetection($detectionData);
        
        // Get count of similar threats
        $similarThreats = $logger->getSimilarThreatsCount($messageHash);
        
    } catch (Exception $e) {
        error_log('Failed to log detection: ' . $e->getMessage());
        $detectionId = null;
        $similarThreats = 0;
    }
    
    // Calculate safety score
    $safetyScore = 100 - $result->riskScore;
    
    // Return enhanced results with blockchain verification
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'riskScore' => $result->riskScore,
        'safetyScore' => $safetyScore,
        'confidence' => $result->confidence,
        'status' => $result->status,
        'severity' => $result->severity,
        'threatCategories' => $result->threatCategories,
        'blockchainVerification' => [
            'verified' => $blockchainVerification['verified'],
            'verificationCount' => $blockchainVerification['verificationCount'] ?? 0,
            'transactionHash' => $blockchainVerification['transactionHash'] ?? null,
            'message' => $blockchainVerification['message'] ?? 'Not verified on blockchain'
        ],
        'dynamicSuggestions' => $result->recommendations,
        'highlightedText' => $result->highlightedText,
        'detailedAnalysis' => $result->detailedAnalysis,
        'recommendations' => $result->recommendations,
        'similarThreats' => $similarThreats,
        'analysisTime' => $analysisTimeMs . 'ms',
        'detectionId' => $detectionId,
        // Legacy fields for backward compatibility
        'reasons' => $result->reasons,
        'flaggedUrls' => $result->flaggedUrls,
        'flaggedKeywords' => $result->flaggedKeywords,
    ]);
}

/**
 * Handle detection history request
 */
function handleHistory(): void
{
    // Only allow GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit();
    }

    $userId = $_GET['userId'] ?? null;
    $limit = min((int)($_GET['limit'] ?? 50), 100); // Max 100 records
    $offset = (int)($_GET['offset'] ?? 0);

    if (!$userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'userId is required']);
        exit();
    }

    $logger = new DetectionLogger();
    $history = $logger->getUserHistory((int)$userId, $limit, $offset);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'history' => $history,
        'count' => count($history),
        'limit' => $limit,
        'offset' => $offset,
    ]);
}

/**
 * Handle trending threats request
 */
function handleTrends(): void
{
    // Only allow GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit();
    }

    $period = $_GET['period'] ?? 'week';
    $limit = min((int)($_GET['limit'] ?? 10), 50); // Max 50 records

    // Validate period
    if (!in_array($period, ['day', 'week', 'month'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid period. Use: day, week, or month']);
        exit();
    }

    $logger = new DetectionLogger();
    $trends = $logger->getTrendingThreats($period, $limit);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'period' => $period,
        'trends' => $trends,
        'count' => count($trends),
    ]);
}

/**
 * Handle statistics request
 */
function handleStats(): void
{
    // Only allow GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit();
    }

    $logger = new DetectionLogger();
    $stats = $logger->getStatistics();

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'statistics' => $stats,
    ]);
}
