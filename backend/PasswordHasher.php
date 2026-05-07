<?php

namespace StaySafeHub;

/**
 * Password hashing and verification utility using bcrypt
 */
class PasswordHasher
{
    private const BCRYPT_COST = 12;

    /**
     * Hash a password using bcrypt
     * 
     * @param string $password Plain text password
     * @return string Hashed password
     * @throws \RuntimeException if hashing fails
     */
    public function hash(string $password): string
    {
        $hash = password_hash($password, PASSWORD_BCRYPT, [
            'cost' => self::BCRYPT_COST
        ]);

        if ($hash === false) {
            throw new \RuntimeException('Password hashing failed');
        }

        return $hash;
    }

    /**
     * Verify a password against a hash
     * 
     * @param string $password Plain text password
     * @param string $hash Hashed password
     * @return bool True if password matches hash
     */
    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Check if a hash needs to be rehashed (e.g., cost changed)
     * 
     * @param string $hash Hashed password
     * @return bool True if rehashing is needed
     */
    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, [
            'cost' => self::BCRYPT_COST
        ]);
    }

    /**
     * Validate password meets complexity requirements
     * Requirements: minimum 8 characters, at least one uppercase letter,
     * one lowercase letter, one number, and one special character
     * 
     * @param string $password Password to validate
     * @return bool True if password meets requirements
     */
    public function validatePasswordStrength(string $password): bool
    {
        // Minimum 8 characters
        if (strlen($password) < 8) {
            return false;
        }

        // At least one uppercase letter
        if (!preg_match('/[A-Z]/', $password)) {
            return false;
        }

        // At least one lowercase letter
        if (!preg_match('/[a-z]/', $password)) {
            return false;
        }

        // At least one number
        if (!preg_match('/[0-9]/', $password)) {
            return false;
        }

        // At least one special character
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            return false;
        }

        return true;
    }

    /**
     * Get detailed validation errors for a password
     * 
     * @param string $password Password to validate
     * @return array Array of error messages (empty if valid)
     */
    public function getValidationErrors(string $password): array
    {
        $errors = [];

        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long';
        }

        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }

        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        }

        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number';
        }

        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Password must contain at least one special character';
        }

        return $errors;
    }
}
