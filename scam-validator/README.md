# 🛡 ScamShield MY — Malaysian Scam Detector

A full-stack PHP + MySQL scam detection system powered by Groq AI, purpose-built for the Malaysian context. Understands **Bahasa Melayu**, **Manglish**, and local banking/scam patterns.

---

## 📁 Project Structure

```
scam-validator/
├── index.php                  ← Main public-facing app
├── .htaccess                  ← Apache security rules
├── .env.example               ← Environment config template
├── database.sql               ← Full DB schema + seed data
│
├── config/
│   └── database.php           ← DB + API constants
│
├── includes/
│   ├── Database.php           ← PDO wrapper (singleton)
│   ├── PatternScanner.php     ← Local keyword/regex pre-scanner
│   └── AiAnalyzer.php         ← Groq API integration
│
├── api/
│   ├── scan.php               ← POST /api/scan.php
│   ├── feedback.php           ← POST /api/feedback.php
│   └── stats.php              ← GET  /api/stats.php
│
└── admin/
    ├── index.php              ← Admin dashboard (scan history)
    └── patterns.php           ← Pattern management CRUD
```

---

## ⚙️ Requirements

| Requirement     | Version    |
|-----------------|------------|
| PHP             | 8.1+       |
| MySQL           | 8.0+       |
| Apache / Nginx  | any        |
| PHP extensions  | pdo_mysql, mbstring, curl or allow_url_fopen |
| Groq API        | Key needed |

---

## 🚀 Setup

### 1. Database

```bash
mysql -u root -p < database.sql
```

This creates the `scamshield_my` database and seeds 40+ Malaysian scam patterns.

### 2. Environment

```bash
cp .env.example .env
# Edit .env with your DB credentials and Groq API key
```

Load the `.env` in your server config or add to Apache VirtualHost:

```apache
SetEnv DB_HOST     localhost
SetEnv DB_NAME     scamshield_my
SetEnv DB_USER     scamuser
SetEnv DB_PASS     yourpassword
SetEnv GROQ_API_KEY    your-groq-api-key
SetEnv GROQ_MODEL      llama-3.1-8b-instant
SetEnv ADMIN_USER  admin
SetEnv ADMIN_PASS  strongpassword
```

Or via php-fpm pool in `www.conf`:
```ini
env[DB_HOST] = localhost
env[GROQ_API_KEY] = your-groq-api-key
env[GROQ_MODEL] = llama-3.1-8b-instant
```

### 3. Web server

**Apache** — point DocumentRoot to the project folder. `.htaccess` handles security headers and disables directory listing.

**Nginx** example:
```nginx
server {
    root /var/www/scam-validator;
    index index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Block direct access to internal directories
    location ~* ^/(config|includes)/ { deny all; }
}
```

---

## 🔍 How It Works

### Two-stage analysis pipeline

```
User Input
    │
    ▼
┌─────────────────────────────┐
│  Stage 1: PatternScanner    │  ← Instant, no API cost
│  • 40+ keyword patterns     │
│  • Regex URL patterns       │
│  • Phone prefix checks      │
│  • Language detection       │
│  → Local risk score (0-100) │
└──────────────┬──────────────┘
               │
               ▼
┌─────────────────────────────┐
│  Stage 2: Groq AI           │  ← Deep contextual analysis
│  • Full BM/Manglish context │
│  • Malaysian scam taxonomy  │
│  • Structured JSON verdict  │
│  • Bilingual summary        │
└──────────────┬──────────────┘
               │
               ▼
         ┌───────────┐
         │  MySQL DB │  ← Persisted for admin review
         └───────────┘
```

### Verdict levels

| Verdict     | Meaning                                      |
|-------------|----------------------------------------------|
| 🚨 SCAM     | Strong evidence — do NOT engage              |
| ⚠ SUSPICIOUS | Some red flags — exercise caution            |
| ✅ SAFE     | No significant indicators found              |

---

## 🇲🇾 Malaysian Scam Types Covered

| Type             | Description                                               |
|------------------|-----------------------------------------------------------|
| Macau Scam       | Impersonates PDRM, BNM, LHDN with arrest/freeze threats  |
| Loan Scam        | Fake fast loans targeting blacklisted borrowers           |
| Parcel Scam      | Fake Pos Malaysia customs tax demands                     |
| Banking Phishing | Fake Maybank2u, CIMB, RHB credential harvesting          |
| Prize Scam       | Fake Shopee/Lazada/TNB winnings                          |
| Investment Scam  | Fake forex/crypto with guaranteed returns                 |
| Love Scam        | Romance + emergency money requests                        |
| Remote Access    | AnyDesk/TeamViewer/APK installation requests             |

---

## 🔌 API Reference

### `POST /api/scan.php`

**Request:**
```json
{
  "input": "Tahniah! Akaun anda menang RM10,000...",
  "type": "text"
}
```
`type`: `"text"` | `"url"` | `"phone"`

**Response:**
```json
{
  "success": true,
  "scan_id": 42,
  "result": {
    "verdict": "SCAM",
    "confidence": 95,
    "risk_score": 88,
    "scam_type": "prize_scam",
    "language_detected": "bahasa_melayu",
    "summary": "This is a classic prize scam...",
    "summary_bm": "Ini adalah penipuan hadiah klasik...",
    "red_flags": [
      { "flag": "Urgency deadline with account freeze threat", "severity": "critical" }
    ],
    "safe_indicators": [],
    "recommended_action": "Do not click any links. Block and report this number."
  },
  "local_flags": [...]
}
```

### `POST /api/feedback.php`
```json
{ "scan_id": 42, "feedback_type": "correct" }
```
`feedback_type`: `"correct"` | `"wrong_verdict"` | `"missed_scam"`

### `GET /api/stats.php`
Returns scan totals and 7-day breakdown.

---

## 🛠 Admin Panel

Access at `/admin/` — protected by HTTP Basic Auth.

Set `ADMIN_USER` and `ADMIN_PASS` in `.env` or your server environment. There is no default password: the admin panel stays locked until `ADMIN_PASS` is set. `ADMIN_USER` defaults to `admin`.

### Features:
- **Dashboard** — scan history table with filters by verdict/keyword, paginated
- **Patterns** — add/enable/disable/delete scam detection patterns with live effect

---

## 🔒 Security Notes

- Rate limited: 20 scans per IP per hour (session-based)
- Raw inputs stored in DB for audit — ensure PDPA compliance
- Admin uses HTTP Basic Auth — use HTTPS in production
- Config and includes directories blocked via `.htaccess`
- All DB queries use prepared statements (PDO)
- Input sanitized and length-capped (5000 chars)

---

## 📞 Report Real Scams

If you have been scammed, contact:
- **BNM TELELINK**: 1-300-88-5465 (BNMTELELINK)
- **PDRM (IPD)**: 03-2272-0022 or nearest police station
- **MCMC Aduan**: aduan.mcmc.gov.my
- **CCID Scam Response Centre**: 997

---

## 📄 License

MIT — Free to use, modify, and deploy for personal or commercial purposes.
