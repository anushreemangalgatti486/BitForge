<?php
require_once __DIR__ . '/backend/bootstrap.php';
require_once __DIR__ . '/backend/Database.php';

use StaySafeHub\Database;

$db = Database::getInstance();
$hash = password_hash('Test@123', PASSWORD_BCRYPT, ['cost' => 12]);
$count = $db->update("UPDATE users SET password_hash = ?", [$hash]);

echo "Updated $count users with the correct password hash for Test@123.\n";
