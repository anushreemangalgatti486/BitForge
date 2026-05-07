<?php

namespace StaySafeHub;

/**
 * Keyword analysis for scam detection
 */
class KeywordAnalyzer
{
    /**
     * Find urgency keywords in text (case-insensitive)
     * 
     * @param string $text Text to analyze
     * @return array Array of found urgency keywords
     */
    public function findUrgencyKeywords(string $text): array
    {
        return $this->findKeywords($text, KeywordDictionary::getUrgencyKeywords());
    }

    /**
     * Find money-related keywords in text (case-insensitive)
     * 
     * @param string $text Text to analyze
     * @return array Array of found money keywords
     */
    public function findMoneyKeywords(string $text): array
    {
        return $this->findKeywords($text, KeywordDictionary::getMoneyKeywords());
    }

    /**
     * Find threat-related keywords in text (case-insensitive)
     * 
     * @param string $text Text to analyze
     * @return array Array of found threat keywords
     */
    public function findThreatKeywords(string $text): array
    {
        return $this->findKeywords($text, KeywordDictionary::getThreatKeywords());
    }

    /**
     * Find all keywords in text
     * 
     * @param string $text Text to analyze
     * @return array Array with 'urgency', 'money', and 'threat' keys
     */
    public function findAllKeywords(string $text): array
    {
        return [
            'urgency' => $this->findUrgencyKeywords($text),
            'money' => $this->findMoneyKeywords($text),
            'threat' => $this->findThreatKeywords($text),
        ];
    }

    /**
     * Find keywords from a given list in text (case-insensitive)
     * 
     * @param string $text Text to search
     * @param array $keywords Array of keywords to find
     * @return array Array of found keywords
     */
    private function findKeywords(string $text, array $keywords): array
    {
        $found = [];
        $textLower = mb_strtolower($text);

        foreach ($keywords as $keyword) {
            $keywordLower = mb_strtolower($keyword);
            
            // Use word boundary matching for better accuracy
            // This prevents matching "scam" in "scamper"
            if (preg_match('/\b' . preg_quote($keywordLower, '/') . '\b/u', $textLower)) {
                $found[] = $keyword;
            }
        }

        return array_unique($found);
    }

    /**
     * Count total keywords found in text
     * 
     * @param string $text Text to analyze
     * @return int Total number of keywords found
     */
    public function countKeywords(string $text): int
    {
        $all = $this->findAllKeywords($text);
        return count($all['urgency']) + count($all['money']) + count($all['threat']);
    }

    /**
     * Check if text contains any urgency keywords
     * 
     * @param string $text Text to check
     * @return bool True if urgency keywords found
     */
    public function hasUrgencyKeywords(string $text): bool
    {
        return !empty($this->findUrgencyKeywords($text));
    }

    /**
     * Check if text contains any money keywords
     * 
     * @param string $text Text to check
     * @return bool True if money keywords found
     */
    public function hasMoneyKeywords(string $text): bool
    {
        return !empty($this->findMoneyKeywords($text));
    }

    /**
     * Check if text contains any threat keywords
     * 
     * @param string $text Text to check
     * @return bool True if threat keywords found
     */
    public function hasThreatKeywords(string $text): bool
    {
        return !empty($this->findThreatKeywords($text));
    }
}
