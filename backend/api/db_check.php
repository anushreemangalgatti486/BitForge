<?php
/**
 * Database Check & Setup Verification
 * Visit: http://localhost/cyber%20security/backend/api/db_check.php
 */
header('Content-Type: text/html; charset=utf-8');

$host   = 'localhost';
$dbname = 'staysafe_hub';
$user   = 'root';
$pass   = '';

echo '<style>body{font-family:monospace;background:#0a0e27;color:#fff;padding:2rem}
.ok{color:#00ff88}.err{color:#ff3250}.warn{color:#febc2e}
table{border-collapse:collapse;width:100%;margin:1rem 0}
th,td{border:1px solid rgba(255,255,255,.15);padding:.5rem .75rem;text-align:left}
th{background:rgba(0,212,255,.1);color:#00d4ff}
h2{color:#00d4ff;margin-top:1.5rem}</style>';

echo '<h1>StaySafe Hub — Database Check</h1>';

// 1. Test connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo '<p class="ok">✅ Connected to MySQL — database: <strong>'.$dbname.'</strong></p>';
} catch (PDOException $e) {
    echo '<p class="err">❌ Connection FAILED: '.$e->getMessage().'</p>';
    echo '<p class="warn">Make sure XAMPP MySQL is running and the database exists.</p>';
    echo '<p>Run this in phpMyAdmin: <code>CREATE DATABASE staysafe_hub CHARACTER SET utf8mb4;</code></p>';
    exit;
}

// 2. Check tables
$required = ['users','sessions','fraud_reports','report_replies','admin_activity_log',
             'articles','videos','security_alerts','user_preferences'];

echo '<h2>Tables</h2><table><tr><th>Table</th><th>Status</th><th>Rows</th></tr>';
$missing = [];
foreach ($required as $t) {
    try {
        $cnt = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "<tr><td>$t</td><td class='ok'>✅ exists</td><td>$cnt</td></tr>";
    } catch (Exception $e) {
        echo "<tr><td>$t</td><td class='err'>❌ MISSING</td><td>-</td></tr>";
        $missing[] = $t;
    }
}
echo '</table>';

if ($missing) {
    echo '<p class="err">Missing tables: '.implode(', ', $missing).'</p>';
    echo '<p class="warn">Run <strong>database/setup.sql</strong> in phpMyAdmin to create all tables.</p>';
} else {
    echo '<p class="ok">✅ All required tables exist.</p>';
}

// 3. Check fraud_reports columns
echo '<h2>fraud_reports columns</h2>';
$cols = $pdo->query("SHOW COLUMNS FROM fraud_reports")->fetchAll(PDO::FETCH_ASSOC);
$colNames = array_column($cols, 'Field');
$needed = ['report_id','user_id','name','message_content','scam_type','status','admin_reply','replied_at','created_at'];
echo '<table><tr><th>Column</th><th>Status</th></tr>';
foreach ($needed as $col) {
    $ok = in_array($col, $colNames);
    echo "<tr><td>$col</td><td class='".($ok?'ok':'err')."'>".($ok?'✅ OK':'❌ MISSING')."</td></tr>";
}
echo '</table>';

// 4. Check users
echo '<h2>Users</h2>';
$users = $pdo->query("SELECT user_id, username, email, role, created_at FROM users ORDER BY user_id")->fetchAll(PDO::FETCH_ASSOC);
if ($users) {
    echo '<table><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Created</th></tr>';
    foreach ($users as $u) {
        echo "<tr><td>{$u['user_id']}</td><td>{$u['username']}</td><td>{$u['email']}</td><td>{$u['role']}</td><td>{$u['created_at']}</td></tr>";
    }
    echo '</table>';
} else {
    echo '<p class="warn">No users found. Run setup.sql to add test users.</p>';
}

// 5. Check reports
echo '<h2>Fraud Reports</h2>';
$reports = $pdo->query("SELECT r.report_id, r.scam_type, r.status, r.created_at, u.username 
    FROM fraud_reports r LEFT JOIN users u ON r.user_id=u.user_id ORDER BY r.created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
if ($reports) {
    echo '<table><tr><th>ID</th><th>User</th><th>Scam Type</th><th>Status</th><th>Created</th></tr>';
    foreach ($reports as $r) {
        echo "<tr><td>{$r['report_id']}</td><td>{$r['username']}</td><td>{$r['scam_type']}</td><td>{$r['status']}</td><td>{$r['created_at']}</td></tr>";
    }
    echo '</table>';
} else {
    echo '<p style="color:rgba(255,255,255,.5)">No reports yet.</p>';
}

// 6. Missing columns fix
$missingCols = array_diff($needed, $colNames);
if ($missingCols) {
    echo '<h2 class="warn">Auto-fixing missing columns...</h2>';
    $fixes = [
        'status'      => "ALTER TABLE fraud_reports ADD COLUMN status ENUM('pending','reviewed','resolved','rejected') DEFAULT 'pending'",
        'admin_reply' => "ALTER TABLE fraud_reports ADD COLUMN admin_reply TEXT NULL",
        'replied_at'  => "ALTER TABLE fraud_reports ADD COLUMN replied_at TIMESTAMP NULL",
        'replied_by'  => "ALTER TABLE fraud_reports ADD COLUMN replied_by INT NULL",
    ];
    foreach ($missingCols as $col) {
        if (isset($fixes[$col])) {
            try {
                $pdo->exec($fixes[$col]);
                echo "<p class='ok'>✅ Added column: $col</p>";
            } catch (Exception $e) {
                echo "<p class='err'>❌ Failed to add $col: ".$e->getMessage()."</p>";
            }
        }
    }
}

// 7. Create missing tables
if (in_array('report_replies', $missing)) {
    echo '<h2>Creating report_replies table...</h2>';
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS report_replies (
            reply_id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            admin_id INT NOT NULL,
            reply_text TEXT NOT NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'reviewed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES fraud_reports(report_id) ON DELETE CASCADE,
            FOREIGN KEY (admin_id) REFERENCES users(user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo '<p class="ok">✅ report_replies created</p>';
    } catch (Exception $e) {
        echo '<p class="err">❌ '.$e->getMessage().'</p>';
    }
}

if (in_array('admin_activity_log', $missing)) {
    echo '<h2>Creating admin_activity_log table...</h2>';
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_activity_log (
            log_id INT PRIMARY KEY AUTO_INCREMENT,
            admin_id INT NOT NULL,
            action VARCHAR(100) NOT NULL,
            target_type VARCHAR(50) NOT NULL,
            target_id INT NULL,
            details TEXT NULL,
            ip_address VARCHAR(45) NULL,
            block_index INT NOT NULL DEFAULT 0,
            block_hash VARCHAR(64) NOT NULL,
            prev_hash VARCHAR(64) NOT NULL DEFAULT '0000000000000000000000000000000000000000000000000000000000000000',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_id) REFERENCES users(user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo '<p class="ok">✅ admin_activity_log created</p>';
    } catch (Exception $e) {
        echo '<p class="err">❌ '.$e->getMessage().'</p>';
    }
}

echo '<hr style="border-color:rgba(255,255,255,.1);margin:2rem 0">';
echo '<p class="ok">✅ Database check complete.</p>';
echo '<p><a href="/cyber%20security/frontend/admin.html" style="color:#00d4ff">→ Open Admin Panel</a> &nbsp; 
      <a href="/cyber%20security/frontend/report.html" style="color:#00d4ff">→ Open Report Page</a></p>';
