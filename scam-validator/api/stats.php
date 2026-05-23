<?php
// ============================================
// api/stats.php
// ============================================

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Database.php';

$rows  = Database::fetchAll("SELECT stat_key, stat_value FROM stats_cache");
$stats = [];
foreach ($rows as $r) {
    $stats[$r['stat_key']] = (int) $r['stat_value'];
}

// Recent scam types breakdown (last 7 days)
$breakdown = Database::fetchAll(
    "SELECT verdict, COUNT(*) as cnt
     FROM scans
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     GROUP BY verdict"
);

echo json_encode([
    'totals'    => $stats,
    'recent_7d' => $breakdown,
]);
