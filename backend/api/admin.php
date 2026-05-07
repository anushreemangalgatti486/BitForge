<?php
/**
 * Admin Panel API
 * Endpoints: stats, users, reports, reply, activity, blockchain
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../utils/SecurityUtils.php';

use StaySafeHub\Database;

// ── Auth guard ────────────────────────────────────────────────
function requireAdmin(): array {
    $sessionId = SecurityUtils::getBearerToken() ?? $_SERVER['HTTP_X_SESSION_ID'] ?? $_GET['session_id'] ?? '';
    if (!$sessionId) { jsonError('Unauthorized', 401); }

    $db   = Database::getInstance();
    $sess = $db->selectOne(
        'SELECT s.user_id, u.role, u.username, u.email
         FROM sessions s JOIN users u ON s.user_id = u.user_id
         WHERE s.session_id = ? AND s.expires_at > NOW()',
        [$sessionId]
    );
    if (!$sess || $sess['role'] !== 'admin') { jsonError('Forbidden – admin only', 403); }
    return $sess;
}

function jsonError(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit();
}

function jsonOk(array $data): void {
    echo json_encode(array_merge(['success' => true], $data));
    exit();
}

// ── Blockchain logger ─────────────────────────────────────────
function logAdminAction(int $adminId, string $action, string $targetType, ?int $targetId, string $details, string $ip): void {
    $db = Database::getInstance();

    // Get last block
    $last = $db->selectOne('SELECT block_hash, block_index FROM admin_activity_log ORDER BY log_id DESC LIMIT 1');
    $prevHash   = $last ? $last['block_hash']  : str_repeat('0', 64);
    $blockIndex = $last ? $last['block_index'] + 1 : 0;

    // Build block data
    $blockData = json_encode([
        'index'       => $blockIndex,
        'admin_id'    => $adminId,
        'action'      => $action,
        'target_type' => $targetType,
        'target_id'   => $targetId,
        'details'     => $details,
        'prev_hash'   => $prevHash,
        'timestamp'   => time(),
    ]);
    $blockHash = hash('sha256', $blockData);

    $db->insert(
        'INSERT INTO admin_activity_log
         (admin_id, action, target_type, target_id, details, ip_address, block_hash, prev_hash, block_index)
         VALUES (?,?,?,?,?,?,?,?,?)',
        [$adminId, $action, $targetType, $targetId, $details, $ip, $blockHash, $prevHash, $blockIndex]
    );
}

// ── Router ────────────────────────────────────────────────────
$action = $_GET['action'] ?? 'stats';
$db     = Database::getInstance();
$ip     = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

try {
    switch ($action) {

        // ── Dashboard stats ───────────────────────────────────
        case 'stats':
            $admin = requireAdmin();

            $totalUsers   = $db->selectOne('SELECT COUNT(*) c FROM users WHERE role="user"')['c'] ?? 0;
            $totalAdmins  = $db->selectOne('SELECT COUNT(*) c FROM users WHERE role="admin"')['c'] ?? 0;
            $totalReports = $db->selectOne('SELECT COUNT(*) c FROM fraud_reports')['c'] ?? 0;
            $pendingRep   = $db->selectOne('SELECT COUNT(*) c FROM fraud_reports WHERE status="pending"')['c'] ?? 0;
            $resolvedRep  = $db->selectOne('SELECT COUNT(*) c FROM fraud_reports WHERE status="resolved"')['c'] ?? 0;
            $totalBlocks  = $db->selectOne('SELECT COUNT(*) c FROM blockchain_scam_registry')['c'] ?? 0;
            $totalLogs    = $db->selectOne('SELECT COUNT(*) c FROM admin_activity_log')['c'] ?? 0;

            // Recent registrations (last 7 days)
            $newUsers = $db->selectOne(
                'SELECT COUNT(*) c FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
            )['c'] ?? 0;

            // Scam type breakdown
            $scamTypes = $db->select(
                'SELECT scam_type, COUNT(*) cnt FROM fraud_reports GROUP BY scam_type ORDER BY cnt DESC LIMIT 5'
            );

            jsonOk([
                'stats' => [
                    'total_users'    => (int)$totalUsers,
                    'total_admins'   => (int)$totalAdmins,
                    'total_reports'  => (int)$totalReports,
                    'pending_reports'=> (int)$pendingRep,
                    'resolved_reports'=> (int)$resolvedRep,
                    'blockchain_entries' => (int)$totalBlocks,
                    'activity_logs'  => (int)$totalLogs,
                    'new_users_7d'   => (int)$newUsers,
                    'scam_type_breakdown' => $scamTypes,
                ]
            ]);
            break;

        // ── All users ─────────────────────────────────────────
        case 'users':
            $admin = requireAdmin();
            $limit  = min((int)($_GET['limit'] ?? 50), 200);
            $offset = (int)($_GET['offset'] ?? 0);
            $search = $_GET['search'] ?? '';

            $where  = $search ? 'WHERE username LIKE ? OR email LIKE ?' : '';
            $params = $search ? ["%$search%", "%$search%"] : [];

            $users = $db->select(
                "SELECT user_id, username, email, role, created_at, last_login
                 FROM users $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset",
                $params
            );
            $total = $db->selectOne("SELECT COUNT(*) c FROM users $where", $params)['c'] ?? 0;

            jsonOk(['users' => $users, 'total' => (int)$total]);
            break;

        // ── All reports ───────────────────────────────────────
        case 'reports':
            $admin  = requireAdmin();
            $limit  = min((int)($_GET['limit'] ?? 50), 200);
            $offset = (int)($_GET['offset'] ?? 0);
            $status = $_GET['status'] ?? '';

            $where  = $status ? 'WHERE fr.status = ?' : '';
            $params = $status ? [$status] : [];

            $reports = $db->select(
                "SELECT fr.report_id, fr.user_id, fr.name, fr.message_content, fr.scam_type,
                        fr.screenshot_path, fr.status, fr.admin_reply, fr.replied_at,
                        fr.created_at, u.username, u.email,
                        rr.reply_text AS latest_reply, rr.created_at AS reply_date,
                        adm.username AS replied_by_name
                 FROM fraud_reports fr
                 LEFT JOIN users u   ON fr.user_id   = u.user_id
                 LEFT JOIN report_replies rr ON rr.reply_id = (
                     SELECT MAX(reply_id) FROM report_replies WHERE report_id = fr.report_id
                 )
                 LEFT JOIN users adm ON rr.admin_id = adm.user_id
                 $where
                 ORDER BY fr.created_at DESC
                 LIMIT $limit OFFSET $offset",
                $params
            );
            $total = $db->selectOne("SELECT COUNT(*) c FROM fraud_reports fr $where", $params)['c'] ?? 0;

            jsonOk(['reports' => $reports, 'total' => (int)$total]);
            break;

        // ── Reply to report ───────────────────────────────────
        case 'reply':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { jsonError('POST required', 405); }
            $admin = requireAdmin();
            $body  = json_decode(file_get_contents('php://input'), true);

            $reportId  = (int)($body['report_id'] ?? 0);
            $replyText = trim($body['reply_text'] ?? '');
            $status    = $body['status'] ?? 'reviewed';

            if (!$reportId || !$replyText) { jsonError('report_id and reply_text required'); }
            if (!in_array($status, ['pending','reviewed','resolved','rejected'])) { jsonError('Invalid status'); }

            // Check report exists
            $report = $db->selectOne('SELECT report_id, user_id FROM fraud_reports WHERE report_id = ?', [$reportId]);
            if (!$report) { jsonError('Report not found', 404); }

            // Insert reply
            $replyId = $db->insert(
                'INSERT INTO report_replies (report_id, admin_id, reply_text, status) VALUES (?,?,?,?)',
                [$reportId, $admin['user_id'], $replyText, $status]
            );

            // Update report status + inline reply
            $db->update(
                'UPDATE fraud_reports SET status=?, admin_reply=?, replied_at=NOW(), replied_by=? WHERE report_id=?',
                [$status, $replyText, $admin['user_id'], $reportId]
            );

            // Blockchain log
            logAdminAction(
                $admin['user_id'], 'reply_report', 'report', $reportId,
                "Status: $status | Reply: " . substr($replyText, 0, 100), $ip
            );

            jsonOk(['reply_id' => $replyId, 'message' => 'Reply sent successfully']);
            break;

        // ── Activity log (blockchain) ─────────────────────────
        case 'activity':
            $admin  = requireAdmin();
            $limit  = min((int)($_GET['limit'] ?? 50), 200);
            $offset = (int)($_GET['offset'] ?? 0);

            $logs = $db->select(
                "SELECT al.log_id, al.action, al.target_type, al.target_id, al.details,
                        al.ip_address, al.block_hash, al.prev_hash, al.block_index, al.created_at,
                        u.username AS admin_name
                 FROM admin_activity_log al
                 JOIN users u ON al.admin_id = u.user_id
                 ORDER BY al.log_id DESC
                 LIMIT $limit OFFSET $offset"
            );
            $total = $db->selectOne('SELECT COUNT(*) c FROM admin_activity_log')['c'] ?? 0;

            jsonOk(['logs' => $logs, 'total' => (int)$total]);
            break;

        // ── Blockchain registry ───────────────────────────────
        case 'blockchain':
            $admin  = requireAdmin();
            $limit  = min((int)($_GET['limit'] ?? 30), 100);
            $offset = (int)($_GET['offset'] ?? 0);

            $blocks = $db->select(
                "SELECT id, message_hash, risk_score, verification_count,
                        transaction_hash, block_hash, prev_hash, block_index,
                        first_seen, last_seen
                 FROM blockchain_scam_registry
                 ORDER BY block_index DESC
                 LIMIT $limit OFFSET $offset"
            );
            $total = $db->selectOne('SELECT COUNT(*) c FROM blockchain_scam_registry')['c'] ?? 0;

            jsonOk(['blocks' => $blocks, 'total' => (int)$total]);
            break;

        // ── Update report status (without reply) ──────────────
        case 'update_status':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { jsonError('POST required', 405); }
            $admin    = requireAdmin();
            $body     = json_decode(file_get_contents('php://input'), true);
            $reportId = (int)($body['report_id'] ?? 0);
            $status   = $body['status'] ?? '';

            if (!$reportId || !in_array($status, ['pending','reviewed','resolved','rejected'])) {
                jsonError('Invalid parameters');
            }

            $db->update('UPDATE fraud_reports SET status=? WHERE report_id=?', [$status, $reportId]);
            logAdminAction($admin['user_id'], 'update_status', 'report', $reportId, "New status: $status", $ip);

            jsonOk(['message' => 'Status updated']);
            break;

        // ── Delete user (admin only) ──────────────────────────
        case 'delete_user':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { jsonError('POST required', 405); }
            $admin  = requireAdmin();
            $body   = json_decode(file_get_contents('php://input'), true);
            $userId = (int)($body['user_id'] ?? 0);

            if (!$userId || $userId === $admin['user_id']) { jsonError('Invalid user_id'); }

            $user = $db->selectOne('SELECT username FROM users WHERE user_id=?', [$userId]);
            if (!$user) { jsonError('User not found', 404); }

            $db->update('DELETE FROM users WHERE user_id=?', [$userId]);
            logAdminAction($admin['user_id'], 'delete_user', 'user', $userId, "Deleted: {$user['username']}", $ip);

            jsonOk(['message' => 'User deleted']);
            break;

        default:
            jsonError('Unknown action', 400);
    }
} catch (Exception $e) {
    error_log('Admin API error: ' . $e->getMessage());
    jsonError('Server error: ' . $e->getMessage(), 500);
}
