#!/usr/bin/env php
<?php
// ============================================
// setup.php — CLI installer & health checker
// Usage: php setup.php [--check | --seed | --reset-stats]
// ============================================

define('ROOT', __DIR__);

$args = array_slice($argv, 1);
$mode = $args[0] ?? '--install';

echo "\n";
echo "╔══════════════════════════════════════╗\n";
echo "║       ScamShield MY — Setup CLI      ║\n";
echo "╚══════════════════════════════════════╝\n\n";

// ── Load env from .env file if present ───────────────────────
$envFile = ROOT . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            putenv(trim($k) . '=' . trim($v));
        }
    }
    echo "✅ Loaded .env\n";
} else {
    echo "⚠️  No .env found — using system environment variables\n";
}

// ── Check PHP version & extensions ───────────────────────────
echo "\n📋 Checking requirements…\n";

$checks = [
    'PHP >= 8.1'    => version_compare(PHP_VERSION, '8.1.0', '>='),
    'pdo_mysql'     => extension_loaded('pdo_mysql'),
    'curl or allow_url_fopen' => extension_loaded('curl') || (bool) ini_get('allow_url_fopen'),
    'mbstring'      => extension_loaded('mbstring'),
    'json'          => extension_loaded('json'),
];

$allOk = true;
foreach ($checks as $name => $ok) {
    echo ($ok ? '  ✅' : '  ❌') . " $name\n";
    if (!$ok) $allOk = false;
}

if (!$allOk) {
    echo "\n❌ Some requirements not met. Aborting.\n\n";
    exit(1);
}

// ── Check API key ─────────────────────────────────────────────
$apiKey = getenv('GROQ_API_KEY') ?: '';
if (!$apiKey || str_starts_with($apiKey, 'your-groq-api-key')) {
    echo "  ⚠️  GROQ_API_KEY not set or is placeholder\n";
} else {
    echo "  ✅ GROQ_API_KEY is set (" . substr($apiKey,0,8) . "…)\n";
}

if ($mode === '--check') {
    echo "\n✅ Health check complete.\n\n";
    exit(0);
}

// ── Connect to MySQL ──────────────────────────────────────────
echo "\n🗄  Connecting to MySQL…\n";

$host   = getenv('DB_HOST') ?: 'localhost';
$port   = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'scamshield_my';
$user   = getenv('DB_USER') ?: 'root';
$pass   = getenv('DB_PASS') ?: '';

try {
    // Connect without DB name first to create it if needed
    $pdo = new PDO(
        "mysql:host=$host;port=$port;charset=utf8mb4",
        $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "  ✅ Connected to MySQL at $host:$port\n";
} catch (PDOException $e) {
    echo "  ❌ MySQL connection failed: " . $e->getMessage() . "\n\n";
    exit(1);
}

// ── Run SQL schema ────────────────────────────────────────────
echo "\n📦 Running database schema…\n";

$sql = file_get_contents(ROOT . '/database.sql');
if (!$sql) {
    echo "  ❌ Could not read database.sql\n";
    exit(1);
}

// Split on semicolons (skip empty)
$statements = array_filter(
    array_map('trim', explode(';', $sql)),
    fn($s) => $s !== ''
);

$created = 0;
$errors  = 0;
foreach ($statements as $stmt) {
    try {
        $pdo->exec($stmt);
        $created++;
    } catch (PDOException $e) {
        // Duplicate key on seed INSERTs is OK
        if (str_contains($e->getMessage(), 'Duplicate')) continue;
        echo "  ⚠️  " . $e->getMessage() . "\n";
        $errors++;
    }
}
echo "  ✅ Executed $created statements";
if ($errors) echo ", ⚠️  $errors warnings";
echo "\n";

// ── Reset stats cache ─────────────────────────────────────────
if ($mode === '--reset-stats') {
    $pdo->exec("UPDATE stats_cache SET stat_value = 0");
    echo "\n✅ Stats cache reset.\n\n";
    exit(0);
}

// ── Re-seed patterns only ─────────────────────────────────────
if ($mode === '--seed') {
    echo "\n✅ Seed data applied.\n\n";
    exit(0);
}

// ── Final summary ─────────────────────────────────────────────
echo "\n";
echo "╔══════════════════════════════════════╗\n";
echo "║       Installation Complete! 🎉      ║\n";
echo "╚══════════════════════════════════════╝\n\n";

echo "  🌐 Public App:    http://yourdomain.com/\n";
echo "  🔧 Admin Panel:   http://yourdomain.com/admin/\n";
echo "  📖 API Endpoint:  http://yourdomain.com/api/scan.php\n\n";
echo "  Admin credentials set via ADMIN_USER / ADMIN_PASS env vars.\n";
echo "  The admin panel stays locked until ADMIN_PASS is set.\n\n";

echo "  ⚠️  Remember to:\n";
echo "     1. Set GROQ_API_KEY in your server environment\n";
echo "     2. Set a strong ADMIN_PASS\n";
echo "     3. Ensure HTTPS is configured in production\n";
echo "     4. Set up the stats cron: php " . ROOT . "/cron/update_stats.php\n\n";
