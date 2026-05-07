<?php

namespace StaySafeHub\Utils;

/**
 * Rate limiting utility to prevent API abuse
 * Uses file-based storage for simplicity (can be upgraded to Redis/Memcached)
 */
class RateLimiter
{
    private string $storageDir;
    private int $maxRequests;
    private int $timeWindow; // in seconds

    /**
     * Constructor
     * 
     * @param int $maxRequests Maximum requests allowed in time window
     * @param int $timeWindow Time window in seconds (default: 60)
     * @param string|null $storageDir Directory to store rate limit data
     */
    public function __construct(int $maxRequests = 20, int $timeWindow = 60, ?string $storageDir = null)
    {
        $this->maxRequests = $maxRequests;
        $this->timeWindow = $timeWindow;
        $this->storageDir = $storageDir ?? sys_get_temp_dir() . '/staysafe_ratelimit';
        
        // Create storage directory if it doesn't exist
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }
    }

    /**
     * Check if request is allowed for given identifier (IP address)
     * 
     * @param string $identifier Unique identifier (usually IP address)
     * @return bool True if request is allowed, false if rate limit exceeded
     */
    public function isAllowed(string $identifier): bool
    {
        $key = $this->getKey($identifier);
        $data = $this->getData($key);
        
        $now = time();
        $windowStart = $now - $this->timeWindow;
        
        // Filter out old requests outside the time window
        $data['requests'] = array_filter($data['requests'], function($timestamp) use ($windowStart) {
            return $timestamp > $windowStart;
        });
        
        // Check if limit exceeded
        if (count($data['requests']) >= $this->maxRequests) {
            $this->saveData($key, $data);
            return false;
        }
        
        // Add current request
        $data['requests'][] = $now;
        $this->saveData($key, $data);
        
        return true;
    }

    /**
     * Get remaining requests for identifier
     * 
     * @param string $identifier Unique identifier
     * @return int Number of remaining requests
     */
    public function getRemainingRequests(string $identifier): int
    {
        $key = $this->getKey($identifier);
        $data = $this->getData($key);
        
        $now = time();
        $windowStart = $now - $this->timeWindow;
        
        // Filter out old requests
        $data['requests'] = array_filter($data['requests'], function($timestamp) use ($windowStart) {
            return $timestamp > $windowStart;
        });
        
        return max(0, $this->maxRequests - count($data['requests']));
    }

    /**
     * Get time until rate limit resets (in seconds)
     * 
     * @param string $identifier Unique identifier
     * @return int Seconds until reset
     */
    public function getResetTime(string $identifier): int
    {
        $key = $this->getKey($identifier);
        $data = $this->getData($key);
        
        if (empty($data['requests'])) {
            return 0;
        }
        
        $oldestRequest = min($data['requests']);
        $resetTime = $oldestRequest + $this->timeWindow;
        
        return max(0, $resetTime - time());
    }

    /**
     * Reset rate limit for identifier
     * 
     * @param string $identifier Unique identifier
     */
    public function reset(string $identifier): void
    {
        $key = $this->getKey($identifier);
        $file = $this->getFilePath($key);
        
        if (file_exists($file)) {
            unlink($file);
        }
    }

    /**
     * Clean up old rate limit files
     * Removes files older than time window
     */
    public function cleanup(): void
    {
        $files = glob($this->storageDir . '/*.json');
        $now = time();
        
        foreach ($files as $file) {
            if (filemtime($file) < $now - $this->timeWindow) {
                unlink($file);
            }
        }
    }

    /**
     * Generate storage key from identifier
     * 
     * @param string $identifier Unique identifier
     * @return string Hashed key
     */
    private function getKey(string $identifier): string
    {
        return hash('sha256', $identifier);
    }

    /**
     * Get file path for key
     * 
     * @param string $key Storage key
     * @return string File path
     */
    private function getFilePath(string $key): string
    {
        return $this->storageDir . '/' . $key . '.json';
    }

    /**
     * Get data for key
     * 
     * @param string $key Storage key
     * @return array Data array with 'requests' key
     */
    private function getData(string $key): array
    {
        $file = $this->getFilePath($key);
        
        if (!file_exists($file)) {
            return ['requests' => []];
        }
        
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        
        return $data ?: ['requests' => []];
    }

    /**
     * Save data for key
     * 
     * @param string $key Storage key
     * @param array $data Data to save
     */
    private function saveData(string $key, array $data): void
    {
        $file = $this->getFilePath($key);
        file_put_contents($file, json_encode($data));
    }

    /**
     * Get client IP address
     * Handles proxies and load balancers
     * 
     * @return string Client IP address
     */
    public static function getClientIp(): string
    {
        // Check for proxy headers
        $headers = [
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR'
        ];
        
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                
                // Handle comma-separated IPs (X-Forwarded-For)
                if (strpos($ip, ',') !== false) {
                    $ips = explode(',', $ip);
                    $ip = trim($ips[0]);
                }
                
                // Validate IP
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return '0.0.0.0';
    }
}
