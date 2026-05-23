#!/usr/bin/env php
<?php
// ============================================
// cron/purge_old_scans.php
// PDPA compliance: removes raw scan inputs
// older than 90 days, keeps verdict + stats.
//
// Crontab entry (run daily at 02:00):
// 0 2 * * * php /var/www/scam-validator/cron/purge_old_scans.php >> /var/log/scamshield_cron.log 2>&1
// ============================================

define('ROOT', dirname(__DIR__));
require_once ROOT . '/includes/Database.php';

$retentionDays = (int)(getenv('DATA_RETENTION_DAYS') ?: 90);

echo date('[Y-m-d H:i:s]') . " Starting purge (retention: {$retentionDays} days)…\n";

try {
    // Anonymise raw input older than retention window (keep verdict/stats row)
    $stmt = Database::query(
        "UPDATE scans
         SET raw_input = '[purged]',
             ai_full_response = NULL,
             ip_address = NULL,
             user_agent = NULL
         WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
           AND raw_input != '[purged]'",
        [$retentionDays]
    );

    $rows = $stmt->rowCount();
    echo date('[Y-m-d H:i:s]') . " Anonymised $rows rows older than $retentionDays days.\n";

} catch (Exception $e) {
    echo date('[Y-m-d H:i:s]') . " ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
