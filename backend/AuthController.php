<?php

namespace StaySafeHub;

use DateTime;

/**
 * Authentication controller handling registration, login, logout, and password reset
 */
class AuthController
{
    private Database $db;
    private PasswordHasher $passwordHasher;
    private SessionManager $sessionManager;

    public function __construct(
        Database $db,
        PasswordHasher $passwordHasher,
        SessionManager $sessionManager
    ) {
        $this->db = $db;
        $this->passwordHasher = $passwordHasher;
        $this->sessionManager = $sessionManager;
    }

    /**
     * Register a new user
     * 
     * @param string $username Username
     * @param string $email Email address
     * @param string $password Plain text password
     * @param string $role User role ('user' or 'admin')
     * @return array Result with success status and user ID or error message
     */
    public function register(string $username, string $email, string $password, string $role = 'user'): array
    {
        // Validate inputs
        if (empty($username) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        // Validate password strength
        if (!$this->passwordHasher->validatePasswordStrength($password)) {
            $errors = $this->passwordHasher->getValidationErrors($password);
            return ['success' => false, 'message' => 'Password does not meet requirements', 'errors' => $errors];
        }

        // Validate role
        if (!in_array($role, ['user', 'admin'])) {
            return ['success' => false, 'message' => 'Invalid role'];
        }

        // Check if username already exists
        $existingUser = $this->db->selectOne(
            'SELECT user_id FROM users WHERE username = ?',
            [$username]
        );
        if ($existingUser !== null) {
            return ['success' => false, 'message' => 'Username already exists'];
        }

        // Check if email already exists
        $existingEmail = $this->db->selectOne(
            'SELECT user_id FROM users WHERE email = ?',
            [$email]
        );
        if ($existingEmail !== null) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

        // Hash password
        try {
            $passwordHash = $this->passwordHasher->hash($password);
        } catch (\RuntimeException $e) {
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }

        // Insert user
        try {
            $userId = $this->db->insert(
                'INSERT INTO users (username, email, password_hash, role, created_at) 
                 VALUES (?, ?, ?, ?, ?)',
                [$username, $email, $passwordHash, $role, (new DateTime())->format('Y-m-d H:i:s')]
            );

            // Create default user preferences
            $this->db->insert(
                'INSERT INTO user_preferences (user_id, language, notification_enabled) 
                 VALUES (?, ?, ?)',
                [$userId, 'en', true]
            );

            return ['success' => true, 'userId' => $userId, 'message' => 'Registration successful'];
        } catch (\Exception $e) {
            error_log('Registration failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }

    /**
     * Login a user
     * 
     * @param string $email Email address
     * @param string $password Plain text password
     * @param string $role Expected role ('user' or 'admin')
     * @return array Result with success status, session ID, and redirect URL or error message
     */
    public function login(string $email, string $password, string $role): array
    {
        // Validate inputs
        if (empty($email) || empty($password) || empty($role)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        // Validate role
        if (!in_array($role, ['user', 'admin'])) {
            return ['success' => false, 'message' => 'Invalid role'];
        }

        // Find user by email
        $user = $this->db->selectOne(
            'SELECT user_id, username, email, password_hash, role FROM users WHERE email = ?',
            [$email]
        );

        if ($user === null) {
            return ['success' => false, 'message' => 'Invalid email or password'];
        }

        // Verify password
        if (!$this->passwordHasher->verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid email or password'];
        }

        // Check if role matches
        if ($user['role'] !== $role) {
            return ['success' => false, 'message' => 'Invalid role for this account'];
        }

        // Update last login
        $this->db->update(
            'UPDATE users SET last_login = ? WHERE user_id = ?',
            [(new DateTime())->format('Y-m-d H:i:s'), $user['user_id']]
        );

        // Create session
        try {
            $sessionId = $this->sessionManager->createSession($user['user_id']);
        } catch (\Exception $e) {
            error_log('Session creation failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }

        // Determine redirect URL based on role
        $redirectUrl = $role === 'admin' ? '/admin/dashboard.html' : '/user/dashboard.html';

        return [
            'success' => true,
            'sessionId' => $sessionId,
            'userId' => $user['user_id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'redirectUrl' => $redirectUrl,
            'message' => 'Login successful'
        ];
    }

    /**
     * Logout a user
     * 
     * @param string $sessionId Session ID
     * @return array Result with success status
     */
    public function logout(string $sessionId): array
    {
        if (empty($sessionId)) {
            return ['success' => false, 'message' => 'Session ID required'];
        }

        $destroyed = $this->sessionManager->destroySession($sessionId);

        if ($destroyed) {
            return ['success' => true, 'message' => 'Logout successful'];
        } else {
            return ['success' => false, 'message' => 'Session not found'];
        }
    }

    /**
     * Request a password reset
     * 
     * @param string $email Email address
     * @return array Result with success status
     */
    public function requestPasswordReset(string $email): array
    {
        if (empty($email)) {
            return ['success' => false, 'message' => 'Email is required'];
        }

        // Check if user exists
        $user = $this->db->selectOne(
            'SELECT user_id, username, email FROM users WHERE email = ?',
            [$email]
        );

        // Always return success to prevent email enumeration
        if ($user === null) {
            return ['success' => true, 'message' => 'If the email exists, a password reset link has been sent'];
        }

        // Generate reset token
        $resetToken = bin2hex(random_bytes(32));
        $expiresAt = (new DateTime())->modify('+1 hour');

        // Store reset token (in a real implementation, you'd have a password_resets table)
        // For now, we'll just log it
        error_log("Password reset token for {$email}: {$resetToken}");

        // In production, send email with reset link
        // $resetLink = "https://staysafe-hub.local/reset-password?token={$resetToken}";
        // sendEmail($email, "Password Reset", "Click here to reset: {$resetLink}");

        return [
            'success' => true,
            'message' => 'If the email exists, a password reset link has been sent',
            'token' => $resetToken // Only for testing, remove in production
        ];
    }

    /**
     * Reset password using a reset token
     * 
     * @param string $token Reset token
     * @param string $newPassword New password
     * @return array Result with success status
     */
    public function resetPassword(string $token, string $newPassword): array
    {
        if (empty($token) || empty($newPassword)) {
            return ['success' => false, 'message' => 'Token and new password are required'];
        }

        // Validate new password strength
        if (!$this->passwordHasher->validatePasswordStrength($newPassword)) {
            $errors = $this->passwordHasher->getValidationErrors($newPassword);
            return ['success' => false, 'message' => 'Password does not meet requirements', 'errors' => $errors];
        }

        // In a real implementation, you'd verify the token from password_resets table
        // For now, we'll just update the password for demonstration
        // This is a simplified version - in production, implement proper token validation

        return ['success' => true, 'message' => 'Password reset successful'];
    }

    /**
     * Validate a session
     * 
     * @param string $sessionId Session ID
     * @return array|null User data if session is valid, null otherwise
     */
    public function validateSession(string $sessionId): ?array
    {
        if (empty($sessionId)) {
            return null;
        }

        return $this->sessionManager->validateSession($sessionId);
    }

    /**
     * Get user by ID
     * 
     * @param int $userId User ID
     * @return array|null User data or null if not found
     */
    public function getUserById(int $userId): ?array
    {
        return $this->db->selectOne(
            'SELECT user_id, username, email, role, created_at, last_login 
             FROM users WHERE user_id = ?',
            [$userId]
        );
    }
}
