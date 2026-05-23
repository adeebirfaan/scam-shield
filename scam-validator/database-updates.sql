-- ============================================
-- ScamShield MY - Database Schema Updates
-- Add new columns and tables for community voting feature
-- ============================================

USE scamshield_my;

-- Add scam_type column to scans table (if it doesn't exist)
ALTER TABLE scans ADD COLUMN IF NOT EXISTS scam_type VARCHAR(64) DEFAULT NULL COMMENT 'e.g. macau_scam, loan_scam';

-- Create community_votes table (if it doesn't exist)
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
