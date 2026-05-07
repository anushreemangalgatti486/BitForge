<?php

namespace StaySafeHub;

use PDOException;

/**
 * Logs scam detection analyses to database for history and analytics
 */
class DetectionLogger
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Log a scam detection analysis
     * 
     * @param array $detectionData Detection data to log
     * @return int Detection ID
     * @throws PDOException if logging fails
     */
    public function logDetection(array $detectionData): int
    {
        $query = "INSERT INTO scam_detections (
            user_id,
            message_hash,
            message_preview,
            risk_score,
            confidence_score,
            status,
            severity,
            threat_categories,
            detected_patterns,
            analysis_time_ms,
            ip_address,
            user_agent,
            blockchain_verified,
            verification_count,
            blockchain_tx_hash
        ) VALUES (
            :user_id,
            :message_hash,
            :message_preview,
            :risk_score,
            :confidence_score,
            :status,
            :severity,
            :threat_categories,
            :detected_patterns,
            :analysis_time_ms,
            :ip_address,
            :user_agent,
            :blockchain_verified,
            :verification_count,
            :blockchain_tx_hash
        )";

        $params = [
            ':user_id' => $detectionData['user_id'] ?? null,
            ':message_hash' => $detectionData['message_hash'],
            ':message_preview' => $detectionData['message_preview'],
            ':risk_score' => $detectionData['risk_score'],
            ':confidence_score' => $detectionData['confidence_score'],
            ':status' => $detectionData['status'],
            ':severity' => $detectionData['severity'],
            ':threat_categories' => json_encode($detectionData['threat_categories']),
            ':detected_patterns' => json_encode($detectionData['detected_patterns']),
            ':analysis_time_ms' => $detectionData['analysis_time_ms'],
            ':ip_address' => $detectionData['ip_address'] ?? null,
            ':user_agent' => $detectionData['user_agent'] ?? null,
            ':blockchain_verified' => $detectionData['blockchain_verified'] ?? 0,
            ':verification_count' => $detectionData['verification_count'] ?? 0,
            ':blockchain_tx_hash' => $detectionData['blockchain_tx_hash'] ?? null,
        ];

        return $this->db->insert($query, $params);
    }

    /**
     * Get detection history for a user
     * 
     * @param int $userId User ID
     * @param int $limit Maximum number of records to return
     * @param int $offset Offset for pagination
     * @return array Array of detection records
     */
    public function getUserHistory(int $userId, int $limit = 50, int $offset = 0): array
    {
        $query = "SELECT 
            detection_id,
            message_preview,
            risk_score,
            confidence_score,
            status,
            severity,
            threat_categories,
            created_at
        FROM scam_detections
        WHERE user_id = :user_id
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset";

        $stmt = $this->db->getConnection()->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $results = $stmt->fetchAll();

        // Decode JSON fields
        foreach ($results as &$result) {
            $result['threat_categories'] = json_decode($result['threat_categories'], true);
        }

        return $results;
    }

    /**
     * Get trending threat patterns
     * 
     * @param string $period Time period: 'day', 'week', or 'month'
     * @param int $limit Maximum number of trends to return
     * @return array Array of trending threats with counts
     */
    public function getTrendingThreats(string $period = 'week', int $limit = 10): array
    {
        // Calculate date range
        $dateMap = [
            'day' => '1 DAY',
            'week' => '7 DAY',
            'month' => '30 DAY'
        ];

        $interval = $dateMap[$period] ?? '7 DAY';

        $query = "SELECT 
            severity,
            COUNT(*) as count,
            AVG(risk_score) as avg_risk_score,
            threat_categories
        FROM scam_detections
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL $interval)
        GROUP BY severity
        ORDER BY count DESC
        LIMIT :limit";

        $stmt = $this->db->getConnection()->prepare($query);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get overall statistics
     * 
     * @return array Statistics including total detections, average risk score, etc.
     */
    public function getStatistics(): array
    {
        $query = "SELECT 
            COUNT(*) as total_detections,
            AVG(risk_score) as avg_risk_score,
            MAX(risk_score) as max_risk_score,
            MIN(risk_score) as min_risk_score,
            SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical_count,
            SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as high_count,
            SUM(CASE WHEN severity = 'medium' THEN 1 ELSE 0 END) as medium_count,
            SUM(CASE WHEN severity = 'low' THEN 1 ELSE 0 END) as low_count,
            AVG(analysis_time_ms) as avg_analysis_time
        FROM scam_detections
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

        $result = $this->db->selectOne($query);

        return [
            'total_detections' => (int)($result['total_detections'] ?? 0),
            'avg_risk_score' => round((float)($result['avg_risk_score'] ?? 0), 2),
            'max_risk_score' => (int)($result['max_risk_score'] ?? 0),
            'min_risk_score' => (int)($result['min_risk_score'] ?? 0),
            'severity_breakdown' => [
                'critical' => (int)($result['critical_count'] ?? 0),
                'high' => (int)($result['high_count'] ?? 0),
                'medium' => (int)($result['medium_count'] ?? 0),
                'low' => (int)($result['low_count'] ?? 0),
            ],
            'avg_analysis_time_ms' => round((float)($result['avg_analysis_time'] ?? 0), 2),
        ];
    }

    /**
     * Get count of similar threats (same message hash)
     * 
     * @param string $messageHash Hash of the message
     * @return int Count of similar threats
     */
    public function getSimilarThreatsCount(string $messageHash): int
    {
        $query = "SELECT COUNT(*) as count
        FROM scam_detections
        WHERE message_hash = :message_hash";

        $result = $this->db->selectOne($query, [':message_hash' => $messageHash]);

        return (int)($result['count'] ?? 0);
    }

    /**
     * Generate message hash for deduplication
     * 
     * @param string $message Message to hash
     * @return string SHA-256 hash
     */
    public static function generateMessageHash(string $message): string
    {
        // Normalize message: lowercase, remove extra whitespace
        $normalized = preg_replace('/\s+/', ' ', strtolower(trim($message)));
        return hash('sha256', $normalized);
    }

    /**
     * Generate message preview (first 200 characters)
     * 
     * @param string $message Full message
     * @return string Preview text
     */
    public static function generateMessagePreview(string $message): string
    {
        $preview = substr($message, 0, 200);
        if (strlen($message) > 200) {
            $preview .= '...';
        }
        return $preview;
    }
}
