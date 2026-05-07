<?php

namespace StaySafeHub;

/**
 * Main scam detection class that analyzes messages for scam indicators
 */
class ScamDetector
{
    private PatternMatcher $patternMatcher;
    private KeywordAnalyzer $keywordAnalyzer;
    private RiskScorer $riskScorer;

    public function __construct()
    {
        $this->patternMatcher = new PatternMatcher();
        $this->keywordAnalyzer = new KeywordAnalyzer();
        $this->riskScorer = new RiskScorer();
    }

    /**
     * Analyze a message for scam indicators
     * 
     * @param string $message Message to analyze
     * @return AnalysisResult Analysis result with risk score and details
     */
    public function analyzeMessage(string $message): AnalysisResult
    {
        // Parse message and detect patterns
        $patterns = $this->patternMatcher->findAllPatterns($message);
        $keywords = $this->keywordAnalyzer->findAllKeywords($message);

        // Calculate text statistics
        $stats = $this->calculateTextStatistics($message);

        // Aggregate all indicators
        $indicators = array_merge($patterns, $keywords, $stats);

        // Calculate risk score and confidence
        $riskScore = $this->riskScorer->calculateScore($indicators);
        $confidence = $this->riskScorer->calculateConfidence($indicators);
        $status = $this->riskScorer->getStatus($riskScore);
        $colorIndicator = $this->riskScorer->getColorIndicator($riskScore);
        $severity = $this->riskScorer->getSeverity($riskScore);
        $threatCategories = $this->riskScorer->classifyThreatCategories($indicators);

        // Generate detailed analysis
        $detailedAnalysis = $this->generateDetailedAnalysis($indicators);

        // Generate reasons for the score
        $reasons = $this->generateReasons($indicators);

        // Generate recommendations (now with dynamic context)
        $recommendations = $this->generateRecommendations($riskScore, $threatCategories, $indicators, $message);

        // Highlight suspicious terms in the message
        $highlightedText = $this->highlightSuspiciousTerms($message, $indicators);

        return new AnalysisResult(
            $riskScore,
            $confidence,
            $status,
            $colorIndicator,
            $severity,
            $threatCategories,
            $highlightedText,
            $reasons,
            $detailedAnalysis,
            $recommendations,
            $patterns['urls'],
            array_merge($keywords['urgency'], $keywords['money'], $keywords['threat'])
        );
    }

    /**
     * Calculate text statistics for analysis
     * 
     * @param string $text Text to analyze
     * @return array Statistics including caps ratio and exclamation count
     */
    private function calculateTextStatistics(string $text): array
    {
        $length = mb_strlen($text);
        
        if ($length === 0) {
            return [
                'caps_ratio' => 0,
                'exclamation_count' => 0,
            ];
        }

        // Count uppercase letters
        $uppercaseCount = mb_strlen(preg_replace('/[^A-Z]/', '', $text));
        $capsRatio = $uppercaseCount / $length;

        // Count exclamation marks
        $exclamationCount = substr_count($text, '!');

        return [
            'caps_ratio' => $capsRatio,
            'exclamation_count' => $exclamationCount,
        ];
    }

    /**
     * Generate human-readable reasons for the risk score
     * 
     * @param array $indicators Detected indicators
     * @return array Array of reason strings
     */
    private function generateReasons(array $indicators): array
    {
        $reasons = [];

        // Urgency keywords
        if (!empty($indicators['urgency'])) {
            $count = count($indicators['urgency']);
            $reasons[] = "Contains $count urgency keyword(s): " . implode(', ', array_slice($indicators['urgency'], 0, 3));
        }

        // Money keywords
        if (!empty($indicators['money'])) {
            $count = count($indicators['money']);
            $reasons[] = "Contains $count money-related keyword(s): " . implode(', ', array_slice($indicators['money'], 0, 3));
        }

        // Threat keywords
        if (!empty($indicators['threat'])) {
            $count = count($indicators['threat']);
            $reasons[] = "Contains $count threat keyword(s): " . implode(', ', array_slice($indicators['threat'], 0, 3));
        }

        // URLs
        if (!empty($indicators['urls'])) {
            $count = count($indicators['urls']);
            $reasons[] = "Contains $count suspicious URL(s)";
        }

        // Phone numbers
        if (!empty($indicators['phones'])) {
            $count = count($indicators['phones']);
            $reasons[] = "Contains $count phone number(s)";
        }

        // Email addresses
        if (!empty($indicators['emails'])) {
            $count = count($indicators['emails']);
            $reasons[] = "Contains $count email address(es)";
        }

        // Excessive capitalization
        if (isset($indicators['caps_ratio']) && $indicators['caps_ratio'] > 0.3) {
            $percentage = round($indicators['caps_ratio'] * 100);
            $reasons[] = "Excessive capitalization ($percentage% uppercase)";
        }

        // Excessive punctuation
        if (isset($indicators['exclamation_count']) && $indicators['exclamation_count'] > 5) {
            $count = $indicators['exclamation_count'];
            $reasons[] = "Excessive exclamation marks ($count found)";
        }

        if (empty($reasons)) {
            $reasons[] = "No significant scam indicators detected";
        }

        return $reasons;
    }

    /**
     * Generate detailed analysis breakdown
     * 
     * @param array $indicators Detected indicators
     * @return array Detailed analysis by category
     */
    private function generateDetailedAnalysis(array $indicators): array
    {
        return [
            'urgencyIndicators' => $indicators['urgency'] ?? [],
            'financialIndicators' => $indicators['money'] ?? [],
            'suspiciousPatterns' => [
                'urls' => $indicators['urls'] ?? [],
                'phones' => $indicators['phones'] ?? [],
                'emails' => $indicators['emails'] ?? [],
            ],
            'threatIndicators' => $indicators['threat'] ?? [],
            'trustSignals' => $this->identifyTrustSignals($indicators),
            'textAnalysis' => [
                'capsRatio' => round(($indicators['caps_ratio'] ?? 0) * 100, 2),
                'exclamationCount' => $indicators['exclamation_count'] ?? 0,
            ],
        ];
    }

    /**
     * Identify trust signals (positive indicators)
     * 
     * @param array $indicators Detected indicators
     * @return array Array of trust signals
     */
    private function identifyTrustSignals(array $indicators): array
    {
        $trustSignals = [];

        // Low caps ratio is good
        if (isset($indicators['caps_ratio']) && $indicators['caps_ratio'] < 0.1) {
            $trustSignals[] = 'Normal capitalization';
        }

        // No excessive punctuation
        if (isset($indicators['exclamation_count']) && $indicators['exclamation_count'] <= 2) {
            $trustSignals[] = 'Appropriate punctuation';
        }

        // No URLs
        if (empty($indicators['urls'])) {
            $trustSignals[] = 'No suspicious links';
        }

        // No urgency keywords
        if (empty($indicators['urgency'])) {
            $trustSignals[] = 'No pressure tactics';
        }

        // No money keywords
        if (empty($indicators['money'])) {
            $trustSignals[] = 'No financial requests';
        }

        return $trustSignals;
    }

    /**
     * Generate dynamic, context-aware recommendations based on specific threats detected
     * 
     * @param int $riskScore Risk score (0-100)
     * @param array $threatCategories Array of threat categories
     * @param array $indicators All detected indicators
     * @param string $message Original message for context
     * @return array Array of dynamic recommendation strings
     */
    private function generateRecommendations(int $riskScore, array $threatCategories, array $indicators = [], string $message = ''): array
    {
        $recommendations = [];

        // Dynamic URL-specific suggestions
        if (!empty($indicators['urls'])) {
            foreach ($indicators['urls'] as $url) {
                $domain = parse_url($url, PHP_URL_HOST) ?? $url;
                $recommendations[] = "🔗 The link '$url' appears suspicious. Verify the domain '$domain' before clicking.";
            }
        }

        // Dynamic phone number suggestions
        if (!empty($indicators['phones'])) {
            foreach ($indicators['phones'] as $phone) {
                $recommendations[] = "📞 The phone number '$phone' is requesting contact. Verify through official channels first.";
            }
        }

        // Dynamic email suggestions
        if (!empty($indicators['emails'])) {
            foreach ($indicators['emails'] as $email) {
                $recommendations[] = "📧 The email address '$email' may not be legitimate. Verify sender identity before responding.";
            }
        }

        // Urgency + Money combination (high-risk pattern)
        if (!empty($indicators['urgency']) && !empty($indicators['money'])) {
            $urgencyWords = implode(', ', array_slice($indicators['urgency'], 0, 2));
            $moneyWords = implode(', ', array_slice($indicators['money'], 0, 2));
            $recommendations[] = "⚡ This message combines urgency tactics ('$urgencyWords') with financial requests ('$moneyWords') - a common scam pattern. Take time to verify independently.";
        }

        // OTP/Verification code detection
        if (stripos($message, 'otp') !== false || 
            stripos($message, 'verification code') !== false || 
            stripos($message, 'one-time password') !== false ||
            stripos($message, 'security code') !== false) {
            $recommendations[] = "🔐 Never share OTP codes. Legitimate companies will NEVER ask for your OTP.";
        }

        // Password/PIN detection
        if (stripos($message, 'password') !== false || 
            stripos($message, 'pin') !== false ||
            stripos($message, 'passcode') !== false) {
            $recommendations[] = "🔒 Never share your password or PIN. No legitimate service will ask for these via message.";
        }

        // Bank/Account details detection
        if (stripos($message, 'bank account') !== false || 
            stripos($message, 'account number') !== false ||
            stripos($message, 'card number') !== false ||
            stripos($message, 'cvv') !== false) {
            $recommendations[] = "🏦 Never share banking details via message. Contact your bank directly through official channels.";
        }

        // Prize/Lottery scam detection
        if ((stripos($message, 'won') !== false || stripos($message, 'winner') !== false) &&
            (stripos($message, 'prize') !== false || stripos($message, 'lottery') !== false)) {
            $recommendations[] = "🎰 'You've won' messages are classic scam tactics. Legitimate lotteries don't notify winners via unsolicited messages.";
        }

        // Impersonation detection (government, police, tax)
        if (stripos($message, 'police') !== false || 
            stripos($message, 'tax') !== false ||
            stripos($message, 'government') !== false ||
            stripos($message, 'irs') !== false ||
            stripos($message, 'customs') !== false) {
            $recommendations[] = "👮 Government agencies don't threaten via text. Verify through official government websites or phone numbers.";
        }

        // Threat-based recommendations
        if (!empty($indicators['threat'])) {
            $threatWords = implode(', ', array_slice($indicators['threat'], 0, 3));
            $recommendations[] = "⚠️ Threatening language detected ('$threatWords'). Legitimate organizations don't use threats or intimidation.";
        }

        // Excessive urgency
        if (!empty($indicators['urgency']) && count($indicators['urgency']) >= 2) {
            $recommendations[] = "⏰ Multiple urgency indicators detected. Scammers use pressure tactics to prevent you from thinking clearly.";
        }

        // Excessive capitalization
        if (isset($indicators['caps_ratio']) && $indicators['caps_ratio'] > 0.3) {
            $percentage = round($indicators['caps_ratio'] * 100);
            $recommendations[] = "📢 Excessive capitalization ($percentage% uppercase) is often used to create false urgency.";
        }

        // Risk-based action recommendations
        if ($riskScore > 70) {
            $recommendations[] = "🛡️ Recommended action: Block this sender and report to authorities immediately.";
            $recommendations[] = "🚫 Do NOT respond, click links, or share any information.";
        } elseif ($riskScore > 50) {
            $recommendations[] = "⚠️ Exercise extreme caution. Verify sender identity through independent channels.";
            $recommendations[] = "🔍 If this claims to be from a company, contact them directly using official contact information.";
        } else {
            $recommendations[] = "✅ Message appears relatively safe, but always verify sender before taking action.";
        }

        // Category-specific recommendations
        if (in_array('phishing', $threatCategories)) {
            $recommendations[] = "🎣 Phishing detected: Hover over links to see actual destination before clicking.";
        }

        if (in_array('financial', $threatCategories)) {
            $recommendations[] = "💰 Financial scam indicators present. Never send money to unverified contacts.";
        }

        if (in_array('social_engineering', $threatCategories)) {
            $recommendations[] = "🧠 Social engineering tactics detected. Take time to think rationally before acting.";
        }

        // Remove duplicates and limit to most relevant
        return array_values(array_unique($recommendations));
    }

    /**
     * Highlight suspicious terms in the message
     * 
     * @param string $message Original message
     * @param array $indicators Detected indicators
     * @return string Message with highlighted terms
     */
    private function highlightSuspiciousTerms(string $message, array $indicators): string
    {
        $highlighted = $message;

        // Highlight URLs
        if (!empty($indicators['urls'])) {
            foreach ($indicators['urls'] as $url) {
                $highlighted = str_replace($url, "<mark class='url'>$url</mark>", $highlighted);
            }
        }

        // Highlight keywords (urgency, money, threat)
        $allKeywords = array_merge(
            $indicators['urgency'] ?? [],
            $indicators['money'] ?? [],
            $indicators['threat'] ?? []
        );

        foreach ($allKeywords as $keyword) {
            // Case-insensitive replacement with word boundaries
            $pattern = '/\b(' . preg_quote($keyword, '/') . ')\b/i';
            $highlighted = preg_replace($pattern, "<mark class='keyword'>$1</mark>", $highlighted);
        }

        return $highlighted;
    }
}

/**
 * Analysis result data structure
 */
class AnalysisResult
{
    public int $riskScore;
    public int $confidence;
    public string $status;
    public string $colorIndicator;
    public string $severity;
    public array $threatCategories;
    public string $highlightedText;
    public array $reasons;
    public array $detailedAnalysis;
    public array $recommendations;
    public array $flaggedUrls;
    public array $flaggedKeywords;

    public function __construct(
        int $riskScore,
        int $confidence,
        string $status,
        string $colorIndicator,
        string $severity,
        array $threatCategories,
        string $highlightedText,
        array $reasons,
        array $detailedAnalysis,
        array $recommendations,
        array $flaggedUrls,
        array $flaggedKeywords
    ) {
        $this->riskScore = $riskScore;
        $this->confidence = $confidence;
        $this->status = $status;
        $this->colorIndicator = $colorIndicator;
        $this->severity = $severity;
        $this->threatCategories = $threatCategories;
        $this->highlightedText = $highlightedText;
        $this->reasons = $reasons;
        $this->detailedAnalysis = $detailedAnalysis;
        $this->recommendations = $recommendations;
        $this->flaggedUrls = $flaggedUrls;
        $this->flaggedKeywords = $flaggedKeywords;
    }

    /**
     * Convert to array for JSON serialization
     * 
     * @return array Array representation
     */
    public function toArray(): array
    {
        return [
            'riskScore' => $this->riskScore,
            'confidence' => $this->confidence,
            'status' => $this->status,
            'colorIndicator' => $this->colorIndicator,
            'severity' => $this->severity,
            'threatCategories' => $this->threatCategories,
            'highlightedText' => $this->highlightedText,
            'reasons' => $this->reasons,
            'detailedAnalysis' => $this->detailedAnalysis,
            'recommendations' => $this->recommendations,
            'flaggedUrls' => $this->flaggedUrls,
            'flaggedKeywords' => $this->flaggedKeywords,
        ];
    }
}
