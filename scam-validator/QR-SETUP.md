# QR Scanner Feature — Setup

## What it does

Adds a fourth scan type ("📷 QR Code") that lets users **upload an image of a QR code** and the system:

1. Decodes the QR server-side
2. Extracts the payload (usually a URL)
3. Runs the payload through the same PatternScanner + Groq AI pipeline as text scans
4. Adds QR-specific heuristics:
   - HTTPS-only check (legit payment QRs always use HTTPS)
   - Raw IP host detection (instant red flag)
   - Suspicious TLDs (`.xyz`, `.top`, `.tk`, `.click`, etc.)
   - URL shortener detection (legit businesses don't shorten payment URLs)
   - **Brand impersonation** — flags QRs that mention `duitnow`/`maybank`/`cimb`/`tng`/`boost`/`grabpay`/`shopeepay` but resolve to a non-official domain
5. **Short-circuits the AI call** when local evidence is overwhelming (≥2 critical flags or local risk ≥80) — saves Groq tokens and returns near-instantly
6. Stores result with `input_type='qr'` so it shows up in admin + community history

## Install

### 1. Run the migration

```bash
mysql -u root -p scamshield_my < database-qr-migration.sql
```

This extends the `input_type` ENUM to include `'qr'` and seeds ~12 QR-specific scam patterns.

### 2. Install zbarimg (recommended, much more reliable on real phone photos)

**Ubuntu/Debian:**
```bash
sudo apt-get install zbar-tools
```

**Alpine/Docker:**
```bash
apk add zbar
```

**macOS (dev):**
```bash
brew install zbar
```

Verify: `which zbarimg` should print a path.

### 3. PHP fallback (optional, only if you cannot install zbar)

If you can't install `zbar-tools`, vendor the pure-PHP decoder:

```bash
mkdir -p vendor/qrcode-decoder
composer require khanamiryan/qrcode-detector-decoder
# or download manually from https://github.com/khanamiryan/php-qrcode-detector-decoder
# and put the autoload.php at vendor/qrcode-decoder/autoload.php
```

The PHP fallback works on clean, generated QRs but is less reliable on blurry phone photos.

### 4. Ensure `php.ini` allows uploads

```ini
file_uploads = On
upload_max_filesize = 6M
post_max_size = 8M
```

## API

### `POST /api/scan_qr.php`

**Request:** `multipart/form-data` with field `qr_image` (image file, JPG/PNG/WebP/GIF/BMP, max 5 MB)

**Response:**
```json
{
  "success": true,
  "scan_id": 84,
  "decoded": "http://duitnow-verify.xyz/refund?id=12345",
  "decode_method": "zbarimg",
  "ai_skipped": true,
  "result": {
    "verdict": "SCAM",
    "confidence": 92,
    "risk_score": 95,
    "scam_type": "qr_phishing",
    "summary": "...",
    "summary_bm": "...",
    "red_flags": [
      { "flag": "QR mentions duitnow but the domain is duitnow-verify.xyz, not the official duitnow.com.my / paynet.my. Likely brand impersonation.", "severity": "critical" },
      { "flag": "QR uses a TLD frequently abused by scammers (.xyz, .top, .tk, .click, etc.).", "severity": "high" },
      { "flag": "QR points to an unencrypted HTTP URL...", "severity": "high" }
    ],
    "recommended_action": "Do NOT scan or pay. Delete the QR image..."
  },
  "local_flags": [...]
}
```

## Demo tip

Generate three test QRs to demo with:

1. **A real DuitNow merchant QR** (any restaurant has one) → should return SAFE
2. **A QR encoding `http://duitnow-verify.xyz/claim`** → should return SCAM with brand-impersonation flag, AI is skipped (instant)
3. **A QR encoding a normal `https://google.com`** → should return SAFE

Generate test QRs at https://qr-code-generator.com or with any phone app.

## Why this is a strong feature for the demo

- **QR scams are exploding in Malaysia in 2025** — DuitNow scams, fake parking QRs, fake restaurant QRs all over Twitter/threads. Judges will recognize the problem instantly.
- **Most scam detectors are text-only.** Adding image upload widens your moat.
- **The brand-impersonation heuristic is the kicker.** Anyone can flag a `.xyz` domain. Catching "this says DuitNow but isn't" is the kind of specific intelligence judges remember.
- **The short-circuit makes the AI story honest.** Now your "two-stage pipeline" actually saves tokens — local stage can resolve a verdict on its own when evidence is overwhelming.
