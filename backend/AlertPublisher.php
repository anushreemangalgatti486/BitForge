<?php

require_once 'Database.php';

/**
 * AlertPublisher
 * 
 * Creates and broadcasts security alerts to users.
 * Manages real-time threat notifications.
 * 
 * Requirements: 13.6, 13.7, 14.1, 14.2, 14.3, 14.4, 14.5
 */
class AlertPublisher {
    private Database $db;
    
    /**
     * Constructor
     * 
     * @param Database $db Database connection instance
     */
    public function __construct(Database $db) {
        $this->db = $db;
    }
    
    /**
     * Create alert
     * 
     * Creates a new security alert.
     * 
     * @param string $title Alert title
     * @param string $message Alert message
     * @param string $threatType Type of threat (e.g., 'whatsapp_scam', 'fake_job', 'phishing')
     * @param int $createdBy User ID of creator (admin)
     * @return int Alert ID of created alert
     * @throws Exception If validation fails or database operation fails
     */
    public function createAlert(string $title, string $message, string $threatType, int $createdBy): int {
        if (empty($title)) {
            throw new Exception('Alert title is required');
        }
        
        if (empty($message)) {
            throw new Exception('Alert message is required');
        }
        
        if (empty($threatType)) {
            throw new Exception('Threat type is required');
        }
        
        $sql = "INSERT INTO security_alerts (title, message, threat_type, created_by, created_at, updated_at) 
                VALUES (:title, :message, :threat_type, :created_by, NOW(), NOW())";
        
        $params = [
            ':title' => $title,
            ':message' => $message,
            ':threat_type' => $threatType,
            ':created_by' => $createdBy
        ];
        
        $this->db->execute($sql, $params);
        
        $alertId = (int) $this->db->getConnection()->lastInsertId();
        
        // Get the created alert for broadcasting
        $alert = $this->getAlertById($alertId);
        if ($alert) {
            $this->broadcastToActiveSessions($alert);
        }
        
        return $alertId;
    }
    
    /**
     * Update alert
     * 
     * Updates an existing security alert.
     * 
     * @param int $id Alert ID
     * @param string $title New alert title
     * @param string $message New alert message
     * @return bool True if updated successfully
     * @throws Exception If validation fails
     */
    public function updateAlert(int $id, string $title, string $message): bool {
        if (empty($title)) {
            throw new Exception('Alert title is required');
        }
        
        if (empty($message)) {
            throw new Exception('Alert message is required');
        }
        
        $sql = "UPDATE security_alerts 
                SET title = :title, message = :message, updated_at = NOW() 
                WHERE alert_id = :id";
        
        $params = [
            ':id' => $id,
            ':title' => $title,
            ':message' => $message
        ];
        
        $this->db->execute($sql, $params);
        
        // Get updated alert for broadcasting
        $alert = $this->getAlertById($id);
        if ($alert) {
            $this->broadcastToActiveSessions($alert);
        }
        
        return true;
    }
    
    /**
     * Get recent alerts
     * 
     * Retrieves the most recent security alerts.
     * 
     * @param int $limit Maximum number of alerts to retrieve (default: 10)
     * @return array Array of alert objects ordered by creation date (newest first)
     */
    public function getRecentAlerts(int $limit = 10): array {
        $sql = "SELECT alert_id, title, message, threat_type, created_by, created_at, updated_at 
                FROM security_alerts 
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        $params = [':limit' => $limit];
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get alert by ID
     * 
     * Retrieves a specific security alert.
     * 
     * @param int $id Alert ID
     * @return array|null Alert object or null if not found
     */
    public function getAlertById(int $id): ?array {
        $sql = "SELECT alert_id, title, message, threat_type, created_by, created_at, updated_at 
                FROM security_alerts 
                WHERE alert_id = :id";
        
        $params = [':id' => $id];
        $result = $this->db->fetch($sql, $params);
        
        return $result ?: null;
    }
    
    /**
     * Get alerts by threat type
     * 
     * Retrieves alerts filtered by threat type.
     * 
     * @param string $threatType Threat type to filter by
     * @param int $limit Maximum number of alerts to retrieve (default: 10)
     * @return array Array of alert objects
     */
    public function getAlertsByThreatType(string $threatType, int $limit = 10): array {
        $sql = "SELECT alert_id, title, message, threat_type, created_by, created_at, updated_at 
                FROM security_alerts 
                WHERE threat_type = :threat_type 
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        $params = [
            ':threat_type' => $threatType,
            ':limit' => $limit
        ];
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Delete alert
     * 
     * Deletes a security alert.
     * 
     * @param int $id Alert ID
     * @return bool True if deleted successfully
     */
    public function deleteAlert(int $id): bool {
        $sql = "DELETE FROM security_alerts WHERE alert_id = :id";
        $params = [':id' => $id];
        
        $this->db->execute($sql, $params);
        
        return true;
    }
    
    /**
     * Broadcast alert to active sessions
     * 
     * Broadcasts an alert to all active user sessions.
     * In a real implementation, this would use WebSockets, Server-Sent Events,
     * or a message queue. For this implementation, we store the alert in a
     * session-accessible location.
     * 
     * @param array $alert Alert object to broadcast
     * @return void
     */
    public function broadcastToActiveSessions(array $alert): void {
        // In a production system, this would:
        // 1. Use WebSockets (e.g., Socket.io, Ratchet) for real-time push
        // 2. Use Server-Sent Events (SSE) for one-way server-to-client streaming
        // 3. Use a message queue (e.g., Redis Pub/Sub, RabbitMQ) for scalability
        // 4. Store in a cache (e.g., Redis) with TTL for polling-based systems
        
        // For this implementation, we'll use a simple file-based approach
        // that can be polled by the frontend
        $broadcastFile = __DIR__ . '/../uploads/alerts_broadcast.json';
        
        // Load existing broadcasts
        $broadcasts = [];
        if (file_exists($broadcastFile)) {
            $content = file_get_contents($broadcastFile);
            $broadcasts = json_decode($content, true) ?: [];
        }
        
        // Add new alert with timestamp
        $broadcasts[] = [
            'alert' => $alert,
            'broadcast_time' => time()
        ];
        
        // Keep only last 50 broadcasts to prevent file from growing indefinitely
        $broadcasts = array_slice($broadcasts, -50);
        
        // Save broadcasts
        file_put_contents($broadcastFile, json_encode($broadcasts, JSON_PRETTY_PRINT));
    }
    
    /**
     * Get broadcasted alerts
     * 
     * Retrieves alerts that have been broadcasted since a given timestamp.
     * Used by frontend to poll for new alerts.
     * 
     * @param int $since Unix timestamp to get alerts since
     * @return array Array of broadcasted alerts
     */
    public function getBroadcastedAlerts(int $since = 0): array {
        $broadcastFile = __DIR__ . '/../uploads/alerts_broadcast.json';
        
        if (!file_exists($broadcastFile)) {
            return [];
        }
        
        $content = file_get_contents($broadcastFile);
        $broadcasts = json_decode($content, true) ?: [];
        
        // Filter broadcasts since the given timestamp
        $recentBroadcasts = array_filter($broadcasts, function($broadcast) use ($since) {
            return $broadcast['broadcast_time'] > $since;
        });
        
        // Return just the alert objects
        return array_map(function($broadcast) {
            return $broadcast['alert'];
        }, array_values($recentBroadcasts));
    }
    
    /**
     * Get total alert count
     * 
     * Returns the total number of alerts in the system.
     * 
     * @return int Total number of alerts
     */
    public function getTotalAlertCount(): int {
        $sql = "SELECT COUNT(*) as count FROM security_alerts";
        
        $result = $this->db->fetch($sql);
        return (int) ($result['count'] ?? 0);
    }
}
