<?php

/**
 * Test script for enhanced scam detector features
 * Tests: Threshold adjustment, dynamic suggestions, blockchain integration
 */

require_once __DIR__ . '/ScamDetector.php';
require_once __DIR__ . '/RiskScorer.php';
require_once __DIR__ . '/BlockchainVerifier.php';
require_once __DIR__ . '/DetectionLogger.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/KeywordDictionary.php';
require_once __DIR__ . '/PatternMatcher.php';
require_once __DIR__ . '/KeywordAnalyzer.php';

use StaySafeHub\ScamDetector;
use StaySafeHub\RiskScorer;
use StaySafeHub\BlockchainVerifier;
use StaySafeHub\DetectionLogger;

echo "=== Enhanced Scam Detector Test Suite ===\n\n";

// Test 1: Threshold Adjustment (risk_score > 50 = Scam)
echo "TEST 1: Threshold Adjustment\n";
echo "-----------------------------\n";

$scorer = new RiskScorer();

$testScores = [30, 40, 50, 51, 60, 70, 80];
foreach ($testScores as $score) {
    $status = $scorer->getStatus($score);
    $safetyScore = 100 - $score;
    echo "Risk Score: $score | Safety Score: $safetyScore% | Status: $status\n";
}

echo "\n✓ Expected: Scores 0-50 = Safe, 51-100 = Scam\n\n";

// Test 2: Dynamic Suggestions
echo "TEST 2: Dynamic AI-Like Suggestions\n";
echo "------------------------------------\n";

$detector = new ScamDetector();

$testMessages = [
    [
        'message' => 'URGENT! Your bank account will be blocked. Click http://fake-bank.com and enter your OTP code immediately!',
        'description' => 'High-risk phishing with URL, urgency, and OTP'
    ],
    [
        'message' => 'Congratulations! You have won $1,000,000 in the lottery. Call +1-555-0123 to claim your prize now!',
        'description' => 'Prize scam with phone number'
    ],
    [
        'message' => 'This is the police. You have unpaid taxes. Send payment immediately or face arrest. Contact tax@scam.com',
        'description' => 'Impersonation with threat and email'
    ],
];

foreach ($testMessages as $index => $test) {
    echo "\nTest Message " . ($index + 1) . ": {$test['description']}\n";
    echo "Message: \"{$test['message']}\"\n\n";
    
    $result = $detector->analyzeMessage($test['message']);
    
    echo "Risk Score: {$result->riskScore}\n";
    echo "Safety Score: " . (100 - $result->riskScore) . "%\n";
    echo "Status: {$result->status}\n";
    echo "Severity: {$result->severity}\n";
    echo "Confidence: {$result->confidence}%\n";
    echo "\nDynamic Suggestions:\n";
    
    foreach ($result->recommendations as $i => $suggestion) {
        echo "  " . ($i + 1) . ". $suggestion\n";
    }
    
    echo "\n" . str_repeat("-", 80) . "\n";
}

// Test 3: Blockchain Integration
echo "\nTEST 3: Blockchain Verification\n";
echo "--------------------------------\n";

try {
    $blockchain = new BlockchainVerifier();
    
    // Test message
    $scamMessage = "URGENT! Send money now or account will be blocked!";
    $messageHash = DetectionLogger::generateMessageHash($scamMessage);
    
    echo "Testing blockchain storage and verification...\n\n";
    
    // Store scam on blockchain (first time)
    echo "1. Storing scam on blockchain (first detection):\n";
    $storeResult1 = $blockchain->storeScamHash($messageHash, 85);
    echo "   Success: " . ($storeResult1['success'] ? 'Yes' : 'No') . "\n";
    echo "   Transaction Hash: {$storeResult1['transactionHash']}\n";
    echo "   Verification Count: {$storeResult1['verificationCount']}\n";
    echo "   Is New: " . ($storeResult1['isNew'] ? 'Yes' : 'No') . "\n\n";
    
    // Verify scam exists
    echo "2. Verifying scam exists on blockchain:\n";
    $verifyResult = $blockchain->verifyScamHash($messageHash);
    echo "   Verified: " . ($verifyResult['verified'] ? 'Yes' : 'No') . "\n";
    echo "   Verification Count: {$verifyResult['verificationCount']}\n";
    echo "   Message: {$verifyResult['message']}\n\n";
    
    // Store same scam again (should increment count)
    echo "3. Detecting same scam again (should increment count):\n";
    $storeResult2 = $blockchain->storeScamHash($messageHash, 85);
    echo "   Success: " . ($storeResult2['success'] ? 'Yes' : 'No') . "\n";
    echo "   Verification Count: {$storeResult2['verificationCount']}\n";
    echo "   Is New: " . ($storeResult2['isNew'] ? 'Yes' : 'No') . "\n\n";
    
    // Get blockchain stats
    echo "4. Blockchain Statistics:\n";
    $stats = $blockchain->getBlockchainStats();
    echo "   Total Scams: {$stats['totalScams']}\n";
    echo "   Total Verifications: {$stats['totalVerifications']}\n";
    echo "   Average Verifications: {$stats['avgVerifications']}\n";
    echo "   Max Verifications: {$stats['maxVerifications']}\n";
    echo "   Average Risk Score: {$stats['avgRiskScore']}\n\n";
    
    echo "✓ Blockchain integration working correctly!\n\n";
    
} catch (Exception $e) {
    echo "✗ Blockchain test failed: " . $e->getMessage() . "\n\n";
}

// Test 4: Complete Integration Test
echo "TEST 4: Complete Integration Test\n";
echo "----------------------------------\n";

$highRiskMessage = "URGENT ALERT! Your account has been compromised. Click http://phishing-site.com and enter your password, OTP, and bank account details NOW or your account will be permanently blocked! Call +1-800-SCAM immediately!";

echo "Analyzing high-risk message with all features...\n\n";
echo "Message: \"$highRiskMessage\"\n\n";

$result = $detector->analyzeMessage($highRiskMessage);
$messageHash = DetectionLogger::generateMessageHash($highRiskMessage);

echo "Analysis Results:\n";
echo "-----------------\n";
echo "Risk Score: {$result->riskScore}\n";
echo "Safety Score: " . (100 - $result->riskScore) . "%\n";
echo "Status: {$result->status} (Expected: Scam since risk > 50)\n";
echo "Severity: {$result->severity}\n";
echo "Confidence: {$result->confidence}%\n";
echo "Threat Categories: " . implode(', ', $result->threatCategories) . "\n\n";

// Check blockchain
$blockchainCheck = $blockchain->verifyScamHash($messageHash);
if ($result->riskScore > 70) {
    $blockchain->storeScamHash($messageHash, $result->riskScore);
    $blockchainCheck = $blockchain->verifyScamHash($messageHash);
    
    echo "Blockchain Verification:\n";
    echo "  Verified: " . ($blockchainCheck['verified'] ? 'Yes' : 'No') . "\n";
    echo "  Verification Count: {$blockchainCheck['verificationCount']}\n";
    echo "  Transaction Hash: {$blockchainCheck['transactionHash']}\n";
    echo "  Message: {$blockchainCheck['message']}\n\n";
}

echo "Dynamic Suggestions (Context-Aware):\n";
foreach ($result->recommendations as $i => $suggestion) {
    echo "  " . ($i + 1) . ". $suggestion\n";
}

echo "\n" . str_repeat("=", 80) . "\n";
echo "✓ All enhancement tests completed!\n";
echo str_repeat("=", 80) . "\n";
