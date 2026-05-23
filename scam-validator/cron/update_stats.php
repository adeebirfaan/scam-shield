#!/usr/bin/env php
<?php
// ============================================
// cron/update_stats.php
// Recalculates stats_cache from live scan data
// Recommended: run every 5 minutes
//
// Crontab entry:
// */5 * * * * php /var/www/scam-validator/cron/update_stats.php >> /var/log/scamshield_cron.log 2>&1
// ============================================

define('ROOT', dirname(__DIR__));
require_once ROOT . '/includes/Database.php';

$start = microtime(true);
echo date('[Y-m-d H:i:s]') . " Running stats update…\n";

try {
    // Recount everything from scratch
    $totals = Database::fetchAll(
        "SELECT verdict, COUNT(*) AS cnt FROM scans GROUP BY verdict"
    );

    $map = ['SCAM' => 0, 'SUSPICIOUS' => 0, 'SAFE' => 0];
    $total = 0;
    foreach ($totals as $row) {
        $map[$row['verdict']] = (int) $row['cnt'];
        $total += (int) $row['cnt'];
    }

    Database::query(
        "INSERT INTO stats_cache (stat_key, stat_value) VALUES
            ('total_scans',      ?),
            ('total_scam',       ?),
            ('total_suspicious', ?),
            ('total_safe',       ?)
         ON DUPLICATE KEY UPDATE stat_value = VALUES(stat_value)",
        [$total, $map['SCAM'], $map['SUSPICIOUS'], $map['SAFE']]
    );

    $elapsed = round((microtime(true) - $start) * 1000);
    echo date('[Y-m-d H:i:s]') . " Done. total=$total scam={$map['SCAM']} "
       . "suspicious={$map['SUSPICIOUS']} safe={$map['SAFE']} ({$elapsed}ms)\n";

} catch (Exception $e) {
    echo date('[Y-m-d H:i:s]') . " ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
