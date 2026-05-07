-- ============================================================
-- Admin Panel Migration
-- Adds: report_replies, admin_activity_log, blockchain_ledger
-- ============================================================

-- Report replies (admin replies to user scam reports)
CREATE TABLE IF NOT EXISTS report_replies (
    reply_id      INT PRIMARY KEY AUTO_INCREMENT,
    report_id     INT NOT NULL,
    admin_id      INT NOT NULL,
    reply_text    TEXT NOT NULL,
    status        ENUM('pending','reviewed','resolved','rejected') NOT NULL DEFAULT 'reviewed',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES fraud_reports(report_id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id)  REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_report_id (report_id),
    INDEX idx_admin_id  (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add status column to fraud_reports if not exists
ALTER TABLE fraud_reports
    ADD COLUMN IF NOT EXISTS status ENUM('pending','reviewed','resolved','rejected') NOT NULL DEFAULT 'pending',
    ADD COLUMN IF NOT EXISTS admin_reply TEXT NULL,
    ADD COLUMN IF NOT EXISTS replied_at TIMESTAMP NULL,
    ADD COLUMN IF NOT EXISTS replied_by INT NULL,
    ADD INDEX IF NOT EXISTS idx_status (status);

-- Admin activity log (blockchain-style immutable audit trail)
CREATE TABLE IF NOT EXISTS admin_activity_log (
    log_id        INT PRIMARY KEY AUTO_INCREMENT,
    admin_id      INT NOT NULL,
    action        VARCHAR(100) NOT NULL,
    target_type   VARCHAR(50)  NOT NULL,   -- 'report', 'user', 'alert', 'article'
    target_id     INT          NULL,
    details       TEXT         NULL,
    ip_address    VARCHAR(45)  NULL,
    block_hash    VARCHAR(64)  NOT NULL,   -- SHA-256 of (prev_hash + data)
    prev_hash     VARCHAR(64)  NOT NULL DEFAULT '0000000000000000000000000000000000000000000000000000000000000000',
    block_index   INT          NOT NULL DEFAULT 0,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_admin_id   (admin_id),
    INDEX idx_action     (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blockchain scam registry (already may exist, safe to re-create)
CREATE TABLE IF NOT EXISTS blockchain_scam_registry (
    id                 INT PRIMARY KEY AUTO_INCREMENT,
    message_hash       VARCHAR(64)  NOT NULL UNIQUE,
    risk_score         INT          NOT NULL,
    verification_count INT          NOT NULL DEFAULT 1,
    transaction_hash   VARCHAR(66)  NOT NULL,
    block_hash         VARCHAR(64)  NOT NULL,
    prev_hash          VARCHAR(64)  NOT NULL DEFAULT '0000000000000000000000000000000000000000000000000000000000000000',
    block_index        INT          NOT NULL DEFAULT 0,
    first_seen         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    last_seen          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_message_hash (message_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
