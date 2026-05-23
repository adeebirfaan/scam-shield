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
header('Access-Control-Allow-Headers: Content-Type');

function json_response(array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Session for tracking user votes
if (empty($_SESSION['session_id'])) {
    $_SESSION['session_id'] = bin2hex(random_bytes(32));
}
$sessionId = $_SESSION['session_id'];

try {
    $pdo = Database::getInstance();

    // Determine request method
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'OPTIONS') {
        json_response(['success' => true], 200);
    }

    // GET /api/history.php - Fetch community history with vote counts
    if ($method === 'GET') {
        $limit = isset($_GET['limit']) ? max(1, min(50, (int)$_GET['limit'])) : 20;
        $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
        $verdict_filter = isset($_GET['verdict']) ? strtoupper(trim((string)$_GET['verdict'])) : '';
        $sort = isset($_GET['sort']) ? strtolower(trim((string)$_GET['sort'])) : 'recent';

        $conditions = [];
        $params = [':session_id' => $sessionId];

        if ($verdict_filter !== '' && in_array($verdict_filter, ['SCAM', 'SUSPICIOUS', 'SAFE'], true)) {
            $conditions[] = 's.verdict = :verdict';
            $params[':verdict'] = $verdict_filter;
        }

        if ($sort === 'top_votes') {
            $conditions[] = '(COALESCE(vc.votes_scam, 0) + COALESCE(vc.votes_suspicious, 0) + COALESCE(vc.votes_safe, 0)) > 0';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $orderBy = $sort === 'top_votes'
            ? 'ORDER BY (COALESCE(vc.votes_scam, 0) + COALESCE(vc.votes_suspicious, 0) + COALESCE(vc.votes_safe, 0)) DESC, s.created_at DESC'
            : 'ORDER BY s.created_at DESC';

        // Avoid GROUP BY on the scans row itself. MySQL installations with
        // ONLY_FULL_GROUP_BY enabled reject SELECT s.* with GROUP BY s.id.
        // Pre-aggregate community_votes instead, then join the counts.
        $query = "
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
                COALESCE(vc.votes_scam, 0) AS votes_scam,
                COALESCE(vc.votes_suspicious, 0) AS votes_suspicious,
                COALESCE(vc.votes_safe, 0) AS votes_safe,
                uv.vote_type AS user_vote
            FROM scans s
            LEFT JOIN (
                SELECT
                    scan_id,
                    SUM(vote_type = 'scam') AS votes_scam,
                    SUM(vote_type = 'suspicious') AS votes_suspicious,
                    SUM(vote_type = 'safe') AS votes_safe
                FROM community_votes
                GROUP BY scan_id
            ) vc ON vc.scan_id = s.id
            LEFT JOIN community_votes uv
                ON uv.scan_id = s.id AND uv.session_id = :session_id
            $where
            $orderBy
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $scans = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format response
        $items = array_map(function($scan) {
            $rawInput = (string)($scan['raw_input'] ?? '');
            return [
                'id' => (int)$scan['id'],
                'input' => substr($rawInput, 0, 100),
                'input_full' => $rawInput,
                'type' => $scan['input_type'] ?? 'text',
                'verdict' => $scan['verdict'] ?? 'SUSPICIOUS',
                'confidence' => (int)($scan['confidence'] ?? 0),
                'risk_score' => (int)($scan['risk_score'] ?? 0),
                'scam_type' => $scan['scam_type'] ?? null,
                'summary' => $scan['summary'] ?? '',
                'created_at' => $scan['created_at'] ?? null,
                'votes' => [
                    'scam' => (int)($scan['votes_scam'] ?? 0),
                    'suspicious' => (int)($scan['votes_suspicious'] ?? 0),
                    'safe' => (int)($scan['votes_safe'] ?? 0),
                ],
                'user_vote' => $scan['user_vote'] ?? null,
            ];
        }, $scans);

        json_response([
            'success' => true,
            'data' => $items,
            'count' => count($items),
            'limit' => $limit,
            'offset' => $offset,
        ], 200);
    }

    // POST /api/history.php - Submit a vote
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!is_array($input) || empty($input['scan_id']) || empty($input['vote_type'])) {
            json_response(['success' => false, 'error' => 'Missing scan_id or vote_type'], 400);
        }

        $scanId = (int)$input['scan_id'];
        $voteType = strtolower(trim((string)$input['vote_type']));

        if ($scanId <= 0 || !in_array($voteType, ['scam', 'suspicious', 'safe'], true)) {
            json_response(['success' => false, 'error' => 'Invalid scan_id or vote_type'], 400);
        }

        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        // Insert or update vote
        $stmt = $pdo->prepare('
            INSERT INTO community_votes (scan_id, session_id, vote_type, ip_address)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                vote_type = VALUES(vote_type),
                ip_address = VALUES(ip_address)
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
        $votes = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        json_response([
            'success' => true,
            'message' => 'Vote recorded',
            'scan_id' => $scanId,
            'votes' => [
                'scam' => (int)($votes['votes_scam'] ?? 0),
                'suspicious' => (int)($votes['votes_suspicious'] ?? 0),
                'safe' => (int)($votes['votes_safe'] ?? 0),
            ],
        ], 200);
    }

    json_response(['success' => false, 'error' => 'Method not allowed'], 405);

} catch (Throwable $e) {
    error_log('ScamShield history API error: ' . $e->getMessage());
    json_response([
        'success' => false,
        'error' => 'Unable to load community history. Please check that database.sql and database-updates.sql have been imported.',
    ], 500);
}
