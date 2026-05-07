-- StaySafe Hub Platform - Complete Database Setup
-- This script creates tables and adds initial test data

-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS staysafe_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE staysafe_hub;

-- Drop tables if they exist (for clean installation)
DROP TABLE IF EXISTS user_preferences;
DROP TABLE IF EXISTS security_alerts;
DROP TABLE IF EXISTS videos;
DROP TABLE IF EXISTS articles;
DROP TABLE IF EXISTS admin_activity_log;
DROP TABLE IF EXISTS report_replies;
DROP TABLE IF EXISTS fraud_reports;
DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS users;

-- Users table
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions table
CREATE TABLE sessions (
    session_id VARCHAR(64) PRIMARY KEY,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fraud reports table
CREATE TABLE fraud_reports (
    report_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(100) NULL,
    message_content TEXT NOT NULL,
    scam_type VARCHAR(50) NOT NULL,
    screenshot_path VARCHAR(255) NULL,
    status ENUM('pending', 'reviewed', 'resolved', 'rejected') DEFAULT 'pending',
    admin_reply TEXT NULL,
    replied_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_scam_type (scam_type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Report replies table
CREATE TABLE report_replies (
    reply_id INT PRIMARY KEY AUTO_INCREMENT,
    report_id INT NOT NULL,
    admin_id INT NOT NULL,
    reply_text TEXT NOT NULL,
    status VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES fraud_reports(report_id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin activity log (blockchain-simulated)
CREATE TABLE admin_activity_log (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50) NOT NULL,
    target_id INT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    block_index INT NOT NULL,
    block_hash VARCHAR(64) NOT NULL,
    prev_hash VARCHAR(64) NOT NULL,
    risk_score INT DEFAULT 0,
    verification_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    first_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Articles table
CREATE TABLE articles (
    article_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(50) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Videos table
CREATE TABLE videos (
    video_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    url VARCHAR(500) NOT NULL,
    category VARCHAR(50) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Security alerts table
CREATE TABLE security_alerts (
    alert_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    threat_type VARCHAR(50) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id),
    INDEX idx_threat_type (threat_type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User preferences table
CREATE TABLE user_preferences (
    preference_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    language VARCHAR(10) DEFAULT 'en',
    notification_enabled BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT TEST DATA
-- ============================================

-- Test users (password for all: Test@123)
-- Password hash for "Test@123" using bcrypt
INSERT INTO users (username, email, password_hash, role, created_at) VALUES
('admin', 'admin@staysafe.com', '$2y$10$6Q3t5c7L8iRlyGsG.1NlD.CQsOWPQsr5wb8OldSdSNZ8QSFacr7JW', 'admin', NOW()),
('testuser', 'user@staysafe.com', '$2y$10$6Q3t5c7L8iRlyGsG.1NlD.CQsOWPQsr5wb8OldSdSNZ8QSFacr7JW', 'user', NOW()),
('john_doe', 'john@example.com', '$2y$10$6Q3t5c7L8iRlyGsG.1NlD.CQsOWPQsr5wb8OldSdSNZ8QSFacr7JW', 'user', NOW());

-- User preferences
INSERT INTO user_preferences (user_id, language, notification_enabled) VALUES
(1, 'en', TRUE),
(2, 'en', TRUE),
(3, 'hi', TRUE);

-- Sample articles
INSERT INTO articles (title, content, category, created_by, created_at) VALUES
('Understanding Phishing Attacks', 
'Phishing is a cybercrime where attackers impersonate legitimate organizations to steal sensitive information. Learn how to identify suspicious emails, fake websites, and protect yourself from these attacks. Always verify sender addresses, check for spelling errors, and never click suspicious links.',
'phishing', 1, NOW()),

('OTP Scam Prevention', 
'One-Time Password (OTP) scams trick victims into sharing verification codes. Remember: legitimate companies will NEVER ask for your OTP. Banks, payment apps, and government agencies will never call asking for OTPs. If someone asks for your OTP, it is a scam.',
'otp', 1, NOW()),

('Fake Job Scam Warning', 
'Fake job scams promise high-paying work-from-home opportunities but are designed to steal money or personal information. Red flags include: upfront payment requests, vague job descriptions, too-good-to-be-true salaries, and unprofessional communication. Always research companies before applying.',
'job', 1, NOW()),

('WhatsApp Scam Tactics', 
'Scammers use WhatsApp to impersonate friends, family, or officials. Common tactics include: fake prize notifications, investment schemes, and emergency money requests. Always verify the identity of unknown contacts and never send money to strangers.',
'whatsapp', 1, NOW());

-- Sample videos
INSERT INTO videos (title, url, category, created_by, created_at) VALUES
('How to Spot Phishing Emails', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'phishing', 1, NOW()),
('OTP Scam Real Examples', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'otp', 1, NOW()),
('Fake Job Scam Stories', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'job', 1, NOW()),
('WhatsApp Scam Prevention', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'whatsapp', 1, NOW());

-- Sample security alerts
INSERT INTO security_alerts (title, message, threat_type, created_by, created_at) VALUES
('New WhatsApp Scam Alert', 
'Scammers are impersonating government officials on WhatsApp, claiming you have unpaid taxes. Do not respond or send money. Government agencies do not contact citizens via WhatsApp for tax collection.',
'whatsapp', 1, NOW()),

('Fake Job Posting Warning', 
'Multiple fake job postings have been reported on social media promising work-from-home opportunities with unrealistic salaries. These scams require upfront payment for training materials. Always verify company legitimacy before applying.',
'job', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),

('Phishing Email Campaign', 
'A new phishing campaign is targeting bank customers with fake security alerts. The emails contain links to fake banking websites designed to steal login credentials. Always access your bank through official apps or by typing the URL directly.',
'phishing', 1, DATE_SUB(NOW(), INTERVAL 2 DAY));

-- Sample fraud reports
INSERT INTO fraud_reports (user_id, name, message_content, scam_type, screenshot_path, created_at) VALUES
(2, 'John Doe', 
'Received a message claiming I won a lottery I never entered. They asked for my bank details to transfer the prize money. The message had many spelling errors and used urgent language.',
'lottery', NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),

(3, NULL, 
'Got a call from someone claiming to be from my bank. They said my account was compromised and asked for my OTP to secure it. I almost gave it but remembered the warnings.',
'otp', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),

(2, 'Jane Smith', 
'Saw a job posting on Facebook offering $5000/month for simple data entry work from home. They asked for $200 upfront for training materials. Seems too good to be true.',
'job', NULL, NOW());

-- Success message
SELECT 'Database setup completed successfully!' AS Status;
SELECT COUNT(*) AS 'Total Users' FROM users;
SELECT COUNT(*) AS 'Total Articles' FROM articles;
SELECT COUNT(*) AS 'Total Videos' FROM videos;
SELECT COUNT(*) AS 'Total Alerts' FROM security_alerts;
SELECT COUNT(*) AS 'Total Reports' FROM fraud_reports;

-- Mobile Alerts Table
CREATE TABLE IF NOT EXISTS mobile_alerts (
    alert_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    phone_number VARCHAR(20) NULL,
    message_content TEXT NOT NULL,
    scam_type VARCHAR(50) NOT NULL,
    risk_level ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL,
    extracted_urls TEXT NULL,
    status ENUM('active', 'reviewed', 'blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_risk (risk_level),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mobile_alerts (phone_number, message_content, scam_type, risk_level, extracted_urls) VALUES 
('+1987654321', 'Your bank account is blocked. Please verify your KYC immediately at http://secure-bank-update.com/kyc', 'Phishing', 'Critical', 'http://secure-bank-update.com/kyc'),
('+1122334455', 'Congratulations! You won ,000 lottery. Click now to claim: http://free-money-prize.net', 'Lottery Scam', 'High', 'http://free-money-prize.net');


-- SMS Alerts (Android Integration)
CREATE TABLE IF NOT EXISTS sms_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message TEXT,
    risk INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
