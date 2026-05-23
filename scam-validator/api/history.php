<?php
// ============================================
// api/history.php - Community scam history & voting
// ============================================

session_start();

require '../config/database.php';
require '../includes/Database.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

// Session for tracking user votes
if (empty($_SESSION['session_id'])) {
    $_SESSION['session_id'] = bin2hex(random_bytes(32));
}
$sessionId = $_SESSION['session_id'];

try {
    $pdo = Database::getInstance();

    // Determine request method
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'OPTIONS') {
        http_response_code(200);
        exit;
    }

    // GET /api/history.php - Fetch community history with vote counts
    if ($method === 'GET') {
        $limit = isset($_GET['limit']) ? max(1, min(50, (int)$_GET['limit'])) : 20;
        $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
        $verdict_filter = isset($_GET['verdict']) ? strtoupper($_GET['verdict']) : '';

        $query = '
            SELECT
                s.id,
                s.raw_input,
                s.input_type,
                s.verdict,
                s.confidence,
                s.risk_score,
                s.scam_type,
                s.ai_summary AS summary,
                s.created_at,
                COUNT(CASE WHEN cv.vote_type = "scam" THEN 1 END) as votes_scam,
                COUNT(CASE WHEN cv.vote_type = "suspicious" THEN 1 END) as votes_suspicious,
                COUNT(CASE WHEN cv.vote_type = "safe" THEN 1 END) as votes_safe,
                (SELECT vote_type FROM community_votes WHERE scan_id = s.id AND session_id = ? LIMIT 1) as user_vote
            FROM scans s
            LEFT JOIN community_votes cv ON s.id = cv.scan_id
            WHERE 1=1
        ';
        $params = [$sessionId];

        if (!empty($verdict_filter) && in_array($verdict_filter, ['SCAM', 'SUSPICIOUS', 'SAFE'])) {
            $query .= ' AND s.verdict = ?';
            $params[] = $verdict_filter;
        }

        $query .= '
            GROUP BY s.id
            ORDER BY s.created_at DESC
            LIMIT ? OFFSET ?
        ';
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $scans = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format response
        $items = array_map(function($scan) {
            return [
                'id' => (int)$scan['id'],
                'input' => substr($scan['raw_input'], 0, 100),
                'input_full' => $scan['raw_input'],
                'type' => $scan['input_type'],
                'verdict' => $scan['verdict'],
                'confidence' => (int)$scan['confidence'],
                'risk_score' => (int)$scan['risk_score'],
                'scam_type' => $scan['scam_type'],
                'summary' => $scan['summary'],
                'created_at' => $scan['created_at'],
                'votes' => [
                    'scam' => (int)($scan['votes_scam'] ?? 0),
                    'suspicious' => (int)($scan['votes_suspicious'] ?? 0),
                    'safe' => (int)($scan['votes_safe'] ?? 0),
                ],
                'user_vote' => $scan['user_vote'],
            ];
        }, $scans);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => $items,
            'count' => count($items),
            'limit' => $limit,
            'offset' => $offset,
        ]);
        exit;
    }

    // POST /api/history.php - Submit a vote
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input['scan_id']) || empty($input['vote_type'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Missing scan_id or vote_type']);
            exit;
        }

        $scanId = (int)$input['scan_id'];
        $voteType = strtolower($input['vote_type']);

        if (!in_array($voteType, ['scam', 'suspicious', 'safe'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid vote_type']);
            exit;
        }

        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        // Insert or update vote
        $stmt = $pdo->prepare('
            INSERT INTO community_votes (scan_id, session_id, vote_type, ip_address)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE vote_type = VALUES(vote_type)
        ');

        $stmt->execute([
            $scanId,
            $sessionId,
            $voteType,
            $clientIp,
        ]);

        // Get updated vote counts
        $stmt = $pdo->prepare('
            SELECT
                COUNT(CASE WHEN vote_type = "scam" THEN 1 END) as votes_scam,
                COUNT(CASE WHEN vote_type = "suspicious" THEN 1 END) as votes_suspicious,
                COUNT(CASE WHEN vote_type = "safe" THEN 1 END) as votes_safe
            FROM community_votes
            WHERE scan_id = ?
        ');
        $stmt->execute([$scanId]);
        $votes = $stmt->fetch(PDO::FETCH_ASSOC);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Vote recorded',
            'scan_id' => $scanId,
            'votes' => [
                'scam' => (int)($votes['votes_scam'] ?? 0),
                'suspicious' => (int)($votes['votes_suspicious'] ?? 0),
                'safe' => (int)($votes['votes_safe'] ?? 0),
            ],
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage(),
    ]);
}
