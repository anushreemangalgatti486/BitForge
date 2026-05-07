<?php
// backend/api/receive_alert.php
// Webhook for Android App to send detected scam SMS

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data['message_content'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid data. Message content required.']);
    exit;
}

$phone = $data['phone_number'] ?? 'Unknown';
$content = $data['message_content'];
$type = $data['scam_type'] ?? 'Suspicious SMS';
$risk = $data['risk_level'] ?? 'Medium';
$urls = $data['extracted_urls'] ?? '';

try {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("INSERT INTO mobile_alerts (phone_number, message_content, scam_type, risk_level, extracted_urls) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$phone, $content, $type, $risk, $urls]);
    
    echo json_encode(['success' => true, 'alert_id' => $db->lastInsertId(), 'message' => 'Alert received successfully.']);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
