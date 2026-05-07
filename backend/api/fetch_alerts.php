<?php
// backend/api/fetch_alerts.php
// Returns recent mobile alerts for the SOC Dashboard

header('Content-Type: application/json');
require_once '../config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->query("SELECT * FROM mobile_alerts ORDER BY created_at DESC LIMIT 20");
    $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get stats
    $statsStmt = $db->query("SELECT COUNT(*) as active_threats FROM mobile_alerts WHERE status = 'active'");
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'alerts' => $alerts,
        'stats' => $stats
    ]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
