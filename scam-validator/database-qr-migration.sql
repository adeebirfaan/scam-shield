-- ============================================
-- ScamShield MY — QR Scanner Migration
-- Adds 'qr' as a valid input_type
-- ============================================

USE scamshield_my;

ALTER TABLE scans
  MODIFY COLUMN input_type ENUM('text','url','phone','qr') NOT NULL DEFAULT 'text';

-- Seed a few QR-scam-specific patterns
INSERT INTO scam_patterns (pattern, pattern_type, category, language, severity, description, is_active) VALUES
  ('duitnow-verify',         'keyword', 'qr_phishing',   'mixed', 'critical', 'Fake DuitNow verify domain — real DuitNow never sends QR via SMS',   1),
  ('duitnow-refund',         'keyword', 'qr_phishing',   'mixed', 'critical', 'Fake DuitNow refund phishing — does not exist as a flow',           1),
  ('duitnowqr',              'keyword', 'qr_phishing',   'mixed', 'high',     'Suspicious DuitNow-themed domain', 1),
  ('tng-reload',             'keyword', 'qr_phishing',   'mixed', 'high',     'Fake Touch n Go reload QR landing page', 1),
  ('tngo-refund',            'keyword', 'qr_phishing',   'mixed', 'high',     'Fake Touch n Go refund — typical QR scam', 1),
  ('boost-claim',            'keyword', 'qr_phishing',   'mixed', 'high',     'Fake Boost e-wallet claim QR', 1),
  ('grabpay-verify',         'keyword', 'qr_phishing',   'mixed', 'high',     'Fake GrabPay verify QR landing', 1),
  ('shopeepay-claim',        'keyword', 'qr_phishing',   'mixed', 'high',     'Fake ShopeePay reward claim',  1),
  ('^https?://\\d+\\.\\d+\\.\\d+\\.\\d+', 'regex', 'qr_phishing', 'mixed', 'critical', 'QR points to raw IP address — never legitimate for payments', 1),
  ('^http://',               'regex',   'qr_phishing',   'mixed', 'high',     'QR uses unencrypted HTTP — payment/login QRs must use HTTPS', 1),
  ('\\.(xyz|top|tk|click|gq|cf|ml|loan|work|country|review)(/|$)', 'regex', 'qr_phishing', 'mixed', 'high', 'Suspicious TLD often used in scam QRs', 1),
  ('bit\\.ly|tinyurl|cutt\\.ly|short\\.io|rebrand\\.ly|t\\.co/|goo\\.gl', 'regex', 'qr_phishing', 'mixed', 'medium', 'URL shortener hides true QR destination', 1)
ON DUPLICATE KEY UPDATE description = VALUES(description);
