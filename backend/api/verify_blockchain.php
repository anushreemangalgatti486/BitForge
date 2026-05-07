<?php
// backend/api/verify_blockchain.php
// Simulates Blockchain verification for the SOC Dashboard

header('Content-Type: application/json');
require_once '../config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Fetch the latest block from admin_activity_log
    $stmt = $db->query("SELECT block_hash, prev_hash, block_index, verification_count FROM admin_activity_log ORDER BY block_index DESC LIMIT 1");
    $latestBlock = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($latestBlock) {
        echo json_encode([
            'success' => true,
            'status' => 'Verified',
            'block_hash' => $latestBlock['block_hash'],
            'prev_hash' => $latestBlock['prev_hash'],
            'block_index' => $latestBlock['block_index'],
            'nodes_active' => rand(15, 30),
            'integrity' => '100%'
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'status' => 'Genesis',
            'block_hash' => '0x0000000000000000',
            'nodes_active' => rand(15, 30),
            'integrity' => '100%'
        ]);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
