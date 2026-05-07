<?php

namespace StaySafeHub;

/**
 * Dictionary of keywords for scam detection
 */
class KeywordDictionary
{
    /**
     * Urgency-related keywords that create pressure to act quickly
     */
    public const URGENCY_KEYWORDS = [
        'urgent',
        'immediately',
        'act now',
        'limited time',
        'expires',
        'expiring',
        'hurry',
        'last chance',
        'today only',
        'don\'t miss',
        'act fast',
        'right now',
        'asap',
        'as soon as possible',
        'time sensitive',
        'deadline',
        'final notice',
        'last warning',
        'respond now',
        'instant',
        'quick',
        'fast',
    ];

    /**
     * Money-related keywords often used in financial scams
     */
    public const MONEY_KEYWORDS = [
        'prize',
        'winner',
        'claim',
        'payment',
        'refund',
        'bank account',
        'credit card',
        'verify account',
        'suspended account',
        'confirm identity',
        'tax refund',
        'lottery',
        'inheritance',
        'million',
        'thousand',
        'wire transfer',
        'bitcoin',
        'cryptocurrency',
        'cash',
        'money',
        'reward',
        'bonus',
        'free money',
        'earn',
        'profit',
        'investment',
        'deposit',
        'withdraw',
        'transfer',
        'account number',
        'routing number',
        'cvv',
        'pin',
        'password',
    ];

    /**
     * Threat-related keywords that create fear or urgency
     */
    public const THREAT_KEYWORDS = [
        'suspended',
        'blocked',
        'locked',
        'unauthorized',
        'security alert',
        'verify now',
        'confirm now',
        'account closed',
        'legal action',
        'arrest',
        'police',
        'court',
        'lawsuit',
        'fraud',
        'investigation',
        'penalty',
        'fine',
        'jail',
        'criminal',
        'violation',
        'breach',
        'hacked',
        'compromised',
        'stolen',
        'theft',
    ];

    /**
     * Get all urgency keywords
     * 
     * @return array Array of urgency keywords
     */
    public static function getUrgencyKeywords(): array
    {
        return self::URGENCY_KEYWORDS;
    }

    /**
     * Get all money-related keywords
     * 
     * @return array Array of money keywords
     */
    public static function getMoneyKeywords(): array
    {
        return self::MONEY_KEYWORDS;
    }

    /**
     * Get all threat-related keywords
     * 
     * @return array Array of threat keywords
     */
    public static function getThreatKeywords(): array
    {
        return self::THREAT_KEYWORDS;
    }

    /**
     * Get all keywords combined
     * 
     * @return array Array of all keywords
     */
    public static function getAllKeywords(): array
    {
        return array_merge(
            self::URGENCY_KEYWORDS,
            self::MONEY_KEYWORDS,
            self::THREAT_KEYWORDS
        );
    }
}
