<?php
// ============================================
// admin/index.php — Admin Dashboard
// Protect with HTTP Basic Auth or move behind
// your own auth middleware in production.
// ============================================

// Basic auth guard (change credentials via env)
$adminUser = getenv('ADMIN_USER') ?: 'admin';
$adminPass = getenv('ADMIN_PASS') ?: 'scamshield2024';

if (
    !isset($_SERVER['PHP_AUTH_USER']) ||
    $_SERVER['PHP_AUTH_USER'] !== $adminUser ||
    $_SERVER['PHP_AUTH_PW']   !== $adminPass
) {
    header('WWW-Authenticate: Basic realm="ScamShield Admin"');
    header('HTTP/1.0 401 Unauthorized');
    echo 'Access denied.';
    exit;
}

require_once __DIR__ . '/../includes/Database.php';

// ── Pagination ────────────────────────────────────────────────
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

// ── Filters ───────────────────────────────────────────────────
$filterVerdict = $_GET['verdict'] ?? '';
$filterSearch  = trim($_GET['q'] ?? '');

$where  = [];
$params = [];

if (in_array($filterVerdict, ['SCAM','SUSPICIOUS','SAFE'])) {
    $where[]  = 'verdict = ?';
    $params[] = $filterVerdict;
}
if ($filterSearch !== '') {
    $where[]  = 'raw_input LIKE ?';
    $params[] = '%' . $filterSearch . '%';
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ── Total count ───────────────────────────────────────────────
$total = (int) Database::fetchOne(
    "SELECT COUNT(*) AS cnt FROM scans $whereClause", $params
)['cnt'];

// ── Scans ─────────────────────────────────────────────────────
$scans = Database::fetchAll(
    "SELECT id, input_type, LEFT(raw_input,120) AS preview,
            verdict, confidence, risk_score, language_detected, created_at
     FROM scans $whereClause
     ORDER BY id DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

// ── Summary stats ─────────────────────────────────────────────
$stats = Database::fetchAll(
    "SELECT verdict, COUNT(*) AS cnt FROM scans GROUP BY verdict"
);
$statMap = ['SCAM' => 0, 'SUSPICIOUS' => 0, 'SAFE' => 0];
foreach ($stats as $s) $statMap[$s['verdict']] = (int)$s['cnt'];
$totalAll = array_sum($statMap);

// ── Top scam categories (from flags JSON) ─────────────────────
$recentScams = Database::fetchAll(
    "SELECT ai_summary, risk_score, created_at
     FROM scans WHERE verdict = 'SCAM'
     ORDER BY id DESC LIMIT 5"
);

// ── Pattern counts ────────────────────────────────────────────
$patternCount = (int) Database::fetchOne(
    "SELECT COUNT(*) AS cnt FROM scam_patterns WHERE is_active=1"
)['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ScamShield Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --red: #FF2D2D; --amber: #FF8C00; --green: #00C96B;
      --ink: #0A0A0F; --ink2: #1A1A24; --ink3: #2A2A38;
      --muted: #6B6B85; --border: rgba(255,255,255,0.08);
      --white: #F4F4FF; --accent: #7B5EFF;
    }
    body { background: var(--ink); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }

    /* Layout */
    .layout { display: grid; grid-template-columns: 220px 1fr; min-height: 100vh; }

    /* Sidebar */
    .sidebar {
      background: var(--ink2); border-right: 1px solid var(--border);
      padding: 24px 16px; display: flex; flex-direction: column; gap: 4px;
    }
    .sidebar-logo {
      font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 800;
      padding: 8px 12px 20px; color: var(--accent);
    }
    .nav-item {
      display: flex; align-items: center; gap: 10px;
      padding: 10px 14px; border-radius: 10px; color: var(--muted);
      text-decoration: none; font-size: 0.875rem; font-weight: 500;
      transition: all .15s;
    }
    .nav-item:hover, .nav-item.active {
      background: rgba(123,94,255,0.1); color: var(--white);
    }
    .nav-item.active { color: var(--accent); }

    /* Main */
    .main { padding: 32px; overflow-x: auto; }

    h1 { font-family: 'Syne', sans-serif; font-size: 1.5rem; font-weight: 800; margin-bottom: 24px; }

    /* Stats grid */
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 14px; margin-bottom: 28px; }
    .stat-card {
      background: var(--ink2); border: 1px solid var(--border);
      border-radius: 14px; padding: 18px;
    }
    .stat-card .num {
      font-family: 'Syne', sans-serif; font-size: 2rem; font-weight: 800; line-height: 1;
    }
    .stat-card .lbl { font-size: 0.72rem; color: var(--muted); margin-top: 4px; text-transform: uppercase; letter-spacing: 0.05em; }
    .stat-card .num.red { color: var(--red); }
    .stat-card .num.amber { color: var(--amber); }
    .stat-card .num.green { color: var(--green); }
    .stat-card .num.purple { color: var(--accent); }

    /* Filters bar */
    .filters {
      display: flex; align-items: center; gap: 10px;
      margin-bottom: 20px; flex-wrap: wrap;
    }
    .filter-input {
      background: var(--ink2); border: 1px solid var(--border);
      color: var(--white); border-radius: 10px; padding: 8px 14px;
      font-family: inherit; font-size: 0.875rem; outline: none;
      width: 260px; transition: border-color .2s;
    }
    .filter-input:focus { border-color: var(--accent); }
    .filter-btn {
      border: 1px solid var(--border); background: var(--ink2);
      color: var(--muted); border-radius: 10px; padding: 8px 16px;
      cursor: pointer; font-family: inherit; font-size: 0.8rem;
      transition: all .15s;
    }
    .filter-btn:hover, .filter-btn.active { border-color: var(--accent); color: var(--accent); }
    .filter-btn.scam.active  { border-color: var(--red);   color: var(--red); }
    .filter-btn.sus.active   { border-color: var(--amber); color: var(--amber); }
    .filter-btn.safe.active  { border-color: var(--green); color: var(--green); }

    /* Table */
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    th {
      text-align: left; font-size: 0.7rem; font-weight: 600;
      letter-spacing: 0.07em; text-transform: uppercase; color: var(--muted);
      padding: 10px 14px; border-bottom: 1px solid var(--border);
      white-space: nowrap;
    }
    td {
      padding: 12px 14px; border-bottom: 1px solid rgba(255,255,255,0.04);
      vertical-align: middle; max-width: 280px;
    }
    tr:hover td { background: rgba(255,255,255,0.02); }
    .preview-cell { color: #AAAACC; font-size: 0.82rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    /* Verdict badge */
    .vbadge {
      display: inline-block; padding: 3px 10px; border-radius: 6px;
      font-size: 0.7rem; font-weight: 700; letter-spacing: 0.04em;
      text-transform: uppercase; white-space: nowrap;
    }
    .vbadge.SCAM       { background: rgba(255,45,45,0.15);  color: var(--red); }
    .vbadge.SUSPICIOUS { background: rgba(255,140,0,0.15);  color: var(--amber); }
    .vbadge.SAFE       { background: rgba(0,201,107,0.12);  color: var(--green); }

    .risk-pill {
      display: inline-block; padding: 2px 8px; border-radius: 5px;
      font-size: 0.75rem; font-weight: 600; background: var(--ink3);
    }

    /* Pagination */
    .pagination { display: flex; gap: 6px; margin-top: 20px; }
    .page-btn {
      border: 1px solid var(--border); background: var(--ink2);
      color: var(--muted); border-radius: 8px; padding: 6px 14px;
      cursor: pointer; font-family: inherit; font-size: 0.8rem;
      text-decoration: none; display: inline-block; transition: all .15s;
    }
    .page-btn:hover, .page-btn.active {
      border-color: var(--accent); color: var(--accent);
    }
    .page-info { color: var(--muted); font-size: 0.8rem; align-self: center; margin-left: 8px; }

    /* Recent scams panel */
    .section-title {
      font-size: 0.72rem; font-weight: 600; letter-spacing: 0.08em;
      text-transform: uppercase; color: var(--muted); margin-bottom: 12px;
    }
    .recent-list { display: flex; flex-direction: column; gap: 8px; margin-bottom: 28px; }
    .recent-item {
      background: var(--ink2); border: 1px solid var(--border);
      border-left: 3px solid var(--red);
      border-radius: 10px; padding: 12px 16px;
      display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
    }
    .recent-summary { font-size: 0.85rem; color: #CCCCEE; flex: 1; }
    .recent-meta    { font-size: 0.72rem; color: var(--muted); white-space: nowrap; }

    @media (max-width: 700px) {
      .layout { grid-template-columns: 1fr; }
      .sidebar { display: none; }
    }
  </style>
</head>
<body>
<div class="layout">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-logo">🛡 ScamShield</div>
    <a class="nav-item active" href="index.php">📊 Dashboard</a>
    <a class="nav-item" href="patterns.php">🔍 Patterns</a>
    <a class="nav-item" href="../index.php" target="_blank">↗ Public App</a>
  </aside>

  <!-- Main -->
  <main class="main">
    <h1>Admin Dashboard</h1>

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card"><div class="num purple"><?= number_format($totalAll) ?></div><div class="lbl">Total Scans</div></div>
      <div class="stat-card"><div class="num red"><?= number_format($statMap['SCAM']) ?></div><div class="lbl">Scams Caught</div></div>
      <div class="stat-card"><div class="num amber"><?= number_format($statMap['SUSPICIOUS']) ?></div><div class="lbl">Suspicious</div></div>
      <div class="stat-card"><div class="num green"><?= number_format($statMap['SAFE']) ?></div><div class="lbl">Safe</div></div>
      <div class="stat-card"><div class="num purple"><?= $patternCount ?></div><div class="lbl">Active Patterns</div></div>
      <?php if ($totalAll > 0): ?>
      <div class="stat-card">
        <div class="num red"><?= round($statMap['SCAM']/$totalAll*100) ?>%</div>
        <div class="lbl">Scam Rate</div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Recent scams -->
    <?php if ($recentScams): ?>
    <div class="section-title">🚨 Recent Scam Detections</div>
    <div class="recent-list">
      <?php foreach ($recentScams as $rs): ?>
      <div class="recent-item">
        <span class="recent-summary"><?= htmlspecialchars($rs['ai_summary'] ?? 'No summary') ?></span>
        <span class="recent-meta">Risk: <?= $rs['risk_score'] ?> &bull; <?= date('d M H:i', strtotime($rs['created_at'])) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Filters -->
    <form method="get" action="">
      <div class="filters">
        <input type="text" name="q" class="filter-input"
               placeholder="Search messages…"
               value="<?= htmlspecialchars($filterSearch) ?>">
        <button type="submit" name="verdict" value=""
                class="filter-btn <?= $filterVerdict==='' ? 'active' : '' ?>">All</button>
        <button type="submit" name="verdict" value="SCAM"
                class="filter-btn scam <?= $filterVerdict==='SCAM' ? 'active' : '' ?>">🚨 Scam</button>
        <button type="submit" name="verdict" value="SUSPICIOUS"
                class="filter-btn sus <?= $filterVerdict==='SUSPICIOUS' ? 'active' : '' ?>">⚠ Suspicious</button>
        <button type="submit" name="verdict" value="SAFE"
                class="filter-btn safe <?= $filterVerdict==='SAFE' ? 'active' : '' ?>">✅ Safe</button>
      </div>
    </form>

    <!-- Table -->
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Type</th>
            <th style="width:35%">Preview</th>
            <th>Verdict</th>
            <th>Risk</th>
            <th>Conf.</th>
            <th>Lang</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($scans)): ?>
          <tr><td colspan="8" style="text-align:center; color:var(--muted); padding:32px;">No scans found.</td></tr>
          <?php else: ?>
          <?php foreach ($scans as $s): ?>
          <tr>
            <td><?= $s['id'] ?></td>
            <td><?= htmlspecialchars(strtoupper($s['input_type'])) ?></td>
            <td class="preview-cell"><?= htmlspecialchars($s['preview']) ?></td>
            <td><span class="vbadge <?= $s['verdict'] ?>"><?= $s['verdict'] ?></span></td>
            <td><span class="risk-pill"><?= $s['risk_score'] ?></span></td>
            <td><?= $s['confidence'] ?>%</td>
            <td><?= htmlspecialchars($s['language_detected'] ?? '—') ?></td>
            <td><?= date('d/m H:i', strtotime($s['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php
    $totalPages = (int) ceil($total / $perPage);
    if ($totalPages > 1):
      $qBase = '?verdict=' . urlencode($filterVerdict) . '&q=' . urlencode($filterSearch) . '&page=';
    ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a class="page-btn" href="<?= $qBase . ($page-1) ?>">← Prev</a>
      <?php endif; ?>
      <?php for ($p = max(1,$page-2); $p <= min($totalPages,$page+2); $p++): ?>
        <a class="page-btn <?= $p===$page ? 'active' : '' ?>" href="<?= $qBase.$p ?>"><?= $p ?></a>
      <?php endfor; ?>
      <?php if ($page < $totalPages): ?>
        <a class="page-btn" href="<?= $qBase . ($page+1) ?>">Next →</a>
      <?php endif; ?>
      <span class="page-info"><?= number_format($total) ?> total results</span>
    </div>
    <?php endif; ?>

  </main>
</div>
</body>
</html>
