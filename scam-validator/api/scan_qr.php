<?php
// ============================================
// api/scan_qr.php - POST multipart endpoint
// Accepts an uploaded QR image, decodes it, then runs the
// decoded payload through the same pipeline as /api/scan.php
// (PatternScanner + AiAnalyzer + DB persistence), plus
// QR-specific red-flag heuristics.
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
        json_response(['success' => false, 'error' => 'Method not allowed'], 405);
    }

    require_once __DIR__ . '/../includes/Database.php';
    require_once __DIR__ . '/../includes/PatternScanner.php';
    require_once __DIR__ . '/../includes/AiAnalyzer.php';
    require_once __DIR__ . '/../includes/QrDecoder.php';

    session_start();
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    // ── Rate limit (shared with /api/scan.php) ────────────────────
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

    // ── Validate upload ───────────────────────────────────────────
    if (!isset($_FILES['qr_image']) || !is_array($_FILES['qr_image'])) {
        json_response(['success' => false, 'error' => 'No image uploaded. Use field name "qr_image".'], 400);
    }

    $file = $_FILES['qr_image'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'Image exceeds server upload_max_filesize.',
            UPLOAD_ERR_FORM_SIZE  => 'Image too large.',
            UPLOAD_ERR_PARTIAL    => 'Upload was interrupted.',
            UPLOAD_ERR_NO_FILE    => 'No image was received.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server has no temp directory configured.',
            UPLOAD_ERR_CANT_WRITE => 'Server could not save the upload.',
        ];
        $msg = $uploadErrors[$file['error']] ?? ('Upload failed (code ' . $file['error'] . ').');
        json_response(['success' => false, 'error' => $msg], 400);
    }

    // Cap at 5 MB
    if ($file['size'] > 5 * 1024 * 1024) {
        json_response(['success' => false, 'error' => 'Image too large (max 5 MB).'], 400);
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        json_response(['success' => false, 'error' => 'Invalid upload.'], 400);
    }

    // ── Decode QR ─────────────────────────────────────────────────
    // Prefer a payload decoded in the browser via the native BarcodeDetector API.
    // This avoids failures on local/shared hosting where zbarimg or Composer vendor
    // libraries are not installed. If the browser did not provide a decoded payload,
    // fall back to the server-side decoder.
    $clientDecodedPayload = trim((string)($_POST['decoded_payload'] ?? ''));
    if ($clientDecodedPayload !== '') {
        $decoded = [
            'ok' => true,
            'payload' => $clientDecodedPayload,
            'method' => 'browser-barcode-detector',
        ];
    } else {
        $decoded = QrDecoder::decode($file['tmp_name']);
    }

    if (!$decoded['ok']) {
        json_response([
            'success' => false,
            'error' => $decoded['error'] ?? 'Could not decode QR code.',
        ], 422);
    }

    // Count this against the rate limit only after a successful decode
    $_SESSION['scan_count']++;

    $payload = trim((string)$decoded['payload']);
    if ($payload === '') {
        json_response(['success' => false, 'error' => 'QR code decoded to an empty value.'], 422);
    }

    // Cap payload length (QRs can theoretically encode a lot)
    if (strlen($payload) > 5000) {
        $payload = substr($payload, 0, 5000);
    }

    // ── Run through normal pipeline ───────────────────────────────
    // We treat the QR payload as 'url' if it looks like one, else 'text'.
    $inferredType = preg_match('~^https?://~i', $payload) ? 'url' : 'text';

    $scanner    = new PatternScanner();
    $localFlags = $scanner->scan($payload, $inferredType);

    // Add QR-specific heuristic flags on top
    $qrFlags = QrDecoder::qrSpecificFlags($payload);
    foreach ($qrFlags as $qf) {
        $localFlags[] = [
            'category'    => $qf['category'],
            'description' => $qf['flag'],
            'severity'    => $qf['severity'],
            'language'    => 'mixed',
            'pattern'     => '(qr-heuristic)',
        ];
    }

    $localRisk = PatternScanner::calcLocalRisk($localFlags);
    $language  = PatternScanner::detectLanguage($payload);

    // ── Short-circuit: if QR clearly bad, save Groq tokens ────────
    $criticalCount = 0;
    foreach ($localFlags as $f) {
        if (($f['severity'] ?? '') === 'critical') {
            $criticalCount++;
        }
    }

    $aiResult = null;
    $aiSkipped = false;

    if ($criticalCount >= 2 || $localRisk >= 80) {
        // Strong local evidence — return SCAM verdict without calling AI
        $aiSkipped = true;
        $topFlag = $localFlags[0]['description'] ?? 'Multiple critical QR red flags detected.';
        $aiResult = [
            'verdict'            => 'SCAM',
            'confidence'         => min(98, 70 + ($criticalCount * 10)),
            'risk_score'         => $localRisk,
            'scam_type'          => 'qr_phishing',
            'language_detected'  => $language,
            'summary'            => 'This QR code shows multiple critical red flags consistent with known Malaysian QR phishing scams. ' . $topFlag,
            'summary_bm'         => 'Kod QR ini menunjukkan beberapa tanda amaran kritikal yang sepadan dengan penipuan QR Malaysia yang diketahui. Jangan imbas atau bayar.',
            'red_flags'          => array_map(fn($f) => [
                'flag'     => $f['description'] ?? '',
                'severity' => $f['severity'] ?? 'medium',
            ], array_slice($localFlags, 0, 6)),
            'safe_indicators'    => [],
            'recommended_action' => 'Do NOT scan or pay. Delete the QR image. If it was sent by someone you know, their account may be compromised — call them directly to verify.',
        ];
    } else {
        // Ambiguous — send to Groq for deep analysis
        try {
            $ai = new AiAnalyzer();
            $aiResult = $ai->analyze($payload, $inferredType, $localFlags, $language);
        } catch (Throwable $aiErr) {
            // AI failed — fall back to local-only verdict
            error_log('ScamShield AI error on QR: ' . $aiErr->getMessage());
            $verdict = $localRisk >= 50 ? 'SUSPICIOUS' : ($localRisk > 0 ? 'SUSPICIOUS' : 'SAFE');
            $aiResult = [
                'verdict'            => $verdict,
                'confidence'         => 50,
                'risk_score'         => $localRisk,
                'scam_type'          => $localRisk > 0 ? 'qr_phishing' : null,
                'language_detected'  => $language,
                'summary'            => 'AI analysis unavailable. Verdict based on local pattern scan only.',
                'summary_bm'         => 'Analisis AI tidak tersedia. Keputusan berdasarkan imbasan corak tempatan sahaja.',
                'red_flags'          => array_map(fn($f) => [
                    'flag'     => $f['description'] ?? '',
                    'severity' => $f['severity'] ?? 'medium',
                ], $localFlags),
                'safe_indicators'    => [],
                'recommended_action' => 'AI is temporarily unavailable. Treat with caution if any red flags are listed.',
            ];
        }

        // Blend in local risk if it's higher than AI's
        if ($localRisk > ($aiResult['risk_score'] ?? 0)) {
            $aiResult['risk_score'] = (int) round(((int) ($aiResult['risk_score'] ?? 0) + $localRisk) / 2);
        }
    }

    // ── Persist ───────────────────────────────────────────────────
    $scanId = 0;
    try {
        $sessionId = session_id();
        Database::query(
            "INSERT INTO scans
                (session_id, input_type, raw_input, verdict, confidence, risk_score,
                 language_detected, flags, ai_summary, ai_full_response, ip_address, user_agent)
             VALUES (?, 'qr', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $sessionId,
                $payload,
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
        error_log('ScamShield QR DB error: ' . $dbError->getMessage());
    }

    json_response([
        'success'        => true,
        'scan_id'        => $scanId,
        'decoded'        => $payload,
        'decode_method'  => $decoded['method'] ?? 'unknown',
        'result'         => $aiResult,
        'local_flags'    => $localFlags,
        'ai_skipped'     => $aiSkipped,
    ]);

} catch (Throwable $e) {
    error_log('ScamShield QR scan error: ' . $e->getMessage());
    json_response([
        'success' => false,
        'error' => $e->getMessage(),
    ], 500);
}
