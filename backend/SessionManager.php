<?php

namespace StaySafeHub;

use DateTime;
use DateInterval;

/**
 * Session management with 30-minute timeout
 */
class SessionManager
{
    private Database $db;
    private const SESSION_LIFETIME_MINUTES = 30;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Create a new session for a user
     * 
     * @param int $userId User ID
     * @return string Session ID
     * @throws \Exception if session creation fails
     */
    public function createSession(int $userId): string
    {
        $sessionId = $this->generateSecureSessionId();
        $now = new DateTime();
        $expiresAt = (clone $now)->add(new DateInterval('PT' . self::SESSION_LIFETIME_MINUTES . 'M'));

        $query = 'INSERT INTO sessions (session_id, user_id, created_at, last_activity, expires_at) 
                  VALUES (?, ?, ?, ?, ?)';
        
        $this->db->execute($query, [
            $sessionId,
            $userId,
            $now->format('Y-m-d H:i:s'),
            $now->format('Y-m-d H:i:s'),
            $expiresAt->format('Y-m-d H:i:s')
        ]);

        return $sessionId;
    }

    /**
     * Validate a session and check if it's still active
     * 
     * @param string $sessionId Session ID to validate
     * @return array|null Session data with user info, or null if invalid
     */
    public function validateSession(string $sessionId): ?array
    {
        // Clean up expired sessions first
        $this->cleanupExpiredSessions();

        $query = 'SELECT s.session_id, s.user_id, s.last_activity, s.expires_at,
                         u.username, u.email, u.role
                  FROM sessions s
                  JOIN users u ON s.user_id = u.user_id
                  WHERE s.session_id = ? AND s.expires_at > NOW()';
        
        $session = $this->db->selectOne($query, [$sessionId]);

        if ($session === null) {
            return null;
        }

        // Check if session has been inactive for more than 30 minutes
        $lastActivity = new DateTime($session['last_activity']);
        $now = new DateTime();
        $inactiveMinutes = ($now->getTimestamp() - $lastActivity->getTimestamp()) / 60;

        if ($inactiveMinutes > self::SESSION_LIFETIME_MINUTES) {
            $this->destroySession($sessionId);
            return null;
        }

        // Update last activity timestamp
        $this->updateLastActivity($sessionId);

        return $session;
    }

    /**
     * Update the last activity timestamp for a session
     * 
     * @param string $sessionId Session ID
     */
    private function updateLastActivity(string $sessionId): void
    {
        $now = new DateTime();
        $expiresAt = (clone $now)->add(new DateInterval('PT' . self::SESSION_LIFETIME_MINUTES . 'M'));

        $query = 'UPDATE sessions 
                  SET last_activity = ?, expires_at = ?
                  WHERE session_id = ?';
        
        $this->db->update($query, [
            $now->format('Y-m-d H:i:s'),
            $expiresAt->format('Y-m-d H:i:s'),
            $sessionId
        ]);
    }

    /**
     * Destroy a session
     * 
     * @param string $sessionId Session ID to destroy
     * @return bool True if session was destroyed
     */
    public function destroySession(string $sessionId): bool
    {
        $query = 'DELETE FROM sessions WHERE session_id = ?';
        $affected = $this->db->update($query, [$sessionId]);
        return $affected > 0;
    }

    /**
     * Destroy all sessions for a user
     * 
     * @param int $userId User ID
     * @return int Number of sessions destroyed
     */
    public function destroyUserSessions(int $userId): int
    {
        $query = 'DELETE FROM sessions WHERE user_id = ?';
        return $this->db->update($query, [$userId]);
    }

    /**
     * Clean up expired sessions from database
     * 
     * @return int Number of sessions cleaned up
     */
    public function cleanupExpiredSessions(): int
    {
        $query = 'DELETE FROM sessions WHERE expires_at < NOW()';
        return $this->db->update($query);
    }

    /**
     * Get all active sessions for a user
     * 
     * @param int $userId User ID
     * @return array Array of active sessions
     */
    public function getUserSessions(int $userId): array
    {
        $query = 'SELECT session_id, created_at, last_activity, expires_at
                  FROM sessions
                  WHERE user_id = ? AND expires_at > NOW()
                  ORDER BY last_activity DESC';
        
        return $this->db->select($query, [$userId]);
    }

    /**
     * Generate a cryptographically secure session ID
     * 
     * @return string 64-character hexadecimal session ID
     */
    private function generateSecureSessionId(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Get session lifetime in minutes
     * 
     * @return int Session lifetime in minutes
     */
    public function getSessionLifetime(): int
    {
        return self::SESSION_LIFETIME_MINUTES;
    }
}
