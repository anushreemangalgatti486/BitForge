<?php

namespace StaySafeHub;

/**
 * Advanced risk scoring algorithm for scam detection
 * Includes weighted scoring, confidence calculation, and severity classification
 */
class RiskScorer
{
    /**
     * Weights for different threat indicators
     */
    private const WEIGHTS = [
        'urgency_keywords' => 15,      // Per keyword found
        'money_keywords' => 20,        // Per keyword found
        'threat_keywords' => 18,       // Per keyword found
        'suspicious_urls' => 25,       // Per URL found
        'phone_numbers' => 10,         // Per number found
        'email_addresses' => 8,        // Per email found
        'excessive_caps' => 15,        // If >30% uppercase
        'excessive_punctuation' => 10, // If >5 exclamation marks
    ];

    /**
     * Confidence weights for different indicators
     * Higher weight = more confident in the detection
     */
    private const CONFIDENCE_WEIGHTS = [
        'urgency_keywords' => 8,
        'money_keywords' => 10,
        'threat_keywords' => 9,
        'suspicious_urls' => 12,
        'phone_numbers' => 7,
        'email_addresses' => 6,
        'excessive_caps' => 5,
        'excessive_punctuation' => 4,
    ];

    /**
     * Calculate risk score from indicators
     * 
     * @param array $indicators Array of detected indicators
     * @return int Risk score (0-100)
     */
    public function calculateScore(array $indicators): int
    {
        $score = 0;

        // Urgency keywords
        if (isset($indicators['urgency']) && is_array($indicators['urgency'])) {
            $score += count($indicators['urgency']) * self::WEIGHTS['urgency_keywords'];
        }

        // Money-related keywords
        if (isset($indicators['money']) && is_array($indicators['money'])) {
            $score += count($indicators['money']) * self::WEIGHTS['money_keywords'];
        }

        // Threat keywords
        if (isset($indicators['threat']) && is_array($indicators['threat'])) {
            $score += count($indicators['threat']) * self::WEIGHTS['threat_keywords'];
        }

        // Suspicious URLs
        if (isset($indicators['urls']) && is_array($indicators['urls'])) {
            $score += count($indicators['urls']) * self::WEIGHTS['suspicious_urls'];
        }

        // Phone numbers
        if (isset($indicators['phones']) && is_array($indicators['phones'])) {
            $score += count($indicators['phones']) * self::WEIGHTS['phone_numbers'];
        }

        // Email addresses
        if (isset($indicators['emails']) && is_array($indicators['emails'])) {
            $score += count($indicators['emails']) * self::WEIGHTS['email_addresses'];
        }

        // Excessive capitalization (>30% uppercase)
        if (isset($indicators['caps_ratio']) && $indicators['caps_ratio'] > 0.3) {
            $score += self::WEIGHTS['excessive_caps'];
        }

        // Excessive punctuation (>5 exclamation marks)
        if (isset($indicators['exclamation_count']) && $indicators['exclamation_count'] > 5) {
            $score += self::WEIGHTS['excessive_punctuation'];
        }

        // Cap at 100
        return min($score, 100);
    }

    /**
     * Calculate confidence score (how certain we are about the risk assessment)
     * 
     * @param array $indicators Array of detected indicators
     * @return int Confidence score (0-100)
     */
    public function calculateConfidence(array $indicators): int
    {
        $confidenceScore = 0;
        $maxPossibleConfidence = 0;

        // Calculate confidence based on number and type of indicators found
        $indicatorTypes = [
            'urgency' => 'urgency_keywords',
            'money' => 'money_keywords',
            'threat' => 'threat_keywords',
            'urls' => 'suspicious_urls',
            'phones' => 'phone_numbers',
            'emails' => 'email_addresses',
        ];

        foreach ($indicatorTypes as $key => $weightKey) {
            $maxPossibleConfidence += self::CONFIDENCE_WEIGHTS[$weightKey];
            
            if (isset($indicators[$key]) && is_array($indicators[$key]) && !empty($indicators[$key])) {
                $confidenceScore += self::CONFIDENCE_WEIGHTS[$weightKey];
            }
        }

        // Add confidence for text statistics
        if (isset($indicators['caps_ratio']) && $indicators['caps_ratio'] > 0.3) {
            $confidenceScore += self::CONFIDENCE_WEIGHTS['excessive_caps'];
        }
        $maxPossibleConfidence += self::CONFIDENCE_WEIGHTS['excessive_caps'];

        if (isset($indicators['exclamation_count']) && $indicators['exclamation_count'] > 5) {
            $confidenceScore += self::CONFIDENCE_WEIGHTS['excessive_punctuation'];
        }
        $maxPossibleConfidence += self::CONFIDENCE_WEIGHTS['excessive_punctuation'];

        // Calculate percentage
        if ($maxPossibleConfidence === 0) {
            return 50; // Default confidence if no indicators
        }

        $confidence = (int)round(($confidenceScore / $maxPossibleConfidence) * 100);

        // Boost confidence if multiple indicator types are present
        $indicatorCount = 0;
        foreach ($indicatorTypes as $key => $weightKey) {
            if (isset($indicators[$key]) && is_array($indicators[$key]) && !empty($indicators[$key])) {
                $indicatorCount++;
            }
        }

        // Add bonus confidence for multiple indicator types (more evidence = higher confidence)
        if ($indicatorCount >= 3) {
            $confidence = min(100, $confidence + 15);
        } elseif ($indicatorCount >= 2) {
            $confidence = min(100, $confidence + 10);
        }

        return max(0, min(100, $confidence));
    }

    /**
     * Classify threat categories based on indicators
     * 
     * @param array $indicators Array of detected indicators
     * @return array Array of threat category strings
     */
    public function classifyThreatCategories(array $indicators): array
    {
        $categories = [];

        // Phishing indicators (URLs + emails)
        if (!empty($indicators['urls']) || !empty($indicators['emails'])) {
            $categories[] = 'phishing';
        }

        // Financial threat (money keywords + phone numbers)
        if (!empty($indicators['money'])) {
            $categories[] = 'financial';
        }

        // Urgency/pressure tactics
        if (!empty($indicators['urgency'])) {
            $categories[] = 'urgency';
        }

        // Impersonation/threat
        if (!empty($indicators['threat'])) {
            $categories[] = 'impersonation';
        }

        // Social engineering (excessive punctuation/caps)
        if ((isset($indicators['caps_ratio']) && $indicators['caps_ratio'] > 0.3) ||
            (isset($indicators['exclamation_count']) && $indicators['exclamation_count'] > 5)) {
            $categories[] = 'social_engineering';
        }

        return array_unique($categories);
    }

    /**
     * Determine severity level based on risk score
     * 
     * @param int $score Risk score (0-100)
     * @return string Severity: "low", "medium", "high", or "critical"
     */
    public function getSeverity(int $score): string
    {
        if ($score >= 80) {
            return 'critical';
        } elseif ($score >= 60) {
            return 'high';
        } elseif ($score >= 30) {
            return 'medium';
        } else {
            return 'low';
        }
    }

    /**
     * Get status based on risk score
     * New threshold: Risk score above 50% = HIGH RISK SCAM
     * 
     * @param int $score Risk score (0-100)
     * @return string Status: "Safe" or "HIGH RISK - SCAM"
     */
    public function getStatus(int $score): string
    {
        // If risk_score > 50, classify as HIGH RISK SCAM
        if ($score > 50) {
            return 'HIGH RISK - SCAM';
        } else {
            return 'Safe';
        }
    }

    /**
     * Get color indicator for risk score
     * Updated: Risk > 50 = RED
     * 
     * @param int $score Risk score (0-100)
     * @return string Color: "green" or "red"
     */
    public function getColorIndicator(int $score): string
    {
        // Risk score > 50 = RED (SCAM)
        // Risk score <= 50 = GREEN (SAFE)
        if ($score > 50) {
            return 'red';
        } else {
            return 'green';
        }
    }

    /**
     * Get weight for a specific indicator type
     * 
     * @param string $indicatorType Type of indicator
     * @return int Weight value
     */
    public function getWeight(string $indicatorType): int
    {
        return self::WEIGHTS[$indicatorType] ?? 0;
    }

    /**
     * Get all weights
     * 
     * @return array Array of weights
     */
    public function getAllWeights(): array
    {
        return self::WEIGHTS;
    }
}
