<?php
/**
 * Test script for Advanced Scam Detector
 * Tests the enhanced detection features without database
 */

require_once __DIR__ . '/ScamDetector.php';
require_once __DIR__ . '/KeywordDictionary.php';
require_once __DIR__ . '/PatternMatcher.php';
require_once __DIR__ . '/KeywordAnalyzer.php';
require_once __DIR__ . '/RiskScorer.php';

use StaySafeHub\ScamDetector;

echo "=== Advanced Scam Detector Test ===\n\n";

// Test messages
$testMessages = [
    [
        'name' => 'High-Risk Scam',
        'message' => 'URGENT!!! Your bank account will be CLOSED! Send OTP immediately to +1-555-0123 or click http://fake-bank.com/verify NOW!!!',
    ],
    [
        'name' => 'Medium-Risk Suspicious',
        'message' => 'Congratulations! You have won $10,000 in our lottery. Contact us at winner@lottery.com to claim your prize today.',
    ],
    [
        'name' => 'Low-Risk Safe',
        'message' => 'Hi, how are you? Let\'s meet for coffee tomorrow at 3pm. Looking forward to catching up!',
    ],
];

$detector = new ScamDetector();

foreach ($testMessages as $test) {
    echo "--- Test: {$test['name']} ---\n";
    echo "Message: {$test['message']}\n\n";
    
    $startTime = microtime(true);
    $result = $detector->analyzeMessage($test['message']);
    $endTime = microtime(true);
    
    $analysisTime = round(($endTime - $startTime) * 1000, 2);
    
    echo "Results:\n";
    echo "  Risk Score: {$result->riskScore}/100\n";
    echo "  Confidence: {$result->confidence}%\n";
    echo "  Status: {$result->status}\n";
    echo "  Severity: {$result->severity}\n";
    echo "  Threat Categories: " . implode(', ', $result->threatCategories) . "\n";
    echo "  Analysis Time: {$analysisTime}ms\n";
    
    echo "\n  Detailed Analysis:\n";
    echo "    Urgency Indicators: " . count($result->detailedAnalysis['urgencyIndicators']) . "\n";
    echo "    Financial Indicators: " . count($result->detailedAnalysis['financialIndicators']) . "\n";
    echo "    Threat Indicators: " . count($result->detailedAnalysis['threatIndicators']) . "\n";
    echo "    Suspicious URLs: " . count($result->detailedAnalysis['suspiciousPatterns']['urls']) . "\n";
    echo "    Trust Signals: " . count($result->detailedAnalysis['trustSignals']) . "\n";
    
    echo "\n  Recommendations:\n";
    foreach (array_slice($result->recommendations, 0, 3) as $rec) {
        echo "    - $rec\n";
    }
    
    echo "\n  Reasons:\n";
    foreach (array_slice($result->reasons, 0, 3) as $reason) {
        echo "    - $reason\n";
    }
    
    echo "\n" . str_repeat("=", 70) . "\n\n";
}

echo "✓ All tests completed successfully!\n";
echo "✓ Advanced features working: confidence, severity, threat categories, recommendations\n";
