<?php
// ============================================
// admin/patterns.php — Manage scam patterns
// ============================================

$adminUser = getenv('ADMIN_USER') ?: 'admin';
$adminPass = getenv('ADMIN_PASS') ?: 'scamshield2024';

if (!isset($_SERVER['PHP_AUTH_USER']) ||
    $_SERVER['PHP_AUTH_USER'] !== $adminUser ||
    $_SERVER['PHP_AUTH_PW']   !== $adminPass) {
    header('WWW-Authenticate: Basic realm="ScamShield Admin"');
    header('HTTP/1.0 401 Unauthorized');
    echo 'Access denied.'; exit;
}

require_once __DIR__ . '/../includes/Database.php';

$msg = '';

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $pattern     = trim($_POST['pattern']      ?? '');
        $ptype       = $_POST['pattern_type']       ?? 'keyword';
        $category    = trim($_POST['category']      ?? '');
        $language    = $_POST['language']            ?? 'mixed';
        $severity    = $_POST['severity']            ?? 'medium';
        $description = trim($_POST['description']   ?? '');

        if ($pattern && $category) {
            Database::query(
                "INSERT INTO scam_patterns (pattern, pattern_type, category, language, severity, description)
                 VALUES (?,?,?,?,?,?)",
                [$pattern, $ptype, $category, $language, $severity, $description]
            );
            $msg = '✅ Pattern added successfully.';
        } else {
            $msg = '❌ Pattern and category are required.';
        }
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        Database::query(
            "UPDATE scam_patterns SET is_active = 1 - is_active WHERE id = ?", [$id]
        );
        $msg = 'Pattern toggled.';
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        Database::query("DELETE FROM scam_patterns WHERE id = ?", [$id]);
        $msg = '🗑 Pattern deleted.';
    }
}

// ── Fetch patterns ────────────────────────────────────────────
$filterCat = $_GET['cat'] ?? '';
$patterns  = Database::fetchAll(
    "SELECT * FROM scam_patterns " .
    ($filterCat ? "WHERE category = ?" : "") .
    " ORDER BY severity DESC, id DESC",
    $filterCat ? [$filterCat] : []
);

$categories = Database::fetchAll(
    "SELECT DISTINCT category FROM scam_patterns ORDER BY category"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patterns — ScamShield Admin</title>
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
    .layout { display: grid; grid-template-columns: 220px 1fr; min-height: 100vh; }
    .sidebar { background: var(--ink2); border-right: 1px solid var(--border); padding: 24px 16px; display: flex; flex-direction: column; gap: 4px; }
    .sidebar-logo { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 800; padding: 8px 12px 20px; color: var(--accent); }
    .nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 10px; color: var(--muted); text-decoration: none; font-size: 0.875rem; font-weight: 500; transition: all .15s; }
    .nav-item:hover, .nav-item.active { background: rgba(123,94,255,0.1); color: var(--white); }
    .nav-item.active { color: var(--accent); }
    .main { padding: 32px; overflow-x: auto; }
    h1 { font-family: 'Syne', sans-serif; font-size: 1.5rem; font-weight: 800; margin-bottom: 24px; }
    h2 { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700; margin-bottom: 16px; color: var(--muted); }

    .msg-box { background: rgba(0,201,107,0.1); border: 1px solid rgba(0,201,107,0.25); border-radius: 10px; padding: 12px 16px; margin-bottom: 20px; font-size: 0.875rem; }

    /* Add form */
    .add-form { background: var(--ink2); border: 1px solid var(--border); border-radius: 16px; padding: 24px; margin-bottom: 28px; }
    .form-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px; margin-bottom: 12px; }
    .form-group { display: flex; flex-direction: column; gap: 5px; }
    .form-group label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); }
    .form-group input, .form-group select, .form-group textarea {
      background: var(--ink3); border: 1px solid var(--border); color: var(--white);
      border-radius: 8px; padding: 8px 12px; font-family: inherit; font-size: 0.875rem; outline: none;
    }
    .form-group input:focus, .form-group select:focus { border-color: var(--accent); }
    .form-group textarea { resize: vertical; min-height: 70px; }
    .btn-primary { background: var(--accent); border: none; color: #fff; border-radius: 10px; padding: 10px 24px; font-family: 'Syne', sans-serif; font-size: 0.875rem; font-weight: 700; cursor: pointer; transition: opacity .2s; }
    .btn-primary:hover { opacity: 0.85; }

    /* Filter */
    .filter-row { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .filter-link { text-decoration: none; border: 1px solid var(--border); background: var(--ink2); color: var(--muted); border-radius: 8px; padding: 5px 14px; font-size: 0.78rem; transition: all .15s; }
    .filter-link:hover, .filter-link.active { border-color: var(--accent); color: var(--accent); }

    /* Table */
    table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
    th { text-align: left; font-size: 0.68rem; font-weight: 600; letter-spacing: 0.07em; text-transform: uppercase; color: var(--muted); padding: 8px 12px; border-bottom: 1px solid var(--border); white-space: nowrap; }
    td { padding: 10px 12px; border-bottom: 1px solid rgba(255,255,255,0.04); vertical-align: middle; }
    tr:hover td { background: rgba(255,255,255,0.02); }

    .sev-badge { display: inline-block; padding: 2px 8px; border-radius: 5px; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; }
    .sev-badge.critical { background: rgba(255,45,45,0.18); color: #FF7070; }
    .sev-badge.high     { background: rgba(255,100,0,0.18); color: #FF9050; }
    .sev-badge.medium   { background: rgba(255,200,0,0.12); color: #FFD060; }
    .sev-badge.low      { background: rgba(100,200,255,0.1); color: #80C8FF; }

    .status-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
    .status-dot.on  { background: var(--green); }
    .status-dot.off { background: var(--muted); }

    .action-form { display: inline; }
    .action-btn { border: 1px solid var(--border); background: transparent; color: var(--muted); border-radius: 6px; padding: 4px 10px; cursor: pointer; font-family: inherit; font-size: 0.72rem; transition: all .15s; }
    .action-btn:hover { border-color: var(--accent); color: var(--accent); }
    .action-btn.del:hover { border-color: var(--red); color: var(--red); }

    code { background: var(--ink3); border-radius: 4px; padding: 2px 6px; font-size: 0.78rem; color: #AAAAFF; word-break: break-all; }
  </style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-logo">🛡 ScamShield</div>
    <a class="nav-item" href="index.php">📊 Dashboard</a>
    <a class="nav-item active" href="patterns.php">🔍 Patterns</a>
    <a class="nav-item" href="../index.php" target="_blank">↗ Public App</a>
  </aside>

  <main class="main">
    <h1>Scam Patterns</h1>

    <?php if ($msg): ?>
    <div class="msg-box"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Add Pattern -->
    <div class="add-form">
      <h2>Add New Pattern</h2>
      <form method="post">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
          <div class="form-group" style="grid-column: span 2;">
            <label>Pattern *</label>
            <input type="text" name="pattern" placeholder="e.g. akaun anda disekat" required>
          </div>
          <div class="form-group">
            <label>Type</label>
            <select name="pattern_type">
              <option value="keyword">Keyword</option>
              <option value="regex">Regex</option>
              <option value="domain">Domain</option>
              <option value="phone_prefix">Phone Prefix</option>
            </select>
          </div>
          <div class="form-group">
            <label>Category *</label>
            <input type="text" name="category" placeholder="e.g. banking_scam" required>
          </div>
          <div class="form-group">
            <label>Language</label>
            <select name="language">
              <option value="mixed">Mixed</option>
              <option value="bm">Bahasa Melayu</option>
              <option value="manglish">Manglish</option>
              <option value="en">English</option>
            </select>
          </div>
          <div class="form-group">
            <label>Severity</label>
            <select name="severity">
              <option value="critical">Critical</option>
              <option value="high">High</option>
              <option value="medium" selected>Medium</option>
              <option value="low">Low</option>
            </select>
          </div>
          <div class="form-group" style="grid-column: span 2;">
            <label>Description</label>
            <input type="text" name="description" placeholder="Brief explanation of what this pattern catches">
          </div>
        </div>
        <button type="submit" class="btn-primary">+ Add Pattern</button>
      </form>
    </div>

    <!-- Filter by category -->
    <div class="filter-row">
      <a class="filter-link <?= $filterCat==='' ? 'active' : '' ?>" href="patterns.php">All</a>
      <?php foreach ($categories as $cat): ?>
      <a class="filter-link <?= $filterCat===$cat['category'] ? 'active' : '' ?>"
         href="?cat=<?= urlencode($cat['category']) ?>">
        <?= htmlspecialchars($cat['category']) ?>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Patterns table -->
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Pattern</th>
          <th>Type</th>
          <th>Category</th>
          <th>Lang</th>
          <th>Severity</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($patterns as $p): ?>
        <tr>
          <td><?= $p['id'] ?></td>
          <td><code><?= htmlspecialchars(mb_substr($p['pattern'],0,60)) ?></code></td>
          <td><?= htmlspecialchars($p['pattern_type']) ?></td>
          <td><?= htmlspecialchars($p['category']) ?></td>
          <td><?= htmlspecialchars($p['language']) ?></td>
          <td><span class="sev-badge <?= $p['severity'] ?>"><?= $p['severity'] ?></span></td>
          <td><span class="status-dot <?= $p['is_active'] ? 'on' : 'off' ?>"></span></td>
          <td>
            <form class="action-form" method="post">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button type="submit" class="action-btn"><?= $p['is_active'] ? 'Disable' : 'Enable' ?></button>
            </form>
            &nbsp;
            <form class="action-form" method="post" onsubmit="return confirm('Delete this pattern?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button type="submit" class="action-btn del">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  </main>
</div>
</body>
</html>
