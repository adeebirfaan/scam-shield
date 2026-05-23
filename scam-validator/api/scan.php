<?php
// ============================================
// api/scan.php - POST endpoint
// ============================================

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function json_response(array $payload, int $statusCode = 200): void {
    if (ob_get_length() !== false) {
        ob_clean();
    }

    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

register_shutdown_function(function (): void {
    $error = error_get_last();
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];

    if ($error && in_array($error['type'], $fatalTypes, true)) {
        if (ob_get_length() !== false) {
            ob_clean();
        }

        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => 'Server error: ' . $error['message'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
});

try {
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        json_response(['success' => true], 204);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response([
            'success' => false,
            'error' => 'Method not allowed',
        ], 405);
    }

    require_once __DIR__ . '/../includes/Database.php';
    require_once __DIR__ . '/../includes/PatternScanner.php';
    require_once __DIR__ . '/../includes/AiAnalyzer.php';

    session_start();
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    if (!isset($_SESSION['scan_count'])) {
        $_SESSION['scan_count'] = 0;
        $_SESSION['scan_window_start'] = time();
    }

    if (time() - $_SESSION['scan_window_start'] > 3600) {
        $_SESSION['scan_count'] = 0;
        $_SESSION['scan_window_start'] = time();
    }

    if ($_SESSION['scan_count'] >= 20) {
        json_response([
            'success' => false,
            'error' => 'Too many requests. Please try again in an hour.',
        ], 429);
    }

    $_SESSION['scan_count']++;

    $rawBody = file_get_contents('php://input');
    $body = json_decode($rawBody, true);

    if (!is_array($body)) {
        json_response([
            'success' => false,
            'error' => 'Invalid JSON request body.',
        ], 400);
    }

    $rawInput  = trim($body['input'] ?? '');
    $inputType = trim($body['type'] ?? 'text');

    if (strlen($rawInput) < 5) {
        json_response([
            'success' => false,
            'error' => 'Input too short. Please paste the full message or URL.',
        ], 400);
    }

    if (strlen($rawInput) > 5000) {
        json_response([
            'success' => false,
            'error' => 'Input too long (max 5000 characters).',
        ], 400);
    }

    if (!in_array($inputType, ['text', 'url', 'phone'], true)) {
        $inputType = 'text';
    }

    $scanner    = new PatternScanner();
    $localFlags = $scanner->scan($rawInput, $inputType);
    $localRisk  = PatternScanner::calcLocalRisk($localFlags);
    $language   = PatternScanner::detectLanguage($rawInput);

    $ai       = new AiAnalyzer();
    $aiResult = $ai->analyze($rawInput, $inputType, $localFlags, $language);

    if ($localRisk > ($aiResult['risk_score'] ?? 0)) {
        $aiResult['risk_score'] = (int) round(((int) ($aiResult['risk_score'] ?? 0) + $localRisk) / 2);
    }

    $scanId = 0;
    try {
        $sessionId = session_id();
        Database::query(
            "INSERT INTO scans
                (session_id, input_type, raw_input, verdict, confidence, risk_score,
                 language_detected, flags, ai_summary, ai_full_response, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $sessionId,
                $inputType,
                $rawInput,
                $aiResult['verdict'],
                (int) ($aiResult['confidence'] ?? 50),
                (int) ($aiResult['risk_score'] ?? 50),
                $aiResult['language_detected'] ?? $language,
                json_encode($localFlags, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $aiResult['summary'] ?? '',
                json_encode($aiResult, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $ip,
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 512),
            ]
        );
        $scanId = (int) Database::lastInsertId();

        $verdictKey = 'total_' . strtolower($aiResult['verdict']);
        Database::query(
            "UPDATE stats_cache SET stat_value = stat_value + 1 WHERE stat_key IN ('total_scans', ?)",
            [$verdictKey]
        );
    } catch (Throwable $dbError) {
        error_log('ScamShield DB error: ' . $dbError->getMessage());
    }

    json_response([
        'success' => true,
        'scan_id' => $scanId,
        'result' => $aiResult,
        'local_flags' => $localFlags,
    ]);
} catch (Throwable $e) {
    error_log('ScamShield scan error: ' . $e->getMessage());

    json_response([
        'success' => false,
        'error' => $e->getMessage(),
    ], 500);
}
