<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$host = getenv('DB_HOST') ?: "localhost";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') ?: "";
$dbname = getenv('DB_NAME') ?: "staysafe";

$conn = new mysqli($host, $user, $pass, $dbname);

$result = $conn->query("SELECT * FROM sms_alerts ORDER BY id DESC LIMIT 20");

$alerts = [];

while ($row = $result->fetch_assoc()) {
    $alerts[] = $row;
}

echo json_encode($alerts);

$conn->close();
?>
