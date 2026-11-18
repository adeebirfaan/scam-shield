<?php
// ============================================
// includes/admin_auth.php — HTTP Basic Auth for the admin pages
// ============================================
// Credentials come from ADMIN_USER and ADMIN_PASS, set in .env or in the
// server environment. There is no built-in default: until ADMIN_PASS is set,
// the admin panel stays locked.

require_once __DIR__ . '/../config/database.php'; // loads .env

$adminUser = (string) (getenv('ADMIN_USER') ?: 'admin');
$adminPass = (string) (getenv('ADMIN_PASS') ?: '');

if ($adminPass === '') {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Admin panel is disabled. Set ADMIN_PASS in .env or the server environment to enable it.';
    exit;
}

$givenUser = (string) ($_SERVER['PHP_AUTH_USER'] ?? '');
$givenPass = (string) ($_SERVER['PHP_AUTH_PW'] ?? '');

if (!hash_equals($adminUser, $givenUser) || !hash_equals($adminPass, $givenPass)) {
    header('WWW-Authenticate: Basic realm="ScamShield Admin"');
    http_response_code(401);
    echo 'Access denied.';
    exit;
}
