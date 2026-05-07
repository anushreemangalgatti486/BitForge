<?php

namespace StaySafeHub;

/**
 * Pattern matching for URLs, phone numbers, and email addresses
 */
class PatternMatcher
{
    // URL pattern matching http:// or https://
    private const URL_PATTERN = '/https?:\/\/[^\s]+/i';
    
    // Phone number pattern (various formats)
    private const PHONE_PATTERN = '/(\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/';
    
    // Email address pattern
    private const EMAIL_PATTERN = '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/';

    /**
     * Find all URLs in text
     * 
     * @param string $text Text to search
     * @return array Array of URLs found
     */
    public function findUrls(string $text): array
    {
        preg_match_all(self::URL_PATTERN, $text, $matches);
        return $matches[0] ?? [];
    }

    /**
     * Find all phone numbers in text
     * 
     * @param string $text Text to search
     * @return array Array of phone numbers found
     */
    public function findPhoneNumbers(string $text): array
    {
        preg_match_all(self::PHONE_PATTERN, $text, $matches);
        return $matches[0] ?? [];
    }

    /**
     * Find all email addresses in text
     * 
     * @param string $text Text to search
     * @return array Array of email addresses found
     */
    public function findEmails(string $text): array
    {
        preg_match_all(self::EMAIL_PATTERN, $text, $matches);
        return $matches[0] ?? [];
    }

    /**
     * Check if text contains any URLs
     * 
     * @param string $text Text to check
     * @return bool True if URLs found
     */
    public function hasUrls(string $text): bool
    {
        return preg_match(self::URL_PATTERN, $text) === 1;
    }

    /**
     * Check if text contains any phone numbers
     * 
     * @param string $text Text to check
     * @return bool True if phone numbers found
     */
    public function hasPhoneNumbers(string $text): bool
    {
        return preg_match(self::PHONE_PATTERN, $text) === 1;
    }

    /**
     * Check if text contains any email addresses
     * 
     * @param string $text Text to check
     * @return bool True if email addresses found
     */
    public function hasEmails(string $text): bool
    {
        return preg_match(self::EMAIL_PATTERN, $text) === 1;
    }

    /**
     * Find all patterns in text
     * 
     * @param string $text Text to search
     * @return array Array with 'urls', 'phones', and 'emails' keys
     */
    public function findAllPatterns(string $text): array
    {
        return [
            'urls' => $this->findUrls($text),
            'phones' => $this->findPhoneNumbers($text),
            'emails' => $this->findEmails($text),
        ];
    }
}
