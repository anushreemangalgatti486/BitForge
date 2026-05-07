<?php

/**
 * SecurityUtils
 * 
 * Provides security utilities for input sanitization, CSRF protection,
 * and XSS/SQL injection prevention.
 * 
 * Requirements: 15.4, 15.5, 15.6
 */
class SecurityUtils {
    
    /**
     * Sanitize input to prevent XSS attacks
     * 
     * Removes HTML tags and encodes special characters.
     * 
     * @param string $input Raw input string
     * @return string Sanitized string
     */
    public static function sanitizeInput(string $input): string {
        // Remove HTML tags
        $sanitized = strip_tags($input);
        
        // Encode special characters
        $sanitized = htmlspecialchars($sanitized, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Trim whitespace
        $sanitized = trim($sanitized);
        
        return $sanitized;
    }
    
    /**
     * Sanitize output for HTML display
     * 
     * Encodes special characters to prevent XSS when displaying user content.
     * 
     * @param string $output Content to display
     * @return string Sanitized output
     */
    public static function sanitizeOutput(string $output): string {
        return htmlspecialchars($output, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    /**
     * Generate CSRF token
     * 
     * Creates a secure random token for CSRF protection.
     * 
     * @return string CSRF token
     */
    public static function generateCsrfToken(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_time'] = time();
        
        return $token;
    }
    
    /**
     * Validate CSRF token
     * 
     * Checks if the provided token matches the session token and is not expired.
     * 
     * @param string $token Token to validate
     * @param int $maxAge Maximum age of token in seconds (default: 3600 = 1 hour)
     * @return bool True if token is valid, false otherwise
     */
    public static function validateCsrfToken(string $token, int $maxAge = 3600): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if token exists in session
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }
        
        // Check if token matches
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }
        
        // Check if token is not expired
        if (time() - $_SESSION['csrf_token_time'] > $maxAge) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Detect SQL injection patterns
     * 
     * Checks if input contains common SQL injection patterns.
     * Note: This is a defense-in-depth measure. Always use prepared statements.
     * 
     * @param string $input Input to check
     * @return bool True if SQL injection pattern detected, false otherwise
     */
    public static function detectSqlInjection(string $input): bool {
        $patterns = [
            '/(\bUNION\b.*\bSELECT\b)/i',
            '/(\bSELECT\b.*\bFROM\b)/i',
            '/(\bINSERT\b.*\bINTO\b)/i',
            '/(\bUPDATE\b.*\bSET\b)/i',
            '/(\bDELETE\b.*\bFROM\b)/i',
            '/(\bDROP\b.*\bTABLE\b)/i',
            '/(\bCREATE\b.*\bTABLE\b)/i',
            '/(;.*\bDROP\b)/i',
            '/(;.*\bDELETE\b)/i',
            '/(\bOR\b.*=.*)/i',
            '/(\bAND\b.*=.*)/i',
            '/(\'.*OR.*\'.*=.*\')/i',
            '/(\".*OR.*\".*=.*\")/i',
            '/(\-\-)/i',  // SQL comment
            '/(\/\*.*\*\/)/i',  // SQL comment
            '/(\bEXEC\b)/i',
            '/(\bEXECUTE\b)/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Detect XSS patterns
     * 
     * Checks if input contains common XSS attack patterns.
     * 
     * @param string $input Input to check
     * @return bool True if XSS pattern detected, false otherwise
     */
    public static function detectXss(string $input): bool {
        $patterns = [
            '/<script\b[^>]*>(.*?)<\/script>/is',
            '/<iframe\b[^>]*>(.*?)<\/iframe>/is',
            '/<object\b[^>]*>(.*?)<\/object>/is',
            '/<embed\b[^>]*>/is',
            '/javascript:/is',
            '/on\w+\s*=/is',  // Event handlers like onclick=, onerror=
            '/<img[^>]+src[^>]*>/is',
            '/eval\s*\(/is',
            '/expression\s*\(/is'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Sanitize for SQL (defense in depth)
     * 
     * Removes SQL injection patterns from input.
     * WARNING: This is NOT a replacement for prepared statements!
     * Always use prepared statements for database queries.
     * 
     * @param string $input Input to sanitize
     * @return string Sanitized input
     */
    public static function sanitizeForSql(string $input): string {
        // Remove null bytes
        $sanitized = str_replace("\0", '', $input);
        
        // Remove SQL comments
        $sanitized = preg_replace('/--.*$/m', '', $sanitized);
        $sanitized = preg_replace('/\/\*.*?\*\//s', '', $sanitized);
        
        // Escape single quotes
        $sanitized = str_replace("'", "''", $sanitized);
        
        return $sanitized;
    }
    
    /**
     * Validate file upload
     * 
     * Checks if uploaded file is safe based on MIME type and extension.
     * 
     * @param array $file $_FILES array element
     * @param array $allowedMimeTypes Allowed MIME types
     * @param array $allowedExtensions Allowed file extensions
     * @return bool True if file is valid, false otherwise
     */
    public static function validateFileUpload(
        array $file,
        array $allowedMimeTypes,
        array $allowedExtensions
    ): bool {
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedMimeTypes, true)) {
            return false;
        }
        
        // Check file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Generate secure random string
     * 
     * Creates a cryptographically secure random string.
     * 
     * @param int $length Length of string to generate
     * @return string Random string
     */
    public static function generateSecureRandomString(int $length = 32): string {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Hash sensitive data
     * 
     * Creates a one-way hash of sensitive data for storage.
     * 
     * @param string $data Data to hash
     * @return string Hashed data
     */
    public static function hashData(string $data): string {
        return hash('sha256', $data);
    }
    
    /**
     * Enforce HTTPS
     * 
     * Redirects HTTP requests to HTTPS.
     * 
     * @return void
     */
    public static function enforceHttps(): void {
        if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
            $redirectUrl = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
            header('Location: ' . $redirectUrl, true, 301);
            exit();
        }
    }
    
    /**
     * Set secure headers
     * 
     * Sets security-related HTTP headers.
     * 
     * @return void
     */
    public static function setSecureHeaders(): void {
        // Prevent clickjacking
        header('X-Frame-Options: DENY');
        
        // Enable XSS protection
        header('X-XSS-Protection: 1; mode=block');
        
        // Prevent MIME type sniffing
        header('X-Content-Type-Options: nosniff');
        
        // Enforce HTTPS
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        
        // Content Security Policy
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline';");
    }
    
    /**
     * Get bearer token from Authorization header
     * 
     * @return string|null Token or null if not found
     */
    public static function getBearerToken(): ?string {
        $headers = null;
        if (isset($_SERVER['Authorization'])) {
            $headers = trim($_SERVER["Authorization"]);
        } else if (isset($_SERVER['HTTP_AUTHORIZATION'])) { // Nginx or fast CGI
            $headers = trim($_SERVER["HTTP_AUTHORIZATION"]);
        } elseif (function_exists('apache_request_headers')) {
            $requestHeaders = apache_request_headers();
            $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
            if (isset($requestHeaders['Authorization'])) {
                $headers = trim($requestHeaders['Authorization']);
            }
        }
        
        if (!empty($headers)) {
            if (preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
                return $matches[1];
            }
        }
        return null;
    }
}
