<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");

$host = getenv('DB_HOST') ?: "localhost";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') ?: "";
$dbname = getenv('DB_NAME') ?: "staysafe";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die(json_encode(["error" => "DB Connection failed"]));
}

// Get JSON from Android app
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["message"])) {
    die(json_encode(["error" => "No message provided"]));
}

$message = $conn->real_escape_string($data["message"]);

// 🧠 Simple scam detection logic
$risk = 10;

$msg = strtolower($message);

if (strpos($msg, "otp") !== false) $risk += 40;
if (strpos($msg, "bank") !== false) $risk += 30;
if (strpos($msg, "kyc") !== false) $risk += 25;
if (strpos($msg, "urgent") !== false) $risk += 20;
if (strpos($msg, "click") !== false) $risk += 15;
if (strpos($msg, "http") !== false) $risk += 20;

if ($risk > 100) $risk = 100;

// Save to database
$sql = "INSERT INTO sms_alerts (message, risk) VALUES ('$message', $risk)";
$conn->query($sql);

// Return response
echo json_encode([
    "status" => "success",
    "risk" => $risk
]);

$conn->close();
?>
