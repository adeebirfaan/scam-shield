-- ============================================
-- ScamShield MY - Database Schema
-- MySQL 8.0+
-- ============================================

CREATE DATABASE IF NOT EXISTS scamshield_my
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE scamshield_my;

-- ============================================
-- Scan history table
-- ============================================
CREATE TABLE IF NOT EXISTS scans (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id    VARCHAR(64)  NOT NULL,
  input_type    ENUM('text','url','phone') NOT NULL DEFAULT 'text',
  raw_input     TEXT         NOT NULL,
  verdict       ENUM('SAFE','SUSPICIOUS','SCAM') NOT NULL,
  confidence    TINYINT UNSIGNED NOT NULL COMMENT '0-100',
  risk_score    TINYINT UNSIGNED NOT NULL COMMENT '0-100',
  scam_type     VARCHAR(64)  DEFAULT NULL COMMENT 'e.g. macau_scam, loan_scam',
  language_detected VARCHAR(32) DEFAULT NULL,
  flags         JSON         DEFAULT NULL COMMENT 'Array of triggered red-flag keys',
  ai_summary    TEXT         DEFAULT NULL,
  ai_full_response MEDIUMTEXT DEFAULT NULL,
  ip_address    VARCHAR(45)  DEFAULT NULL,
  user_agent    TEXT         DEFAULT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_session  (session_id),
  INDEX idx_verdict  (verdict),
  INDEX idx_created  (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Known scam patterns (seed data)
-- ============================================
CREATE TABLE IF NOT EXISTS scam_patterns (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pattern     VARCHAR(512) NOT NULL,
  pattern_type ENUM('keyword','regex','domain','phone_prefix') NOT NULL,
  category    VARCHAR(64)  NOT NULL COMMENT 'e.g. macau_scam, loan_scam, parcel_scam',
  language    ENUM('bm','en','manglish','mixed') DEFAULT 'mixed',
  severity    ENUM('low','medium','high','critical') DEFAULT 'medium',
  description TEXT,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Feedback / reports from users
-- ============================================
CREATE TABLE IF NOT EXISTS feedback (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scan_id     BIGINT UNSIGNED NOT NULL,
  feedback_type ENUM('correct','wrong_verdict','missed_scam') NOT NULL,
  notes       TEXT,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (scan_id) REFERENCES scans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Community votes on scams (for history feature)
-- ============================================
CREATE TABLE IF NOT EXISTS community_votes (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scan_id     BIGINT UNSIGNED NOT NULL,
  session_id  VARCHAR(64)  NOT NULL,
  vote_type   ENUM('scam','suspicious','safe') NOT NULL,
  ip_address  VARCHAR(45)  DEFAULT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (scan_id) REFERENCES scans(id) ON DELETE CASCADE,
  UNIQUE KEY unique_vote (scan_id, session_id),
  INDEX idx_scan_id (scan_id),
  INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Stats cache (updated by cron or trigger)
-- ============================================
CREATE TABLE IF NOT EXISTS stats_cache (
  stat_key    VARCHAR(64) PRIMARY KEY,
  stat_value  BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO stats_cache (stat_key, stat_value) VALUES
  ('total_scans', 0),
  ('total_scams', 0),
  ('total_safe', 0),
  ('total_suspicious', 0)
ON DUPLICATE KEY UPDATE stat_key = stat_key;

-- ============================================
-- Seed: Malaysian scam keywords & patterns
-- ============================================
INSERT INTO scam_patterns (pattern, pattern_type, category, language, severity, description) VALUES
-- Macau/Phone scams (BM)
('anda telah menang', 'keyword', 'prize_scam', 'bm', 'high', 'You have won - prize scam opener'),
('tahniah anda dipilih', 'keyword', 'prize_scam', 'bm', 'high', 'Congratulations you are selected'),
('hadiah percuma', 'keyword', 'prize_scam', 'bm', 'medium', 'Free gift/prize'),
('tekan 1 untuk', 'keyword', 'macau_scam', 'bm', 'high', 'Press 1 to - IVR scam'),
('akaun anda telah dibekukan', 'keyword', 'banking_scam', 'bm', 'critical', 'Account frozen threat'),
('akaun anda akan ditamatkan', 'keyword', 'banking_scam', 'bm', 'critical', 'Account termination threat'),
('pengesahan segera diperlukan', 'keyword', 'banking_scam', 'bm', 'high', 'Urgent verification needed'),
('polis akan tangkap', 'keyword', 'macau_scam', 'bm', 'critical', 'Police will arrest threat'),
('kes jenayah', 'keyword', 'macau_scam', 'bm', 'critical', 'Criminal case threat'),
('bayar denda sekarang', 'keyword', 'macau_scam', 'bm', 'critical', 'Pay fine now'),

-- Loan scams (BM/Manglish)
('pinjaman peribadi tanpa cagaran', 'keyword', 'loan_scam', 'bm', 'high', 'Personal loan no collateral'),
('lulus dalam 5 minit', 'keyword', 'loan_scam', 'bm', 'high', 'Approved in 5 minutes'),
('tiada semakan kredit', 'keyword', 'loan_scam', 'bm', 'high', 'No credit check'),
('loan cepat lulus', 'keyword', 'loan_scam', 'manglish', 'high', 'Fast loan approval - Manglish'),
('duit masuk dalam masa', 'keyword', 'loan_scam', 'manglish', 'high', 'Money in within time'),
('no blacklist boleh apply', 'keyword', 'loan_scam', 'manglish', 'high', 'Blacklisted can apply'),

-- Parcel/Pos scams
('bungkusan anda ditahan', 'keyword', 'parcel_scam', 'bm', 'critical', 'Your parcel is held'),
('cukai kastam tertunggak', 'keyword', 'parcel_scam', 'bm', 'high', 'Overdue customs tax'),
('klik untuk lepaskan bungkusan', 'keyword', 'parcel_scam', 'bm', 'critical', 'Click to release parcel'),
('pos malaysia notis', 'keyword', 'parcel_scam', 'mixed', 'high', 'Fake Pos Malaysia notice'),

-- Banking / OTP scams
('jangan kongsi otp', 'keyword', 'banking_scam', 'mixed', 'low', 'Ironically warns about OTP but asks for it'),
('masukkan otp anda', 'keyword', 'banking_scam', 'mixed', 'critical', 'Enter your OTP'),
('kemaskini maklumat bank', 'keyword', 'banking_scam', 'bm', 'critical', 'Update bank info'),
('verify akaun maybank', 'keyword', 'banking_scam', 'manglish', 'critical', 'Verify Maybank account'),
('verify akaun cimb', 'keyword', 'banking_scam', 'manglish', 'critical', 'Verify CIMB account'),
('verify akaun rhb', 'keyword', 'banking_scam', 'manglish', 'critical', 'Verify RHB account'),

-- Manglish scam phrases
('kau menang rm', 'keyword', 'prize_scam', 'manglish', 'high', 'You won RM amount'),
('whatsapp je terus', 'keyword', 'general_scam', 'manglish', 'medium', 'Just WhatsApp directly'),
('jgn bagitau sesiapa', 'keyword', 'general_scam', 'manglish', 'high', 'Don''t tell anyone'),
('ini rahsia', 'keyword', 'general_scam', 'mixed', 'medium', 'This is a secret'),
('tawaran terhad', 'keyword', 'prize_scam', 'bm', 'medium', 'Limited offer'),
('click link ni', 'keyword', 'phishing', 'manglish', 'high', 'Click this link - Manglish'),
('download apps ni', 'keyword', 'malware', 'manglish', 'critical', 'Download this app'),

-- Suspicious domains (regex patterns)
('^https?://((?!maybank2u\\.com\\.my|cimbclicks\\.com\\.my|rhbgroup\\.com\\.my|ocbc\\.com\\.my|hlonline\\.com\\.my|pbebank\\.com|bankrakyat\\.com\\.my).)*\\.(xyz|top|cc|tk|ml|ga|cf|gq|click|link|online)/', 'regex', 'phishing', 'mixed', 'critical', 'Suspicious TLD domain'),
('bit\\.ly|tinyurl\\.com|rb\\.gy|t\\.co|gg\\.gg', 'regex', 'phishing', 'mixed', 'high', 'URL shortener in financial context'),

-- Phone prefixes
('0011', 'phone_prefix', 'macau_scam', 'mixed', 'high', 'International prefix used in Macau scams'),
('+600', 'phone_prefix', 'macau_scam', 'mixed', 'high', 'Spoofed MY number');
