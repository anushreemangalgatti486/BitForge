<?php

/**
 * Real-time Stream API (Server-Sent Events)
 * 
 * Pushes live updates for stats and reports to the frontend.
 */

// SSE requires these headers
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');

// Disable output buffering
if (ob_get_level() > 0) {
    ob_end_clean();
}

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../utils/SecurityUtils.php';

use StaySafeHub\Database;

// Try to get token from query param (SSE doesn't support custom headers easily)
// The frontend will send ?token=SESSION_ID
$token = $_GET['token'] ?? '';
if (!$token) {
    echo "event: error\n";
    echo "data: " . json_encode(['message' => 'Unauthorized']) . "\n\n";
    flush();
    exit();
}

$db = Database::getInstance();

// Validate user session
$sess = $db->selectOne(
    'SELECT s.user_id, u.role 
     FROM sessions s 
     JOIN users u ON s.user_id = u.user_id 
     WHERE s.session_id = ? AND s.expires_at > NOW()',
    [$token]
);

if (!$sess) {
    echo "event: error\n";
    echo "data: " . json_encode(['message' => 'Invalid token']) . "\n\n";
    flush();
    exit();
}

$isAdmin = ($sess['role'] === 'admin');
$userId = $sess['user_id'];

// Keep track of the last updated time to only send changes if possible, or just send regular polling
// Since we want simple real-time, we will query every 3 seconds.

// Max execution time should be unlimited for SSE, but PHP limits might kill it
// We will let the client reconnect when the connection drops
set_time_limit(0);

// Close session to avoid locking
session_write_close();

$lastReportCount = -1;
$lastPendingCount = -1;
$lastAdminActionCount = -1;
$userLastReplyTime = '';

// Send a heartbeat every 3 seconds to keep connection alive
$pingCounter = 0;

while (true) {
    if (connection_aborted()) {
        break;
    }

    $pingCounter++;

    try {
        if ($isAdmin) {
            // Admin gets global stats and reports update notification
            $totalReports = $db->selectOne('SELECT COUNT(*) c FROM fraud_reports')['c'] ?? 0;
            $pendingRep   = $db->selectOne('SELECT COUNT(*) c FROM fraud_reports WHERE status="pending"')['c'] ?? 0;
            $totalLogs    = $db->selectOne('SELECT COUNT(*) c FROM admin_activity_log')['c'] ?? 0;

            if ($totalReports !== $lastReportCount || $pendingRep !== $lastPendingCount || $totalLogs !== $lastAdminActionCount || $pingCounter % 10 === 0) {
                
                $lastReportCount = $totalReports;
                $lastPendingCount = $pendingRep;
                $lastAdminActionCount = $totalLogs;

                $data = [
                    'type' => 'admin_update',
                    'stats' => [
                        'total_reports' => (int)$totalReports,
                        'pending_reports' => (int)$pendingRep,
                        'activity_logs' => (int)$totalLogs
                    ]
                ];

                echo "event: message\n";
                echo "data: " . json_encode($data) . "\n\n";
                flush();
            }

        } else {
            // User gets updates about their own reports
            $latestReply = $db->selectOne(
                'SELECT replied_at FROM fraud_reports WHERE user_id = ? AND replied_at IS NOT NULL ORDER BY replied_at DESC LIMIT 1',
                [$userId]
            );

            $currentReplyTime = $latestReply ? $latestReply['replied_at'] : '';

            if ($currentReplyTime !== $userLastReplyTime || $pingCounter % 10 === 0) {
                $userLastReplyTime = $currentReplyTime;

                $data = [
                    'type' => 'user_update',
                    'has_new_reply' => true,
                    'timestamp' => time()
                ];

                echo "event: message\n";
                echo "data: " . json_encode($data) . "\n\n";
                flush();
            }
        }
    } catch (Exception $e) {
        // Ignore DB errors in loop, just wait
    }

    // Send heartbeat to keep connection alive (Nginx/Apache proxy timeouts)
    if ($pingCounter % 5 === 0) {
        echo ": heartbeat\n\n";
        flush();
    }

    sleep(3);
}
