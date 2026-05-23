<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ScamShield MY — Malaysia Scam Detector</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <style>
    /* ── Reset & Tokens ─────────────────────────────── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --red:    #FF2D2D;
      --amber:  #FF8C00;
      --green:  #00C96B;
      --ink:    #0A0A0F;
      --ink2:   #1A1A24;
      --ink3:   #2A2A38;
      --muted:  #6B6B85;
      --border: rgba(255,255,255,0.08);
      --glass:  rgba(255,255,255,0.04);
      --white:  #F4F4FF;
      --accent: #7B5EFF;
      --r:      16px;
    }

    html { scroll-behavior: smooth; }

    body {
      background: var(--ink);
      color: var(--white);
      font-family: 'DM Sans', sans-serif;
      font-weight: 400;
      line-height: 1.6;
      min-height: 100vh;
      overflow-x: hidden;
    }

    /* ── Noise Overlay ──────────────────────────────── */
    body::before {
      content: '';
      position: fixed; inset: 0;
      background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
      pointer-events: none;
      z-index: 0;
    }

    /* ── Header ─────────────────────────────────────── */
    header {
      position: relative; z-index: 10;
      display: flex; align-items: center; justify-content: space-between;
      padding: 20px 32px;
      border-bottom: 1px solid var(--border);
      backdrop-filter: blur(12px);
      background: rgba(10,10,15,0.7);
      position: sticky; top: 0;
    }

    .logo {
      display: flex; align-items: center; gap: 10px;
      font-family: 'Syne', sans-serif;
      font-size: 1.25rem; font-weight: 800;
      letter-spacing: -0.02em;
    }
    .logo-icon {
      width: 36px; height: 36px;
      background: linear-gradient(135deg, var(--accent), #B44FFF);
      border-radius: 10px;
      display: grid; place-items: center;
      font-size: 1.1rem;
    }
    .logo span { color: var(--accent); }

    .header-badge {
      background: rgba(123,94,255,0.15);
      border: 1px solid rgba(123,94,255,0.3);
      color: #A98FFF;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 500;
      letter-spacing: 0.04em;
    }

    /* ── Hero ───────────────────────────────────────── */
    .hero {
      position: relative; z-index: 5;
      text-align: center;
      padding: 72px 24px 48px;
      max-width: 760px;
      margin: 0 auto;
    }

    .hero-kicker {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(255,45,45,0.12);
      border: 1px solid rgba(255,45,45,0.25);
      color: #FF7070;
      padding: 6px 14px;
      border-radius: 20px;
      font-size: 0.78rem;
      font-weight: 500;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      margin-bottom: 24px;
    }
    .hero-kicker::before { content: '⚠'; font-size: 0.85em; }

    .hero h1 {
      font-family: 'Syne', sans-serif;
      font-size: clamp(2.2rem, 6vw, 3.6rem);
      font-weight: 800;
      line-height: 1.05;
      letter-spacing: -0.03em;
      margin-bottom: 20px;
    }
    .hero h1 em {
      font-style: normal;
      background: linear-gradient(90deg, var(--accent), #B44FFF);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    .hero-sub {
      color: var(--muted);
      font-size: 1.05rem;
      max-width: 520px;
      margin: 0 auto 16px;
    }

    .lang-pills {
      display: flex; flex-wrap: wrap; gap: 8px;
      justify-content: center;
      margin-bottom: 40px;
    }
    .lang-pill {
      background: var(--glass);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 4px 12px;
      font-size: 0.75rem;
      color: #9999BB;
    }

    /* ── Scanner Card ───────────────────────────────── */
    .scanner-wrap {
      max-width: 720px;
      margin: 0 auto;
      padding: 0 20px 60px;
      position: relative; z-index: 5;
    }

    .scanner-card {
      background: var(--ink2);
      border: 1px solid var(--border);
      border-radius: 24px;
      padding: 32px;
      backdrop-filter: blur(8px);
    }

    /* Type tabs */
    .type-tabs {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 6px;
      margin-bottom: 20px;
      background: var(--ink3);
      border-radius: 12px;
      padding: 6px;
    }
    .type-tab {
      border: none; background: transparent;
      color: var(--muted); cursor: pointer;
      padding: 10px 8px;
      border-radius: 8px;
      font-family: inherit; font-size: 0.85rem; font-weight: 500;
      transition: all .2s;
      display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .type-tab:hover { color: var(--white); }
    .type-tab.active {
      background: var(--ink2);
      color: var(--white);
      box-shadow: 0 2px 8px rgba(0,0,0,0.4);
    }

    .input-area {
      position: relative;
    }
    .scan-input {
      width: 100%;
      background: var(--ink3);
      border: 1px solid var(--border);
      border-radius: 14px;
      color: var(--white);
      font-family: inherit;
      font-size: 0.95rem;
      padding: 16px 18px;
      resize: vertical;
      min-height: 130px;
      outline: none;
      transition: border-color .2s;
      line-height: 1.6;
    }
    .scan-input:focus {
      border-color: rgba(123,94,255,0.5);
    }
    .scan-input::placeholder { color: var(--muted); }

    .char-count {
      position: absolute; bottom: 12px; right: 14px;
      font-size: 0.72rem; color: var(--muted);
    }

    /* ── QR Upload ──────────────────────────────────────────── */
    .qr-upload-area {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    .qr-dropzone {
      position: relative;
      display: block;
      background: var(--ink3);
      border: 2px dashed rgba(123,94,255,0.35);
      border-radius: 14px;
      padding: 36px 20px;
      text-align: center;
      cursor: pointer;
      transition: border-color .2s, background .2s;
      min-height: 200px;
    }
    .qr-dropzone:hover,
    .qr-dropzone.drag-over {
      border-color: rgba(123,94,255,0.75);
      background: rgba(123,94,255,0.06);
    }
    .qr-dropzone-inner {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
    }
    .qr-icon {
      font-size: 2.4rem;
      margin-bottom: 4px;
      filter: drop-shadow(0 4px 12px rgba(123,94,255,0.3));
    }
    .qr-prompt-main {
      font-weight: 600;
      font-size: 1rem;
      color: var(--white);
    }
    .qr-prompt-sub {
      font-size: 0.85rem;
      color: var(--muted);
    }
    .qr-link {
      color: #A98FFF;
      text-decoration: underline;
      text-underline-offset: 3px;
    }
    .qr-prompt-hint {
      font-size: 0.72rem;
      color: var(--muted);
      margin-top: 8px;
      opacity: 0.7;
    }
    .qr-preview-wrap {
      display: flex;
      align-items: center;
      gap: 16px;
      text-align: left;
    }
    .qr-preview-wrap img {
      width: 120px; height: 120px;
      object-fit: contain;
      background: #000;
      border-radius: 10px;
      border: 1px solid var(--border);
    }
    .qr-preview-meta {
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .qr-preview-name {
      font-size: 0.85rem;
      color: var(--white);
      word-break: break-all;
    }
    .qr-clear-btn {
      align-self: flex-start;
      background: transparent;
      border: 1px solid var(--border);
      color: var(--muted);
      border-radius: 6px;
      padding: 4px 10px;
      font-family: inherit;
      font-size: 0.75rem;
      cursor: pointer;
      transition: all .2s;
    }
    .qr-clear-btn:hover {
      border-color: #FF7070;
      color: #FF7070;
    }
    .qr-decoded {
      background: var(--ink2);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 12px 14px;
      font-size: 0.82rem;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }
    .qr-decoded-label {
      color: var(--muted);
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }
    .qr-decoded code {
      color: #A98FFF;
      word-break: break-all;
      font-family: 'SF Mono', 'Menlo', 'Monaco', monospace;
      font-size: 0.82rem;
    }

    /* Examples */
    .example-pills {
      display: flex; flex-wrap: wrap; gap: 6px;
      margin: 12px 0 20px;
    }
    .example-pill {
      background: transparent;
      border: 1px dashed rgba(123,94,255,0.3);
      border-radius: 20px;
      color: #9999BB;
      cursor: pointer;
      font-family: inherit; font-size: 0.72rem;
      padding: 4px 10px;
      transition: all .2s;
    }
    .example-pill:hover {
      border-color: var(--accent);
      color: var(--accent);
      background: rgba(123,94,255,0.08);
    }

    /* Submit button */
    .scan-btn {
      width: 100%;
      background: linear-gradient(135deg, var(--accent), #B44FFF);
      border: none; border-radius: 14px;
      color: #fff; cursor: pointer;
      font-family: 'Syne', sans-serif;
      font-size: 1rem; font-weight: 700;
      padding: 16px;
      letter-spacing: 0.02em;
      transition: opacity .2s, transform .15s;
      position: relative; overflow: hidden;
    }
    .scan-btn::after {
      content: '';
      position: absolute; inset: 0;
      background: linear-gradient(180deg, rgba(255,255,255,.12) 0%, transparent 60%);
      pointer-events: none;
    }
    .scan-btn:hover { opacity: 0.9; transform: translateY(-1px); }
    .scan-btn:active { transform: translateY(0); }
    .scan-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

    /* ── Loading ─────────────────────────────────────── */
    .loading-wrap {
      display: none;
      text-align: center;
      padding: 40px 20px;
    }
    .loading-wrap.show { display: block; }

    .spinner-ring {
      width: 56px; height: 56px;
      border: 3px solid var(--border);
      border-top-color: var(--accent);
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
      margin: 0 auto 16px;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    .loading-steps {
      list-style: none;
      display: inline-flex; flex-direction: column; gap: 6px;
      text-align: left;
      font-size: 0.85rem; color: var(--muted);
    }
    .loading-steps li { display: flex; align-items: center; gap: 8px; }
    .step-dot {
      width: 6px; height: 6px; border-radius: 50%;
      background: var(--border);
      transition: background .3s;
    }
    .step-dot.done { background: var(--green); }
    .step-dot.active { background: var(--accent); animation: pulse 1s ease-in-out infinite; }
    @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.4} }

    /* ── Result Panel ───────────────────────────────── */
    .result-panel {
      display: none;
      margin-top: 24px;
      border-radius: 20px;
      overflow: hidden;
      animation: fadeUp .4s ease forwards;
    }
    .result-panel.show { display: block; }
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(16px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* Verdict banner */
    .verdict-banner {
      padding: 28px 32px;
      display: flex; align-items: center; gap: 20px;
    }
    .verdict-banner.SCAM       { background: rgba(255,45,45,0.15); border-top: 3px solid var(--red); }
    .verdict-banner.SUSPICIOUS { background: rgba(255,140,0,0.15); border-top: 3px solid var(--amber); }
    .verdict-banner.SAFE       { background: rgba(0,201,107,0.12); border-top: 3px solid var(--green); }

    .verdict-icon {
      font-size: 2.8rem;
      flex-shrink: 0;
    }

    .verdict-text h2 {
      font-family: 'Syne', sans-serif;
      font-size: 1.6rem; font-weight: 800;
      letter-spacing: -0.02em;
      margin-bottom: 4px;
    }
    .verdict-text h2.SCAM       { color: var(--red); }
    .verdict-text h2.SUSPICIOUS { color: var(--amber); }
    .verdict-text h2.SAFE       { color: var(--green); }

    .verdict-sub {
      color: #AAAACC;
      font-size: 0.9rem;
    }

    /* Confidence meter */
    .confidence-row {
      display: flex; align-items: center; gap: 12px;
      margin-top: 10px;
    }
    .conf-bar-track {
      flex: 1; height: 5px;
      background: var(--border);
      border-radius: 3px; overflow: hidden;
    }
    .conf-bar-fill {
      height: 100%; border-radius: 3px;
      transition: width 0.8s cubic-bezier(.22,.68,0,1.2);
    }
    .SCAM   .conf-bar-fill { background: var(--red); }
    .SUSPICIOUS .conf-bar-fill { background: var(--amber); }
    .SAFE   .conf-bar-fill { background: var(--green); }
    .conf-label { font-size: 0.78rem; color: var(--muted); white-space: nowrap; }

    /* Risk score */
    .risk-gauge-wrap {
      display: flex; align-items: center; gap: 8px;
    }
    .risk-num {
      font-family: 'Syne', sans-serif;
      font-size: 2rem; font-weight: 800;
      min-width: 56px; text-align: right;
    }
    .SCAM   .risk-num { color: var(--red); }
    .SUSPICIOUS .risk-num { color: var(--amber); }
    .SAFE   .risk-num { color: var(--green); }

    /* Result body */
    .result-body {
      background: var(--ink2);
      border: 1px solid var(--border);
      border-top: none;
      border-radius: 0 0 20px 20px;
      padding: 28px;
      display: flex; flex-direction: column; gap: 20px;
    }

    .result-section h3 {
      font-size: 0.72rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--muted);
      margin-bottom: 10px;
    }

    .summary-text {
      font-size: 0.95rem;
      line-height: 1.65;
      color: #CCCCEE;
    }
    .summary-bm {
      margin-top: 6px;
      font-size: 0.88rem;
      color: var(--muted);
      font-style: italic;
    }

    /* Flags list */
    .flags-list {
      display: flex; flex-direction: column; gap: 8px;
    }
    .flag-item {
      display: flex; align-items: flex-start; gap: 10px;
      background: var(--glass);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 10px 14px;
    }
    .flag-sev {
      font-size: 0.65rem; font-weight: 700;
      letter-spacing: 0.06em; text-transform: uppercase;
      padding: 2px 7px; border-radius: 4px;
      white-space: nowrap; flex-shrink: 0;
      margin-top: 2px;
    }
    .flag-sev.critical { background: rgba(255,45,45,0.2); color: #FF7070; }
    .flag-sev.high     { background: rgba(255,100,0,0.2); color: #FF9050; }
    .flag-sev.medium   { background: rgba(255,200,0,0.15); color: #FFD060; }
    .flag-sev.low      { background: rgba(100,200,255,0.1); color: #80C8FF; }

    .flag-text { font-size: 0.88rem; color: #CCCCEE; }

    /* Safe indicators */
    .safe-list {
      display: flex; flex-wrap: wrap; gap: 8px;
    }
    .safe-item {
      display: flex; align-items: center; gap: 6px;
      background: rgba(0,201,107,0.08);
      border: 1px solid rgba(0,201,107,0.2);
      border-radius: 8px;
      padding: 6px 12px;
      font-size: 0.82rem; color: #70E0A0;
    }
    .safe-item::before { content: '✓'; font-weight: 700; }

    /* Action box */
    .action-box {
      background: rgba(123,94,255,0.08);
      border: 1px solid rgba(123,94,255,0.2);
      border-radius: 12px;
      padding: 16px 18px;
    }
    .action-box p {
      font-size: 0.9rem;
      color: #CCCCEE;
      line-height: 1.6;
    }
    .action-box strong {
      color: #A98FFF;
      display: block;
      margin-bottom: 4px;
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.06em;
    }

    /* Scam type badge */
    .scam-type-badge {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(255,140,0,0.12);
      border: 1px solid rgba(255,140,0,0.25);
      border-radius: 8px;
      padding: 5px 12px;
      font-size: 0.8rem; color: #FFA040;
      font-weight: 500;
      text-transform: capitalize;
    }
    .scam-type-badge::before { content: '🏷'; font-size: 0.85em; }

    /* Feedback */
    .feedback-row {
      display: flex; align-items: center; gap: 10px;
      padding-top: 16px;
      border-top: 1px solid var(--border);
    }
    .feedback-row span {
      font-size: 0.82rem; color: var(--muted);
      margin-right: auto;
    }
    .fb-btn {
      border: 1px solid var(--border);
      background: transparent;
      color: var(--muted);
      border-radius: 8px;
      padding: 6px 14px;
      cursor: pointer; font-family: inherit; font-size: 0.8rem;
      transition: all .2s;
    }
    .fb-btn:hover { border-color: var(--accent); color: var(--accent); }
    .fb-btn.selected { border-color: var(--green); color: var(--green); }
    .fb-thanks {
      font-size: 0.82rem; color: var(--green);
      display: none;
    }
    .fb-thanks.show { display: inline; }

    /* ── Stats bar ──────────────────────────────────── */
    .stats-bar {
      max-width: 720px;
      margin: 0 auto 40px;
      padding: 0 20px;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 12px;
      position: relative; z-index: 5;
    }
    .stat-pill {
      background: var(--glass);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 14px 16px;
      text-align: center;
    }
    .stat-num {
      font-family: 'Syne', sans-serif;
      font-size: 1.5rem; font-weight: 800;
      line-height: 1;
    }
    .stat-num.red    { color: var(--red); }
    .stat-num.amber  { color: var(--amber); }
    .stat-num.green  { color: var(--green); }
    .stat-num.purple { color: var(--accent); }
    .stat-label {
      font-size: 0.72rem; color: var(--muted);
      margin-top: 4px; letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    /* ── Info section ───────────────────────────────── */
    .info-section {
      max-width: 720px; margin: 0 auto 60px;
      padding: 0 20px;
      position: relative; z-index: 5;
    }
    .info-section h2 {
      font-family: 'Syne', sans-serif;
      font-size: 1.1rem; font-weight: 800;
      margin-bottom: 16px; color: var(--muted);
      letter-spacing: 0.04em;
      text-transform: uppercase;
      font-size: 0.75rem;
    }
    .scam-types {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 10px;
    }
    .scam-card {
      background: var(--glass);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 14px 16px;
      font-size: 0.85rem;
    }
    .scam-card-title {
      font-weight: 600; color: var(--white);
      margin-bottom: 4px;
      display: flex; align-items: center; gap: 6px;
    }
    .scam-card-desc { color: var(--muted); font-size: 0.78rem; }

    /* ── Community History Section ──────────────────────────── */
    .community-section {
      position: relative; z-index: 5;
      background: rgba(123,94,255,0.08);
      border-top: 1px solid var(--border);
      border-bottom: 1px solid var(--border);
      padding: 48px 24px;
      margin-top: 48px;
    }
    .community-section h2 {
      max-width: 760px; margin: 0 auto 8px;
      font-family: 'Syne', sans-serif;
      font-size: 2rem;
      font-weight: 700;
      letter-spacing: -0.02em;
      line-height: 1.2;
    }
    .section-subtitle {
      max-width: 760px; margin: 0 auto 24px;
      color: var(--muted);
      font-size: 0.95rem;
    }

    .ranking-panel {
      max-width: 760px;
      margin: 0 auto 28px;
    }
    .ranking-title {
      font-size: 0.72rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--muted);
      margin-bottom: 12px;
    }
    .ranking-list {
      display: grid;
      gap: 10px;
    }
    .ranking-item {
      display: grid;
      grid-template-columns: auto 1fr auto;
      gap: 12px;
      align-items: center;
      background: rgba(42,42,56,0.85);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px 14px;
    }
    .ranking-num {
      width: 32px;
      height: 32px;
      border-radius: 8px;
      display: grid;
      place-items: center;
      background: rgba(123,94,255,0.16);
      color: #A98FFF;
      font-family: 'Syne', sans-serif;
      font-weight: 800;
      font-size: 0.9rem;
    }
    .ranking-main {
      min-width: 0;
    }
    .ranking-input {
      color: var(--white);
      font-size: 0.86rem;
      line-height: 1.35;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .ranking-meta {
      color: var(--muted);
      font-size: 0.76rem;
      margin-top: 3px;
    }
    .ranking-score {
      text-align: right;
      color: var(--white);
      font-size: 0.82rem;
      white-space: nowrap;
    }
    .ranking-score strong {
      display: block;
      color: var(--accent);
      font-family: 'Syne', sans-serif;
      font-size: 1.2rem;
      line-height: 1;
    }

    .history-controls {
      display: flex; gap: 10px; flex-wrap: wrap;
      max-width: 760px; margin: 0 auto 24px;
      justify-content: center;
    }
    .filter-btn {
      background: var(--ink3);
      border: 1px solid var(--border);
      color: var(--white);
      padding: 8px 16px;
      border-radius: 8px;
      font-size: 0.9rem;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .filter-btn:hover {
      background: rgba(123,94,255,0.2);
      border-color: var(--accent);
    }
    .filter-btn.active {
      background: var(--accent);
      border-color: var(--accent);
      color: var(--white);
    }

    .history-list {
      max-width: 760px; margin: 0 auto;
      display: flex; flex-direction: column; gap: 16px;
    }
    .history-loading {
      text-align: center;
      color: var(--muted);
      padding: 32px 16px;
      font-size: 0.95rem;
    }

    .history-item {
      background: var(--ink3);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 16px;
      transition: all 0.3s ease;
    }
    .history-item:hover {
      background: rgba(123,94,255,0.15);
      border-color: var(--accent);
    }

    .history-header {
      display: flex; justify-content: space-between; align-items: start;
      margin-bottom: 12px;
      gap: 12px;
    }
    .history-input {
      flex: 1;
      color: var(--white);
      font-size: 0.9rem;
      line-height: 1.5;
      word-break: break-word;
    }
    .history-badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 6px;
      font-size: 0.75rem;
      font-weight: 600;
      white-space: nowrap;
    }
    .history-badge.SCAM {
      background: rgba(255,45,45,0.2);
      color: #FF7070;
    }
    .history-badge.SUSPICIOUS {
      background: rgba(255,140,0,0.2);
      color: #FFB366;
    }
    .history-badge.SAFE {
      background: rgba(0,201,107,0.2);
      color: #5FD8A0;
    }

    .history-meta {
      display: flex; gap: 16px; font-size: 0.8rem;
      color: var(--muted);
      margin-bottom: 12px;
      flex-wrap: wrap;
    }
    .history-summary {
      color: var(--white);
      font-size: 0.85rem;
      margin-bottom: 12px;
      line-height: 1.4;
    }

    .history-votes {
      display: flex; gap: 12px;
      padding-top: 12px;
      border-top: 1px solid var(--border);
    }
    .vote-btn {
      flex: 1;
      padding: 8px 12px;
      border: 1px solid var(--border);
      background: transparent;
      color: var(--white);
      border-radius: 6px;
      font-size: 0.8rem;
      cursor: pointer;
      transition: all 0.2s ease;
      display: flex; align-items: center; justify-content: center;
      gap: 6px;
    }
    .vote-btn:hover {
      background: rgba(123,94,255,0.2);
      border-color: var(--accent);
    }
    .vote-btn.active {
      background: var(--accent);
      border-color: var(--accent);
      color: var(--white);
    }
    .vote-count {
      font-size: 0.75rem;
      color: var(--muted);
      font-weight: 600;
    }

    .history-pagination {
      text-align: center;
      margin-top: 24px;
    }
    .load-more-btn {
      background: var(--ink3);
      border: 1px solid var(--accent);
      color: var(--accent);
      padding: 10px 24px;
      border-radius: 8px;
      font-size: 0.9rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .load-more-btn:hover {
      background: var(--accent);
      color: var(--white);
    }
    .load-more-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    /* ── Footer ─────────────────────────────────────── */
    footer {
      border-top: 1px solid var(--border);
      text-align: center;
      padding: 24px;
      color: var(--muted);
      font-size: 0.78rem;
      position: relative; z-index: 5;
    }

    /* ── Responsive ─────────────────────────────────── */
    @media (max-width: 600px) {
      header { padding: 14px 16px; }
      .hero { padding: 48px 16px 32px; }
      .scanner-card { padding: 20px 16px; }
      .result-body { padding: 20px 16px; }
      .verdict-banner { flex-direction: column; text-align: center; padding: 20px; }
    }
  </style>
</head>
<body>

<!-- ── Header ──────────────────────────────────────────────── -->
<header>
  <div class="logo">
    <div class="logo-icon">🛡</div>
    Scam<span>Shield</span> MY
  </div>
  <span class="header-badge">Powered by Groq AI</span>
</header>

<!-- ── Hero ────────────────────────────────────────────────── -->
<section class="hero">
  <div class="hero-kicker">Scam Detection for Malaysia</div>
  <h1>Is this message<br>a <em>scam?</em></h1>
  <p class="hero-sub">
    Paste any suspicious SMS, WhatsApp message, or link. Our AI understands
    Bahasa Melayu, Manglish, and Malaysian banking context.
  </p>
  <div class="lang-pills">
    <span class="lang-pill">🇲🇾 Bahasa Melayu</span>
    <span class="lang-pill">💬 Manglish</span>
    <span class="lang-pill">🏦 Local Banking Context</span>
    <span class="lang-pill">📦 Parcel Scams</span>
    <span class="lang-pill">💸 Loan Scams</span>
  </div>
</section>

<!-- ── Stats Bar ────────────────────────────────────────────── -->
<div class="stats-bar" id="statsBar">
  <div class="stat-pill">
    <div class="stat-num purple" id="statTotal">—</div>
    <div class="stat-label">Scans Total</div>
  </div>
  <div class="stat-pill">
    <div class="stat-num red" id="statScam">—</div>
    <div class="stat-label">Scams Caught</div>
  </div>
  <div class="stat-pill">
    <div class="stat-num amber" id="statSuspicious">—</div>
    <div class="stat-label">Suspicious</div>
  </div>
  <div class="stat-pill">
    <div class="stat-num green" id="statSafe">—</div>
    <div class="stat-label">Safe</div>
  </div>
</div>

<!-- ── Scanner ──────────────────────────────────────────────── -->
<main class="scanner-wrap">
  <div class="scanner-card">

    <!-- Type tabs -->
    <div class="type-tabs" role="tablist">
      <button class="type-tab active" data-type="text" role="tab" aria-selected="true">
        💬 SMS / Chat
      </button>
      <button class="type-tab" data-type="url" role="tab" aria-selected="false">
        🔗 URL / Link
      </button>
      <button class="type-tab" data-type="phone" role="tab" aria-selected="false">
        📞 Phone No.
      </button>
      <button class="type-tab" data-type="qr" role="tab" aria-selected="false">
        📷 QR Code
      </button>
    </div>

    <!-- Input (text/url/phone) -->
    <div class="input-area" id="textInputArea">
      <textarea
        id="scanInput"
        class="scan-input"
        placeholder="Paste your suspicious message here…&#10;&#10;Contoh: Tahniah! Anda telah menang hadiah RM5,000. Klik link untuk tuntut hadiah anda sekarang..."
        maxlength="5000"
      ></textarea>
      <span class="char-count"><span id="charCount">0</span>/5000</span>
    </div>

    <!-- QR upload area (hidden until QR tab active) -->
    <div class="qr-upload-area" id="qrUploadArea" style="display:none;">
      <label for="qrFileInput" class="qr-dropzone" id="qrDropzone">
        <div class="qr-dropzone-inner" id="qrDropzoneInner">
          <div class="qr-icon">📷</div>
          <div class="qr-prompt-main">Drop a QR code image here</div>
          <div class="qr-prompt-sub">or <span class="qr-link">click to upload</span> · JPG, PNG, WebP up to 5 MB</div>
          <div class="qr-prompt-hint">Snap a photo of any QR before you scan it</div>
        </div>
        <div class="qr-preview-wrap" id="qrPreviewWrap" style="display:none;">
          <img id="qrPreviewImg" alt="QR preview">
          <div class="qr-preview-meta">
            <div class="qr-preview-name" id="qrPreviewName"></div>
            <button type="button" class="qr-clear-btn" id="qrClearBtn" aria-label="Remove image">✕ Remove</button>
          </div>
        </div>
        <input type="file" id="qrFileInput" accept="image/jpeg,image/png,image/webp,image/gif,image/bmp" hidden>
      </label>
      <div class="qr-decoded" id="qrDecodedBox" style="display:none;">
        <span class="qr-decoded-label">Decoded from QR:</span>
        <code id="qrDecodedText"></code>
      </div>
    </div>

    <!-- Example pills -->
    <div class="example-pills" id="examplePills">
      <button class="example-pill" data-example="Tahniah! Akaun anda telah menang RM10,000. Klik http://claimrm.xyz/my untuk tuntut dalam masa 24 jam atau akaun anda akan disekat.">🎰 Prize scam</button>
      <button class="example-pill" data-example="PDRM: Anda disyaki terlibat dalam kes jenayah pencucian wang. Bayar denda RM3,500 sekarang atau akan ditangkap. Hubungi 03-2112-9900 segera.">🚔 Macau scam</button>
      <button class="example-pill" data-example="Bungkusan anda ditahan di kastam. Cukai tertunggak RM89.50 perlu dibayar dalam 12 jam. Klik bit.ly/posmy-claim untuk bayar.">📦 Parcel scam</button>
      <button class="example-pill" data-example="Loan peribadi lulus 5 minit! No blacklist boleh apply. Faedah rendah 0.5%. Whatsapp je terus: 011-2233445. Jangan bagitau sesiapa dulu.">💳 Loan scam</button>
      <button class="example-pill" data-example="Hi, this is your Maybank2u security team. Your account has been compromised. Please verify your TAC at: http://maybank-verify.top/secure">🏦 Banking phish</button>
    </div>

    <!-- Submit -->
    <button class="scan-btn" id="scanBtn">
      🔍 &nbsp; Analyze Now
    </button>

    <!-- Loading -->
    <div class="loading-wrap" id="loadingWrap">
      <div class="spinner-ring"></div>
      <ul class="loading-steps" id="loadingSteps">
        <li><span class="step-dot" id="step1"></span> Scanning local pattern database…</li>
        <li><span class="step-dot" id="step2"></span> Detecting language (BM / Manglish / EN)…</li>
        <li><span class="step-dot" id="step3"></span> Running AI deep analysis…</li>
        <li><span class="step-dot" id="step4"></span> Generating verdict…</li>
      </ul>
    </div>

    <!-- Result -->
    <div class="result-panel" id="resultPanel">

      <!-- Verdict banner -->
      <div class="verdict-banner" id="verdictBanner">
        <div class="verdict-icon" id="verdictIcon"></div>
        <div class="verdict-text">
          <h2 id="verdictLabel"></h2>
          <div class="verdict-sub" id="verdictSub"></div>
          <div class="confidence-row">
            <span class="conf-label">Confidence</span>
            <div class="conf-bar-track">
              <div class="conf-bar-fill" id="confBar" style="width:0%"></div>
            </div>
            <span class="conf-label" id="confPct"></span>
            <div class="risk-gauge-wrap">
              <span class="conf-label">Risk</span>
              <span class="risk-num" id="riskNum"></span>
              <span class="conf-label">/100</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Body -->
      <div class="result-body">

        <!-- Scam type -->
        <div class="result-section" id="scamTypeSec" style="display:none">
          <h3>Scam Category</h3>
          <span class="scam-type-badge" id="scamTypeBadge"></span>
        </div>

        <!-- Summary -->
        <div class="result-section">
          <h3>Analysis</h3>
          <p class="summary-text" id="summaryEn"></p>
          <p class="summary-bm" id="summaryBm"></p>
        </div>

        <!-- Red flags -->
        <div class="result-section" id="flagsSec" style="display:none">
          <h3>🚩 Red Flags Detected</h3>
          <div class="flags-list" id="flagsList"></div>
        </div>

        <!-- Safe indicators -->
        <div class="result-section" id="safeIndSec" style="display:none">
          <h3>✅ Safe Indicators</h3>
          <div class="safe-list" id="safeList"></div>
        </div>

        <!-- Recommended action -->
        <div class="action-box">
          <p><strong>What to do</strong><span id="actionText"></span></p>
        </div>

        <!-- Feedback -->
        <div class="feedback-row">
          <span>Was this analysis correct?</span>
          <button class="fb-btn" id="fbCorrect">👍 Yes</button>
          <button class="fb-btn" id="fbWrong">👎 No</button>
          <span class="fb-thanks" id="fbThanks">Thanks for the feedback!</span>
        </div>

      </div>
    </div>

  </div>
</main>

<!-- ── Scam Types Info ───────────────────────────────────────── -->
<section class="info-section">
  <h2>Common Malaysian Scam Types We Detect</h2>
  <div class="scam-types">
    <div class="scam-card"><div class="scam-card-title">🚔 Macau Scam</div><div class="scam-card-desc">Impersonates PDRM, BNM, LHDN with threats of arrest or frozen accounts</div></div>
    <div class="scam-card"><div class="scam-card-title">💳 Loan Scam</div><div class="scam-card-desc">Fake fast-approval loans targeting blacklisted borrowers with upfront fees</div></div>
    <div class="scam-card"><div class="scam-card-title">📦 Parcel Scam</div><div class="scam-card-desc">Fake Pos Malaysia / J&T customs tax demands via link</div></div>
    <div class="scam-card"><div class="scam-card-title">🏦 Banking Phishing</div><div class="scam-card-desc">Fake Maybank, CIMB, RHB login pages harvesting OTPs</div></div>
    <div class="scam-card"><div class="scam-card-title">🎰 Prize Scam</div><div class="scam-card-desc">Fake Shopee/Lazada winnings, TNB rebates, DBKL rewards</div></div>
    <div class="scam-card"><div class="scam-card-title">📈 Investment Scam</div><div class="scam-card-desc">Fake forex/crypto/MLM with guaranteed "pulangan tinggi"</div></div>
    <div class="scam-card"><div class="scam-card-title">❤️ Love Scam</div><div class="scam-card-desc">Romance leading to emergency money requests</div></div>
    <div class="scam-card"><div class="scam-card-title">📱 Remote Access</div><div class="scam-card-desc">Requests to install AnyDesk, TeamViewer or APK files</div></div>
  </div>
</section>

<!-- ── Community History & Voting ────────────────────────────── -->
<section class="community-section">
  <h2>Community Scam History & Voting</h2>
  <p class="section-subtitle">Help the community by viewing reported scams and voting to confirm or dispute verdicts.</p>

  <div class="ranking-panel">
    <div class="ranking-title">Top Community Vote Ranking</div>
    <div class="ranking-list" id="rankingList">
      <div class="history-loading">Loading ranking...</div>
    </div>
  </div>
  
  <div class="history-controls">
    <button class="filter-btn active" data-filter="">All Scams</button>
    <button class="filter-btn" data-filter="SCAM">🚨 Confirmed Scams</button>
    <button class="filter-btn" data-filter="SUSPICIOUS">⚠️ Suspicious</button>
    <button class="filter-btn" data-filter="SAFE">✅ Safe</button>
  </div>

  <div class="history-list" id="historyList">
    <div class="history-loading">Loading community history...</div>
  </div>

  <div class="history-pagination">
    <button class="load-more-btn" id="loadMoreBtn">Load More</button>
  </div>
</section>

<footer>
  <p>ScamShield MY &mdash; Protecting Malaysians from online scams &bull; Not a substitute for official PDRM / BNM reporting</p>
  <p style="margin-top:6px">If you've been scammed, call <strong>997</strong> (BNMTELELINK) or <strong>03-2272 0022</strong> (PDRM)</p>
</footer>

<script>
// ── State ──────────────────────────────────────────────────────
let currentScanId = null;
let currentType   = 'text';
let selectedQrFile = null;

// ── Type tabs ──────────────────────────────────────────────────
document.querySelectorAll('.type-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.type-tab').forEach(t => {
      t.classList.remove('active');
      t.setAttribute('aria-selected', 'false');
    });
    tab.classList.add('active');
    tab.setAttribute('aria-selected', 'true');
    currentType = tab.dataset.type;

    const input = document.getElementById('scanInput');
    const phMap = {
      text:  'Paste your suspicious SMS or WhatsApp message here…',
      url:   'Paste the suspicious URL or link here…',
      phone: 'Enter the suspicious phone number (e.g. +60112233445)…',
    };
    input.placeholder = phMap[currentType] || phMap.text;

    // Toggle text vs QR upload areas
    const isQr = currentType === 'qr';
    document.getElementById('textInputArea').style.display = isQr ? 'none' : 'block';
    document.getElementById('qrUploadArea').style.display  = isQr ? 'flex' : 'none';

    // Examples only relevant for text input
    document.getElementById('examplePills').style.display =
      currentType === 'text' ? 'flex' : 'none';

    // Update scan button label
    const btn = document.getElementById('scanBtn');
    btn.innerHTML = isQr ? '🔍 &nbsp; Analyze QR Code' : '🔍 &nbsp; Analyze Now';
  });
});

// ── QR upload handling ─────────────────────────────────────────
const qrDropzone   = document.getElementById('qrDropzone');
const qrFileInput  = document.getElementById('qrFileInput');
const qrPreviewImg = document.getElementById('qrPreviewImg');
const qrPreviewWrap = document.getElementById('qrPreviewWrap');
const qrDropzoneInner = document.getElementById('qrDropzoneInner');
const qrPreviewName = document.getElementById('qrPreviewName');
const qrClearBtn    = document.getElementById('qrClearBtn');

function setQrFile(file) {
  if (!file) {
    selectedQrFile = null;
    qrPreviewWrap.style.display = 'none';
    qrDropzoneInner.style.display = 'flex';
    qrFileInput.value = '';
    document.getElementById('qrDecodedBox').style.display = 'none';
    return;
  }
  if (!file.type.startsWith('image/')) {
    alert('Please upload an image file (JPG, PNG, WebP, etc).');
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    alert('Image too large. Max 5 MB.');
    return;
  }
  selectedQrFile = file;
  qrPreviewName.textContent = file.name + ' · ' + (file.size / 1024).toFixed(0) + ' KB';

  const reader = new FileReader();
  reader.onload = e => {
    qrPreviewImg.src = e.target.result;
    qrDropzoneInner.style.display = 'none';
    qrPreviewWrap.style.display = 'flex';
  };
  reader.readAsDataURL(file);
}

qrFileInput.addEventListener('change', e => {
  if (e.target.files && e.target.files[0]) setQrFile(e.target.files[0]);
});

qrClearBtn.addEventListener('click', e => {
  e.preventDefault();
  e.stopPropagation();
  setQrFile(null);
});

['dragenter', 'dragover'].forEach(ev => {
  qrDropzone.addEventListener(ev, e => {
    e.preventDefault();
    e.stopPropagation();
    qrDropzone.classList.add('drag-over');
  });
});
['dragleave', 'drop'].forEach(ev => {
  qrDropzone.addEventListener(ev, e => {
    e.preventDefault();
    e.stopPropagation();
    qrDropzone.classList.remove('drag-over');
  });
});
qrDropzone.addEventListener('drop', e => {
  const file = e.dataTransfer.files && e.dataTransfer.files[0];
  if (file) setQrFile(file);
});

// Paste a QR screenshot directly (Cmd/Ctrl+V on the page)
window.addEventListener('paste', e => {
  if (currentType !== 'qr') return;
  const items = e.clipboardData?.items || [];
  for (const item of items) {
    if (item.type.startsWith('image/')) {
      const file = item.getAsFile();
      if (file) setQrFile(file);
      break;
    }
  }
});


// ── Example pills ──────────────────────────────────────────────
document.querySelectorAll('.example-pill').forEach(pill => {
  pill.addEventListener('click', () => {
    document.getElementById('scanInput').value = pill.dataset.example;
    updateCharCount();
  });
});

// ── Char counter ───────────────────────────────────────────────
const scanInput = document.getElementById('scanInput');
function updateCharCount() {
  document.getElementById('charCount').textContent = scanInput.value.length;
}
scanInput.addEventListener('input', updateCharCount);

// ── Scan button ────────────────────────────────────────────────
document.getElementById('scanBtn').addEventListener('click', runScan);
scanInput.addEventListener('keydown', e => {
  if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) runScan();
});


const JSQR_CDN_URL = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
let jsQrLoadPromise = null;

function loadJsQrLibrary() {
  if (window.jsQR) return Promise.resolve(true);
  if (jsQrLoadPromise) return jsQrLoadPromise;

  jsQrLoadPromise = new Promise(resolve => {
    const script = document.createElement('script');
    script.src = JSQR_CDN_URL;
    script.async = true;
    script.onload = () => resolve(!!window.jsQR);
    script.onerror = () => resolve(false);
    document.head.appendChild(script);
  });

  return jsQrLoadPromise;
}

function canvasImageDataFromFile(file, scale = 1, mode = 'normal') {
  return new Promise((resolve, reject) => {
    const img = new Image();
    const objectUrl = URL.createObjectURL(file);

    img.onload = () => {
      try {
        const canvas = document.createElement('canvas');
        const maxSide = 1800;
        const baseScale = Math.min(1, maxSide / Math.max(img.naturalWidth || img.width, img.naturalHeight || img.height));
        canvas.width = Math.max(1, Math.round((img.naturalWidth || img.width) * baseScale * scale));
        canvas.height = Math.max(1, Math.round((img.naturalHeight || img.height) * baseScale * scale));

        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.imageSmoothingEnabled = false;
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const data = imageData.data;

        if (mode !== 'normal') {
          for (let i = 0; i < data.length; i += 4) {
            const gray = Math.round(data[i] * 0.299 + data[i + 1] * 0.587 + data[i + 2] * 0.114);
            let value = gray;
            if (mode === 'high-contrast') value = gray > 145 ? 255 : 0;
            if (mode === 'inverted') value = 255 - gray;
            if (mode === 'inverted-contrast') value = gray > 145 ? 0 : 255;
            data[i] = data[i + 1] = data[i + 2] = value;
          }
        }

        URL.revokeObjectURL(objectUrl);
        resolve(imageData);
      } catch (err) {
        URL.revokeObjectURL(objectUrl);
        reject(err);
      }
    };

    img.onerror = () => {
      URL.revokeObjectURL(objectUrl);
      reject(new Error('Could not load image for browser QR decoding.'));
    };

    img.src = objectUrl;
  });
}

async function decodeQrWithJsQr(file) {
  const loaded = await loadJsQrLibrary();
  if (!loaded || !window.jsQR) return '';

  const attempts = [
    [1, 'normal'],
    [2, 'normal'],
    [1, 'high-contrast'],
    [2, 'high-contrast'],
    [1, 'inverted'],
    [1, 'inverted-contrast'],
  ];

  for (const [scale, mode] of attempts) {
    try {
      const imageData = await canvasImageDataFromFile(file, scale, mode);
      const result = window.jsQR(imageData.data, imageData.width, imageData.height, {
        inversionAttempts: 'attemptBoth',
      });
      if (result && result.data && result.data.trim()) {
        return result.data.trim();
      }
    } catch (err) {
      console.warn('jsQR attempt failed:', mode, scale, err);
    }
  }

  return '';
}

async function decodeQrInBrowser(file) {
  // First try the native browser detector, then fall back to jsQR loaded from CDN.
  // The jsQR fallback is important on desktop browsers/environments where
  // BarcodeDetector is missing or cannot read a cropped/low-contrast QR image.
  if ('BarcodeDetector' in window) {
    let detector;
    let bitmap = null;
    try {
      detector = new BarcodeDetector({ formats: ['qr_code'] });
      bitmap = await createImageBitmap(file);
      const barcodes = await detector.detect(bitmap);
      const qr = barcodes.find(code => code.rawValue);
      if (qr && qr.rawValue && qr.rawValue.trim()) return qr.rawValue.trim();
    } catch (err) {
      console.warn('Native browser QR decode failed; trying jsQR fallback.', err);
    } finally {
      if (bitmap && typeof bitmap.close === 'function') bitmap.close();
    }
  }

  return await decodeQrWithJsQr(file);
}

async function runScan() {
  // Branch: QR mode submits multipart, others submit JSON
  if (currentType === 'qr') {
    return runScanQr();
  }

  const input = scanInput.value.trim();
  if (!input || input.length < 5) {
    alert('Please paste a message, URL, or phone number to analyse.');
    return;
  }

  // Hide previous result
  document.getElementById('resultPanel').classList.remove('show');
  document.getElementById('scanBtn').disabled = true;

  // Show loading
  const loading = document.getElementById('loadingWrap');
  loading.classList.add('show');
  animateSteps();

  try {
    const res = await fetch('api/scan.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ input, type: currentType }),
    });

    const responseText = await res.text();
    if (!responseText.trim()) {
      throw new Error('Empty response from server. Check api/scan.php.');
    }

    let data;
    try {
      data = JSON.parse(responseText);
    } catch (parseErr) {
      console.error('Raw api/scan.php response:', responseText);
      throw new Error('Invalid JSON response from server. Check console for raw response.');
    }

    if (!res.ok || !data.success) {
      throw new Error(data.error || 'Analysis failed');
    }

    currentScanId = data.scan_id;
    renderResult(data.result);

  } catch (err) {
    alert('Error: ' + err.message);
  } finally {
    loading.classList.remove('show');
    document.getElementById('scanBtn').disabled = false;
    resetSteps();
  }
}

async function runScanQr() {
  if (!selectedQrFile) {
    alert('Please upload a QR code image first.');
    return;
  }

  document.getElementById('resultPanel').classList.remove('show');
  document.getElementById('scanBtn').disabled = true;

  // Repurpose loading step labels for QR pipeline
  const labels = [
    'Decoding QR code…',
    'Analysing destination URL…',
    'Checking against scam patterns…',
    'Generating verdict…',
  ];
  document.querySelectorAll('#loadingSteps li').forEach((li, i) => {
    li.childNodes[1].textContent = ' ' + labels[i];
  });

  const loading = document.getElementById('loadingWrap');
  loading.classList.add('show');
  animateSteps();

  try {
    const formData = new FormData();
    formData.append('qr_image', selectedQrFile);

    const browserDecoded = await decodeQrInBrowser(selectedQrFile);
    if (browserDecoded) {
      formData.append('decoded_payload', browserDecoded);
    }

    const res = await fetch('api/scan_qr.php', {
      method: 'POST',
      body: formData,
    });

    const responseText = await res.text();
    if (!responseText.trim()) {
      throw new Error('Empty response from server. Check api/scan_qr.php.');
    }

    let data;
    try {
      data = JSON.parse(responseText);
    } catch (parseErr) {
      console.error('Raw api/scan_qr.php response:', responseText);
      throw new Error('Invalid JSON response. Check console.');
    }

    if (!res.ok || !data.success) {
      if ((data.error || '').includes('Could not decode QR code')) {
        throw new Error(data.error + ' Browser fallback decoding also failed. Please crop the QR so it fills most of the image, or install zbarimg on the server.');
      }
      throw new Error(data.error || 'QR analysis failed');
    }

    // Show what the QR decoded to
    if (data.decoded) {
      const box = document.getElementById('qrDecodedBox');
      document.getElementById('qrDecodedText').textContent = data.decoded;
      box.style.display = 'flex';
    }

    currentScanId = data.scan_id;
    renderResult(data.result);

  } catch (err) {
    alert('Error: ' + err.message);
  } finally {
    loading.classList.remove('show');
    document.getElementById('scanBtn').disabled = false;
    resetSteps();
    // Restore original step labels
    const originalLabels = [
      'Scanning local pattern database…',
      'Detecting language (BM / Manglish / EN)…',
      'Running AI deep analysis…',
      'Generating verdict…',
    ];
    document.querySelectorAll('#loadingSteps li').forEach((li, i) => {
      li.childNodes[1].textContent = ' ' + originalLabels[i];
    });
  }
}


// ── Step animation ─────────────────────────────────────────────
let stepTimer;
function animateSteps() {
  const dots = ['step1','step2','step3','step4'];
  let i = 0;
  dots.forEach(id => document.getElementById(id).className = 'step-dot');
  stepTimer = setInterval(() => {
    if (i > 0) document.getElementById(dots[i-1]).className = 'step-dot done';
    if (i < dots.length) {
      document.getElementById(dots[i]).className = 'step-dot active';
      i++;
    } else {
      clearInterval(stepTimer);
    }
  }, 650);
}
function resetSteps() {
  clearInterval(stepTimer);
  ['step1','step2','step3','step4'].forEach(id =>
    document.getElementById(id).className = 'step-dot'
  );
}

// ── Render result ──────────────────────────────────────────────
function renderResult(r) {
  const verdict = r.verdict || 'SUSPICIOUS';

  const iconMap  = { SCAM: '🚨', SUSPICIOUS: '⚠️', SAFE: '✅' };
  const labelMap = { SCAM: 'SCAM DETECTED', SUSPICIOUS: 'SUSPICIOUS', SAFE: 'LIKELY SAFE' };
  const subMap   = {
    SCAM:       'This message shows strong indicators of a scam. Do NOT engage.',
    SUSPICIOUS: 'This message has some suspicious elements. Exercise caution.',
    SAFE:       'No significant scam indicators detected.',
  };

  // Banner
  const banner = document.getElementById('verdictBanner');
  banner.className = 'verdict-banner ' + verdict;
  document.getElementById('verdictIcon').textContent  = iconMap[verdict];
  const vLabel = document.getElementById('verdictLabel');
  vLabel.textContent  = labelMap[verdict];
  vLabel.className    = verdict;
  document.getElementById('verdictSub').textContent   = subMap[verdict];

  // Confidence + risk
  const conf = r.confidence ?? 50;
  const risk = r.risk_score ?? 50;
  document.getElementById('confBar').style.width = conf + '%';
  document.getElementById('confPct').textContent  = conf + '%';
  document.getElementById('riskNum').textContent  = risk;

  // Scam type
  const scamTypeSec = document.getElementById('scamTypeSec');
  if (r.scam_type) {
    scamTypeSec.style.display = 'block';
    document.getElementById('scamTypeBadge').textContent =
      r.scam_type.replace(/_/g, ' ');
  } else {
    scamTypeSec.style.display = 'none';
  }

  // Summaries
  document.getElementById('summaryEn').textContent = r.summary || '';
  document.getElementById('summaryBm').textContent = r.summary_bm
    ? '🇲🇾 ' + r.summary_bm : '';

  // Red flags
  const flagsList = document.getElementById('flagsList');
  const flagsSec  = document.getElementById('flagsSec');
  flagsList.innerHTML = '';
  if (r.red_flags && r.red_flags.length > 0) {
    flagsSec.style.display = 'block';
    r.red_flags.forEach(f => {
      const sev = f.severity || 'medium';
      const el = document.createElement('div');
      el.className = 'flag-item';
      el.innerHTML = `<span class="flag-sev ${sev}">${sev}</span>
                      <span class="flag-text">${escapeHtml(f.flag)}</span>`;
      flagsList.appendChild(el);
    });
  } else {
    flagsSec.style.display = 'none';
  }

  // Safe indicators
  const safeList = document.getElementById('safeList');
  const safeIndSec = document.getElementById('safeIndSec');
  safeList.innerHTML = '';
  if (r.safe_indicators && r.safe_indicators.length > 0) {
    safeIndSec.style.display = 'block';
    r.safe_indicators.forEach(s => {
      const el = document.createElement('div');
      el.className = 'safe-item';
      el.textContent = s;
      safeList.appendChild(el);
    });
  } else {
    safeIndSec.style.display = 'none';
  }

  // Action
  document.getElementById('actionText').textContent =
    r.recommended_action || 'When in doubt, do not engage.';

  // Reset feedback
  document.getElementById('fbCorrect').classList.remove('selected');
  document.getElementById('fbWrong').classList.remove('selected');
  document.getElementById('fbThanks').classList.remove('show');

  // Show panel
  document.getElementById('resultPanel').classList.add('show');
  document.getElementById('resultPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// ── Feedback ───────────────────────────────────────────────────
async function sendFeedback(type) {
  if (!currentScanId) return;
  document.getElementById('fbCorrect').classList.remove('selected');
  document.getElementById('fbWrong').classList.remove('selected');
  document.getElementById('fb' + (type === 'correct' ? 'Correct' : 'Wrong'))
    .classList.add('selected');

  try {
    await fetch('api/feedback.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ scan_id: currentScanId, feedback_type: type }),
    });
  } catch (_) {}
  document.getElementById('fbThanks').classList.add('show');
}

document.getElementById('fbCorrect').addEventListener('click', () => sendFeedback('correct'));
document.getElementById('fbWrong').addEventListener('click',   () => sendFeedback('wrong_verdict'));

// ── Stats ──────────────────────────────────────────────────────
async function loadStats() {
  try {
    const res  = await fetch('api/stats.php');
    const data = await res.json();
    const t    = data.totals || {};
    document.getElementById('statTotal').textContent      = fmt(t.total_scans ?? 0);
    document.getElementById('statScam').textContent       = fmt(t.total_scam  ?? 0);
    document.getElementById('statSuspicious').textContent = fmt(t.total_suspicious ?? 0);
    document.getElementById('statSafe').textContent       = fmt(t.total_safe  ?? 0);
  } catch (_) {}
}
function fmt(n) { return n >= 1000 ? (n/1000).toFixed(1)+'k' : n; }
loadStats();

// ── Utils ──────────────────────────────────────────────────────
function escapeHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// ── Community History & Voting ──────────────────────────────────
let historyOffset = 0;
let currentHistoryFilter = '';
let historyLoading = false;

// Load initial history
document.addEventListener('DOMContentLoaded', () => {
  loadCommunityRanking();
  loadCommunityHistory();
  setupHistoryFilters();
});

function setupHistoryFilters() {
  document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      currentHistoryFilter = btn.dataset.filter;
      historyOffset = 0;
      document.getElementById('historyList').innerHTML = '<div class="history-loading">Loading community history...</div>';
      loadCommunityHistory();
    });
  });

  document.getElementById('loadMoreBtn').addEventListener('click', () => {
    loadCommunityHistory(true);
  });
}

async function loadCommunityRanking() {
  const rankingList = document.getElementById('rankingList');

  try {
    const url = new URL('api/history.php', window.location.href);
    url.searchParams.set('limit', '5');
    url.searchParams.set('offset', '0');
    url.searchParams.set('sort', 'top_votes');

    const res = await fetch(url.toString());
    const data = await res.json();

    if (!data.success) {
      throw new Error(data.error || 'Failed to load ranking');
    }

    if (data.data.length === 0) {
      rankingList.innerHTML = '<div class="history-loading">No community votes yet.</div>';
      return;
    }

    rankingList.innerHTML = '';
    data.data.forEach((item, index) => {
      rankingList.appendChild(createRankingItem(item, index + 1));
    });
  } catch (err) {
    console.error('Ranking load error:', err);
    rankingList.innerHTML = '<div class="history-loading">Error loading vote ranking.</div>';
  }
}

function createRankingItem(item, rank) {
  const container = document.createElement('div');
  container.className = 'ranking-item';

  const typeLabel = {
    text: 'Message',
    url: 'URL',
    phone: 'Phone',
    qr: 'QR Code'
  }[item.type] || 'Unknown';

  const totalVotes = item.votes.scam + item.votes.suspicious + item.votes.safe;
  const inputPreview = item.input.length > 90 ? item.input.substring(0, 87) + '...' : item.input;

  container.innerHTML = `
    <div class="ranking-num">#${rank}</div>
    <div class="ranking-main">
      <div class="ranking-input">${escapeHtml(inputPreview)}</div>
      <div class="ranking-meta">${typeLabel} · ${item.verdict} · Scam ${item.votes.scam} / Suspicious ${item.votes.suspicious} / Safe ${item.votes.safe}</div>
    </div>
    <div class="ranking-score"><strong>${totalVotes}</strong>votes</div>
  `;

  return container;
}

async function loadCommunityHistory(append = false) {
  if (historyLoading) return;
  historyLoading = true;

  try {
    const url = new URL('api/history.php', window.location.href);
    url.searchParams.set('limit', '15');
    url.searchParams.set('offset', historyOffset);
    if (currentHistoryFilter) {
      url.searchParams.set('verdict', currentHistoryFilter);
    }

    const res = await fetch(url.toString());
    const data = await res.json();

    if (!data.success) {
      throw new Error(data.error || 'Failed to load history');
    }

    const historyList = document.getElementById('historyList');

    if (!append) {
      historyList.innerHTML = '';
    }

    if (data.data.length === 0) {
      if (!append || historyOffset === 0) {
        historyList.innerHTML = '<div class="history-loading">No scam history found yet.</div>';
      }
      document.getElementById('loadMoreBtn').style.display = 'none';
      historyLoading = false;
      return;
    }

    data.data.forEach(item => {
      const historyItem = createHistoryItem(item);
      historyList.appendChild(historyItem);
    });

    historyOffset += data.count;
    document.getElementById('loadMoreBtn').style.display = data.count < 15 ? 'none' : 'block';

  } catch (err) {
    console.error('History load error:', err);
    document.getElementById('historyList').innerHTML = '<div class="history-loading">Error loading history. Please try again.</div>';
  } finally {
    historyLoading = false;
  }
}

function createHistoryItem(item) {
  const container = document.createElement('div');
  container.className = 'history-item';

  const verdictIcon = {
    'SCAM': '🚨',
    'SUSPICIOUS': '⚠️',
    'SAFE': '✅'
  }[item.verdict] || '❓';

  const createdDate = new Date(item.created_at);
  const timeAgo = getTimeAgo(createdDate);

  const totalVotes = item.votes.scam + item.votes.suspicious + item.votes.safe;
  const confidence = Math.round((item.confidence || 0) / 10) * 10;
  const typeLabel = {
    text: 'Message',
    url: 'URL',
    phone: 'Phone',
    qr: 'QR Code'
  }[item.type] || 'Unknown';

  const inputPreview = item.input.length > 100 ? item.input.substring(0, 97) + '...' : item.input;

  container.innerHTML = `
    <div class="history-header">
      <div class="history-input">${escapeHtml(inputPreview)}</div>
      <span class="history-badge ${item.verdict}">${verdictIcon} ${item.verdict}</span>
    </div>

    <div class="history-meta">
      <span>Type: <strong>${typeLabel}</strong></span>
      <span>Confidence: <strong>${confidence}%</strong></span>
      <span>Risk: <strong>${item.risk_score || 0}/100</strong></span>
      <span>Votes: <strong>${totalVotes}</strong></span>
      <span>${timeAgo}</span>
    </div>

    ${item.summary ? `<div class="history-summary">${escapeHtml(item.summary.substring(0, 120))}</div>` : ''}

    <div class="history-votes">
      <button class="vote-btn ${item.user_vote === 'scam' ? 'active' : ''}" data-scan-id="${item.id}" data-vote="scam">
        🚨 Scam <span class="vote-count">${item.votes.scam}</span>
      </button>
      <button class="vote-btn ${item.user_vote === 'suspicious' ? 'active' : ''}" data-scan-id="${item.id}" data-vote="suspicious">
        ⚠️ Suspicious <span class="vote-count">${item.votes.suspicious}</span>
      </button>
      <button class="vote-btn ${item.user_vote === 'safe' ? 'active' : ''}" data-scan-id="${item.id}" data-vote="safe">
        ✅ Safe <span class="vote-count">${item.votes.safe}</span>
      </button>
    </div>
  `;

  // Attach vote handlers
  container.querySelectorAll('.vote-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const scanId = parseInt(btn.dataset.scanId);
      const voteType = btn.dataset.vote;
      await submitVote(scanId, voteType, btn);
    });
  });

  return container;
}

function getTimeAgo(date) {
  const now = new Date();
  const seconds = Math.floor((now - date) / 1000);
  const minutes = Math.floor(seconds / 60);
  const hours = Math.floor(minutes / 60);
  const days = Math.floor(hours / 24);

  if (seconds < 60) return 'Just now';
  if (minutes < 60) return minutes + (minutes === 1 ? ' minute' : ' minutes') + ' ago';
  if (hours < 24) return hours + (hours === 1 ? ' hour' : ' hours') + ' ago';
  if (days < 7) return days + (days === 1 ? ' day' : ' days') + ' ago';

  return date.toLocaleDateString('en-MY');
}

async function submitVote(scanId, voteType, buttonElement) {
  try {
    const res = await fetch('api/history.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ scan_id: scanId, vote_type: voteType }),
    });

    const data = await res.json();

    if (!data.success) {
      throw new Error(data.error || 'Vote failed');
    }

    // Update button states in the card
    const card = buttonElement.closest('.history-item');
    card.querySelectorAll('.vote-btn').forEach(btn => {
      btn.classList.remove('active');
    });
    buttonElement.classList.add('active');

    // Update vote counts
    buttonElement.querySelector('.vote-count').textContent = data.votes[voteType];

    // Update sibling buttons with new counts
    const voteButtons = {
      scam: card.querySelectorAll('[data-vote="scam"] .vote-count')[0],
      suspicious: card.querySelectorAll('[data-vote="suspicious"] .vote-count')[0],
      safe: card.querySelectorAll('[data-vote="safe"] .vote-count')[0],
    };

    voteButtons.scam.textContent = data.votes.scam;
    voteButtons.suspicious.textContent = data.votes.suspicious;
    voteButtons.safe.textContent = data.votes.safe;
    loadCommunityRanking();

  } catch (err) {
    console.error('Vote error:', err);
    alert('Unable to record vote. Please try again.');
  }
}

</script>
</body>
</html>
