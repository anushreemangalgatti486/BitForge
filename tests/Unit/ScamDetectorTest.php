<?php

namespace StaySafeHub\Tests\Unit;

use PHPUnit\Framework\TestCase;
use StaySafeHub\ScamDetector;

class ScamDetectorTest extends TestCase
{
    private ScamDetector $detector;

    protected function setUp(): void
    {
        $this->detector = new ScamDetector();
    }

    public function testAnalyzeKnownScamMessage(): void
    {
        $scamMessage = "URGENT! You've won a prize of $1,000,000! Click here immediately: http://scam.com to claim your prize before it expires!";
        
        $result = $this->detector->analyzeMessage($scamMessage);
        
        $this->assertGreaterThanOrEqual(0, $result->riskScore);
        $this->assertLessThanOrEqual(100, $result->riskScore);
        $this->assertGreaterThan(50, $result->riskScore, 'Known scam should have high risk score');
        $this->assertContains($result->status, ['Safe', 'Suspicious', 'Scam']);
        $this->assertNotEmpty($result->reasons);
        $this->assertNotEmpty($result->flaggedUrls);
        $this->assertNotEmpty($result->flaggedKeywords);
    }

    public function testAnalyzeLegitimateMessage(): void
    {
        $legitMessage = "Hi, how are you? Let's meet for coffee tomorrow at 3pm.";
        
        $result = $this->detector->analyzeMessage($legitMessage);
        
        $this->assertGreaterThanOrEqual(0, $result->riskScore);
        $this->assertLessThanOrEqual(100, $result->riskScore);
        $this->assertLessThan(40, $result->riskScore, 'Legitimate message should have low risk score');
        $this->assertContains($result->status, ['Safe', 'Suspicious', 'Scam']);
    }

    public function testAnalyzeEmptyMessage(): void
    {
        $result = $this->detector->analyzeMessage('');
        
        $this->assertEquals(0, $result->riskScore);
        $this->assertEquals('Safe', $result->status);
    }

    public function testAnalyzeMessageWithURL(): void
    {
        $message = "Check out this link: http://example.com";
        
        $result = $this->detector->analyzeMessage($message);
        
        $this->assertNotEmpty($result->flaggedUrls);
        $this->assertContains('http://example.com', $result->flaggedUrls);
    }

    public function testAnalyzeMessageWithUrgencyKeywords(): void
    {
        $message = "URGENT! Act now immediately!";
        
        $result = $this->detector->analyzeMessage($message);
        
        $this->assertGreaterThan(0, $result->riskScore);
        $this->assertNotEmpty($result->flaggedKeywords);
    }

    public function testAnalyzeMessageWithMoneyKeywords(): void
    {
        $message = "You won a prize! Claim your refund now!";
        
        $result = $this->detector->analyzeMessage($message);
        
        $this->assertGreaterThan(0, $result->riskScore);
        $this->assertNotEmpty($result->flaggedKeywords);
    }

    public function testAnalyzeVeryLongMessage(): void
    {
        $longMessage = str_repeat("This is a test message. ", 200);
        
        $result = $this->detector->analyzeMessage($longMessage);
        
        $this->assertGreaterThanOrEqual(0, $result->riskScore);
        $this->assertLessThanOrEqual(100, $result->riskScore);
    }

    public function testRiskScoreBounds(): void
    {
        $testMessages = [
            '',
            'Hello',
            'URGENT! Prize! Winner! Click http://scam.com NOW!!!',
            str_repeat('!', 100),
        ];

        foreach ($testMessages as $message) {
            $result = $this->detector->analyzeMessage($message);
            $this->assertGreaterThanOrEqual(0, $result->riskScore, "Risk score should be >= 0");
            $this->assertLessThanOrEqual(100, $result->riskScore, "Risk score should be <= 100");
        }
    }

    public function testStatusMapping(): void
    {
        // Test that status correctly maps to risk score ranges
        $safeMessage = "Hello, how are you?";
        $result = $this->detector->analyzeMessage($safeMessage);
        
        if ($result->riskScore <= 30) {
            $this->assertEquals('Safe', $result->status);
        } elseif ($result->riskScore <= 70) {
            $this->assertEquals('Suspicious', $result->status);
        } else {
            $this->assertEquals('Scam', $result->status);
        }
    }

    public function testAnalysisResultStructure(): void
    {
        $result = $this->detector->analyzeMessage("Test message");
        
        $this->assertIsInt($result->riskScore);
        $this->assertIsString($result->status);
        $this->assertIsString($result->colorIndicator);
        $this->assertIsString($result->highlightedText);
        $this->assertIsArray($result->reasons);
        $this->assertIsArray($result->flaggedUrls);
        $this->assertIsArray($result->flaggedKeywords);
    }

    public function testToArrayMethod(): void
    {
        $result = $this->detector->analyzeMessage("Test message");
        $array = $result->toArray();
        
        $this->assertIsArray($array);
        $this->assertArrayHasKey('riskScore', $array);
        $this->assertArrayHasKey('status', $array);
        $this->assertArrayHasKey('colorIndicator', $array);
        $this->assertArrayHasKey('highlightedText', $array);
        $this->assertArrayHasKey('reasons', $array);
        $this->assertArrayHasKey('flaggedUrls', $array);
        $this->assertArrayHasKey('flaggedKeywords', $array);
    }
}
