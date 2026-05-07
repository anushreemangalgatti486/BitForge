-- Add blockchain verification fields to scam_detections table
-- Migration: Add blockchain verification support

-- Add blockchain fields to scam_detections table
ALTER TABLE scam_detections 
ADD COLUMN IF NOT EXISTS blockchain_verified TINYINT(1) DEFAULT 0 COMMENT 'Whether scam is verified on blockchain',
ADD COLUMN IF NOT EXISTS verification_count INT DEFAULT 0 COMMENT 'Number of times verified on blockchain',
ADD COLUMN IF NOT EXISTS blockchain_tx_hash VARCHAR(66) DEFAULT NULL COMMENT 'Blockchain transaction hash';

-- Add indexes for better query performance
CREATE INDEX IF NOT EXISTS idx_blockchain_verified ON scam_detections(blockchain_verified);
CREATE INDEX IF NOT EXISTS idx_verification_count ON scam_detections(verification_count);

-- Create blockchain scam registry table (if not exists via BlockchainVerifier)
CREATE TABLE IF NOT EXISTS blockchain_scam_registry (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_hash VARCHAR(64) UNIQUE NOT NULL,
    risk_score INT NOT NULL,
    verification_count INT DEFAULT 1,
    transaction_hash VARCHAR(66) NOT NULL,
    first_detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_verified_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_message_hash (message_hash),
    INDEX idx_verification_count (verification_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Blockchain registry of verified scams';
