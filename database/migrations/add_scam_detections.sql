-- Migration: Add scam_detections table
-- Purpose: Store all scam detection analyses for history and analytics
-- Created: 2024

-- Create scam_detections table
CREATE TABLE IF NOT EXISTS scam_detections (
    detection_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    message_hash VARCHAR(64) NOT NULL,
    message_preview VARCHAR(200),
    risk_score INT NOT NULL,
    confidence_score INT NOT NULL,
    status VARCHAR(20) NOT NULL,
    severity VARCHAR(20) NOT NULL,
    threat_categories JSON,
    detected_patterns JSON,
    analysis_time_ms INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_risk_score (risk_score),
    INDEX idx_created_at (created_at),
    INDEX idx_message_hash (message_hash),
    INDEX idx_severity (severity),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create index for trending analysis
CREATE INDEX idx_threat_categories ON scam_detections((CAST(threat_categories AS CHAR(255) ARRAY)));

-- Add comment to table
ALTER TABLE scam_detections COMMENT = 'Stores all scam detection analyses for history tracking and trend analysis';
