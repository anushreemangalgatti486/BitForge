<?php
require 'backend/Database.php';
try {
    $db = new Database();
    echo "SUCCESS\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
