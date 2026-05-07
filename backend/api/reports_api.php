<?php
/**
 * Unified Reports API
 * Handles: submit, list (user), list (admin), reply, status
 * 
 * GET  ?action=my_reports&session_id=xxx        → user's own reports
 * POST ?action=submit                           → submit new report
 * GET  ?action=all&session_id=xxx               → admin: all reports
 * POST ?action=reply                            → admin: reply to report
 * POST ?action=update_status                    → admin: change status
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

// ── DB connection ─────────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    // Load .env
    $envFile = __DIR__ . '/../../.env';
    if (file_exists($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) continue;
            [$k, $v] = explode('=', $line, 2);
            putenv(trim($k) . '=' . trim($v));
        }
    }

    $host   = getenv('DB_HOST') ?: 'localhost';
    $dbname = getenv('DB_NAME') ?: 'staysafe_hub';
    $user   = getenv('DB_USER') ?: 'root';
    $pass   = getenv('DB_PASS') ?: '';

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

// ── Helpers ───────────────────────────────────────────────────
function ok(array $data): void {
    echo json_encode(array_merge(['success' => true], $data));
    exit();
}
function fail(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit();
}

function getSession(): ?array {
    $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? $_GET['session_id'] ?? $_POST['session_id'] ?? '';
    if (!$sid) return null;
    try {
        $db = getDB();
        return $db->prepare('SELECT s.user_id, s.session_id, u.role, u.username, u.email
            FROM sessions s JOIN users u ON s.user_id = u.user_id
            WHERE s.session_id = ? AND s.expires_at > NOW()')
            ->execute([$sid]) ? $db->prepare('SELECT s.user_id, s.session_id, u.role, u.username, u.email
            FROM sessions s JOIN users u ON s.user_id = u.user_id
            WHERE s.session_id = ? AND s.expires_at > NOW()') : null;
    } catch (Exception $e) { return null; }
}

function getSessionData(): ?array {
    $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? $_GET['session_id'] ?? $_POST['session_id'] ?? '';
    if (!$sid) return null;
    try {
        $db   = getDB();
        $stmt = $db->prepare('SELECT s.user_id, s.session_id, u.role, u.username, u.email
            FROM sessions s JOIN users u ON s.user_id = u.user_id
            WHERE s.session_id = ? AND s.expires_at > NOW()');
        $stmt->execute([$sid]);
        return $stmt->fetch() ?: null;
    } catch (Exception $e) { return null; }
}

function logAdminAction(int $adminId, string $action, string $targetType, ?int $targetId, string $details): void {
    try {
        $db   = getDB();
        $last = $db->query('SELECT block_hash, block_index FROM admin_activity_log ORDER BY log_id DESC LIMIT 1')->fetch();
        $prev = $last ? $last['block_hash']  : str_repeat('0', 64);
        $idx  = $last ? $last['block_index'] + 1 : 0;
        $hash = hash('sha256', json_encode([$idx, $adminId, $action, $targetId, $details, $prev, time()]));
        $ip   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $db->prepare('INSERT INTO admin_activity_log
            (admin_id,action,target_type,target_id,details,ip_address,block_hash,prev_hash,block_index)
            VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$adminId, $action, $targetType, $targetId, $details, $ip, $hash, $prev, $idx]);
    } catch (Exception $e) { /* non-fatal */ }
}

// ── Router ────────────────────────────────────────────────────
$action = $_GET['action'] ?? (json_decode(file_get_contents('php://input'), true)['action'] ?? '');
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    switch ($action) {

        // ── Submit report (user) ──────────────────────────────
        case 'submit':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('POST required', 405);

            $db   = getDB();
            $sess = getSessionData();

            // Allow guest submission with userId=1 fallback for demo
            $userId = $sess ? (int)$sess['user_id'] : (int)($body['userId'] ?? 1);

            $name    = trim($body['name']           ?? '');
            $message = trim($body['messageContent'] ?? '');
            $type    = trim($body['scamType']       ?? '');

            if (!$message) fail('Message content is required');
            if (!$type)    fail('Scam type is required');

            // Ensure user exists (for FK)
            $userExists = $db->prepare('SELECT user_id FROM users WHERE user_id = ?');
            $userExists->execute([$userId]);
            if (!$userExists->fetch()) $userId = 1; // fallback to admin user

            $stmt = $db->prepare('INSERT INTO fraud_reports
                (user_id, name, message_content, scam_type, status, created_at)
                VALUES (?, ?, ?, ?, "pending", NOW())');
            $stmt->execute([$userId, $name ?: null, $message, $type]);
            $reportId = (int)$db->lastInsertId();

            ok(['reportId' => $reportId, 'message' => 'Report submitted successfully']);
            break;

        // ── My reports (user) ─────────────────────────────────
        case 'my_reports':
            $db   = getDB();
            $sess = getSessionData();
            $userId = $sess ? (int)$sess['user_id'] : (int)($_GET['userId'] ?? 0);
            if (!$userId) fail('Authentication required', 401);

            $stmt = $db->prepare('SELECT r.report_id, r.name, r.message_content, r.scam_type,
                r.status, r.admin_reply, r.replied_at, r.created_at,
                adm.username AS replied_by_name
                FROM fraud_reports r
                LEFT JOIN users adm ON r.replied_by = adm.user_id
                WHERE r.user_id = ?
                ORDER BY r.created_at DESC');
            $stmt->execute([$userId]);
            ok(['reports' => $stmt->fetchAll()]);
            break;

        // ── All reports (admin) ───────────────────────────────
        case 'all':
            $db   = getDB();
            $sess = getSessionData();
            if (!$sess || $sess['role'] !== 'admin') fail('Admin access required', 403);

            $status = $_GET['status'] ?? '';
            $limit  = min((int)($_GET['limit'] ?? 50), 200);
            $offset = (int)($_GET['offset'] ?? 0);

            $where  = $status ? 'WHERE fr.status = ?' : '';
            $params = $status ? [$status] : [];

            $stmt = $db->prepare("SELECT fr.report_id, fr.user_id, fr.name, fr.message_content,
                fr.scam_type, fr.screenshot_path, fr.status, fr.admin_reply, fr.replied_at,
                fr.created_at, u.username, u.email,
                adm.username AS replied_by_name
                FROM fraud_reports fr
                LEFT JOIN users u   ON fr.user_id   = u.user_id
                LEFT JOIN users adm ON fr.replied_by = adm.user_id
                $where
                ORDER BY fr.created_at DESC
                LIMIT $limit OFFSET $offset");
            $stmt->execute($params);
            $reports = $stmt->fetchAll();

            $cntStmt = $db->prepare("SELECT COUNT(*) FROM fraud_reports fr $where");
            $cntStmt->execute($params);
            $total = (int)$cntStmt->fetchColumn();

            ok(['reports' => $reports, 'total' => $total]);
            break;

        // ── Reply to report (admin) ───────────────────────────
        case 'reply':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('POST required', 405);
            $db   = getDB();
            $sess = getSessionData();
            if (!$sess || $sess['role'] !== 'admin') fail('Admin access required', 403);

            $reportId  = (int)($body['report_id'] ?? 0);
            $replyText = trim($body['reply_text'] ?? '');
            $status    = $body['status'] ?? 'reviewed';

            if (!$reportId || !$replyText) fail('report_id and reply_text required');
            if (!in_array($status, ['pending','reviewed','resolved','rejected'])) fail('Invalid status');

            // Check report exists
            $check = $db->prepare('SELECT report_id FROM fraud_reports WHERE report_id = ?');
            $check->execute([$reportId]);
            if (!$check->fetch()) fail('Report not found', 404);

            // Insert into report_replies
            $db->prepare('INSERT INTO report_replies (report_id, admin_id, reply_text, status) VALUES (?,?,?,?)')
               ->execute([$reportId, $sess['user_id'], $replyText, $status]);
            $replyId = (int)$db->lastInsertId();

            // Update fraud_reports
            $db->prepare('UPDATE fraud_reports SET status=?, admin_reply=?, replied_at=NOW(), replied_by=? WHERE report_id=?')
               ->execute([$status, $replyText, $sess['user_id'], $reportId]);

            // Blockchain log
            logAdminAction($sess['user_id'], 'reply_report', 'report', $reportId,
                "Status: $status | " . substr($replyText, 0, 100));

            ok(['reply_id' => $replyId, 'message' => 'Reply sent successfully']);
            break;

        // ── Update status only (admin) ────────────────────────
        case 'update_status':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('POST required', 405);
            $db   = getDB();
            $sess = getSessionData();
            if (!$sess || $sess['role'] !== 'admin') fail('Admin access required', 403);

            $reportId = (int)($body['report_id'] ?? 0);
            $status   = $body['status'] ?? '';
            if (!$reportId || !in_array($status, ['pending','reviewed','resolved','rejected'])) fail('Invalid parameters');

            $db->prepare('UPDATE fraud_reports SET status=? WHERE report_id=?')->execute([$status, $reportId]);
            logAdminAction($sess['user_id'], 'update_status', 'report', $reportId, "New status: $status");
            ok(['message' => 'Status updated']);
            break;

        // ── Stats (admin) ─────────────────────────────────────
        case 'stats':
            $db   = getDB();
            $sess = getSessionData();
            if (!$sess || $sess['role'] !== 'admin') fail('Admin access required', 403);

            $q = fn($sql) => (int)$db->query($sql)->fetchColumn();
            ok(['stats' => [
                'total_users'         => $q('SELECT COUNT(*) FROM users WHERE role="user"'),
                'total_admins'        => $q('SELECT COUNT(*) FROM users WHERE role="admin"'),
                'total_reports'       => $q('SELECT COUNT(*) FROM fraud_reports'),
                'pending_reports'     => $q('SELECT COUNT(*) FROM fraud_reports WHERE status="pending"'),
                'resolved_reports'    => $q('SELECT COUNT(*) FROM fraud_reports WHERE status="resolved"'),
                'blockchain_entries'  => $q('SELECT COUNT(*) FROM admin_activity_log'),
                'new_users_7d'        => $q('SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'),
                'scam_type_breakdown' => $db->query('SELECT scam_type, COUNT(*) cnt FROM fraud_reports GROUP BY scam_type ORDER BY cnt DESC LIMIT 5')->fetchAll(),
            ]]);
            break;

        // ── All users (admin) ─────────────────────────────────
        case 'users':
            $db   = getDB();
            $sess = getSessionData();
            if (!$sess || $sess['role'] !== 'admin') fail('Admin access required', 403);

            $search = $_GET['search'] ?? '';
            $limit  = min((int)($_GET['limit'] ?? 50), 200);
            $offset = (int)($_GET['offset'] ?? 0);
            $where  = $search ? 'WHERE username LIKE ? OR email LIKE ?' : '';
            $params = $search ? ["%$search%", "%$search%"] : [];

            $stmt = $db->prepare("SELECT user_id, username, email, role, created_at, last_login
                FROM users $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
            $stmt->execute($params);
            $cntStmt = $db->prepare("SELECT COUNT(*) FROM users $where");
            $cntStmt->execute($params);
            ok(['users' => $stmt->fetchAll(), 'total' => (int)$cntStmt->fetchColumn()]);
            break;

        // ── Activity log (admin) ──────────────────────────────
        case 'activity':
            $db   = getDB();
            $sess = getSessionData();
            if (!$sess || $sess['role'] !== 'admin') fail('Admin access required', 403);

            $limit  = min((int)($_GET['limit'] ?? 50), 200);
            $offset = (int)($_GET['offset'] ?? 0);
            $stmt   = $db->prepare("SELECT al.log_id, al.action, al.target_type, al.target_id,
                al.details, al.ip_address, al.block_hash, al.prev_hash, al.block_index, al.created_at,
                u.username AS admin_name
                FROM admin_activity_log al JOIN users u ON al.admin_id = u.user_id
                ORDER BY al.log_id DESC LIMIT $limit OFFSET $offset");
            $stmt->execute();
            $total = (int)$db->query('SELECT COUNT(*) FROM admin_activity_log')->fetchColumn();
            ok(['logs' => $stmt->fetchAll(), 'total' => $total]);
            break;

        // ── Delete user (admin) ───────────────────────────────
        case 'delete_user':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('POST required', 405);
            $db   = getDB();
            $sess = getSessionData();
            if (!$sess || $sess['role'] !== 'admin') fail('Admin access required', 403);

            $userId = (int)($body['user_id'] ?? 0);
            if (!$userId || $userId === (int)$sess['user_id']) fail('Invalid user_id');

            $u = $db->prepare('SELECT username FROM users WHERE user_id=?');
            $u->execute([$userId]);
            $user = $u->fetch();
            if (!$user) fail('User not found', 404);

            $db->prepare('DELETE FROM users WHERE user_id=?')->execute([$userId]);
            logAdminAction($sess['user_id'], 'delete_user', 'user', $userId, "Deleted: {$user['username']}");
            ok(['message' => 'User deleted']);
            break;

        default:
            fail('Unknown action: ' . $action);
    }
} catch (PDOException $e) {
    error_log('reports_api PDO error: ' . $e->getMessage());
    fail('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    error_log('reports_api error: ' . $e->getMessage());
    fail('Server error: ' . $e->getMessage(), 500);
}
