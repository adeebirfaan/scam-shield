<?php
// ============================================
// api/feedback.php
// ============================================

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../includes/Database.php';

$body = json_decode(file_get_contents('php://input'), true);

$scanId       = (int) ($body['scan_id']  ?? 0);
$feedbackType = $body['feedback_type'] ?? '';
$notes        = trim($body['notes'] ?? '');

$allowed = ['correct', 'wrong_verdict', 'missed_scam'];
if ($scanId <= 0 || !in_array($feedbackType, $allowed)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid feedback data']);
    exit;
}

// Verify scan exists
$scan = Database::fetchOne("SELECT id FROM scans WHERE id = ?", [$scanId]);
if (!$scan) {
    http_response_code(404);
    echo json_encode(['error' => 'Scan not found']);
    exit;
}

Database::query(
    "INSERT INTO feedback (scan_id, feedback_type, notes) VALUES (?, ?, ?)",
    [$scanId, $feedbackType, $notes]
);

echo json_encode(['success' => true]);
