<?php
// ============================================
// includes/QrDecoder.php
// Decodes QR images. Tries zbarimg (libzbar) first because it's
// fast, accurate, and handles real-world phone-photo QRs well.
// Falls back to a pure-PHP decoder if zbarimg is unavailable.
// ============================================

class QrDecoder {

    /**
     * Decode a QR code from an uploaded image.
     *
     * @param string $imagePath Absolute path to image file
     * @return array{ok:bool, payload?:string, error?:string, method?:string}
     */
    public static function decode(string $imagePath): array {
        if (!is_file($imagePath) || !is_readable($imagePath)) {
            return ['ok' => false, 'error' => 'Image file not accessible.'];
        }

        // Reject anything that isn't a real image
        $info = @getimagesize($imagePath);
        if ($info === false) {
            return ['ok' => false, 'error' => 'File is not a valid image.'];
        }

        $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/bmp'];
        if (!in_array($info['mime'], $allowedMime, true)) {
            return ['ok' => false, 'error' => 'Unsupported image format: ' . $info['mime']];
        }

        // Strategy 1: zbarimg (system tool, most reliable on real photos)
        $zbarResult = self::tryZbarimg($imagePath);
        if ($zbarResult['ok']) {
            return $zbarResult;
        }

        // Strategy 2: pure-PHP fallback (works on clean, generated QRs)
        $phpResult = self::tryPhpDecoder($imagePath);
        if ($phpResult['ok']) {
            return $phpResult;
        }

        return [
            'ok' => false,
            'error' => 'Could not decode QR code. The image may be blurry, low-resolution, or not contain a QR code. Try a clearer photo or crop closer to the QR.',
        ];
    }

    private static function tryZbarimg(string $imagePath): array {
        if (!function_exists('shell_exec')) {
            return ['ok' => false];
        }

        // Check if zbarimg is on PATH
        $check = @shell_exec('command -v zbarimg 2>/dev/null');
        if (!$check) {
            return ['ok' => false];
        }

        $cmd = 'zbarimg -q --raw ' . escapeshellarg($imagePath) . ' 2>/dev/null';
        $output = @shell_exec($cmd);
        if ($output === null || trim($output) === '') {
            return ['ok' => false];
        }

        // zbarimg --raw returns just the payload, one per line. Take first.
        $lines = preg_split('/\r?\n/', trim($output));
        $payload = trim($lines[0] ?? '');
        if ($payload === '') {
            return ['ok' => false];
        }

        return ['ok' => true, 'payload' => $payload, 'method' => 'zbarimg'];
    }

    private static function tryPhpDecoder(string $imagePath): array {
        // Pure-PHP fallback. Looks for the QrReader class which can be
        // vendored from https://github.com/khanamiryan/php-qrcode-detector-decoder
        $vendor = __DIR__ . '/../vendor/qrcode-decoder/autoload.php';
        if (!is_readable($vendor)) {
            return ['ok' => false];
        }

        require_once $vendor;
        if (!class_exists('Zxing\\QrReader')) {
            return ['ok' => false];
        }

        try {
            $reader  = new \Zxing\QrReader($imagePath);
            $payload = $reader->text();
            if (is_string($payload) && trim($payload) !== '') {
                return ['ok' => true, 'payload' => trim($payload), 'method' => 'php-zxing'];
            }
        } catch (Throwable $e) {
            // fall through
        }

        return ['ok' => false];
    }

    /**
     * Compute QR-specific red flags. These run on TOP of the normal
     * PatternScanner — they encode signals only meaningful for QR
     * payloads (e.g. an http:// payment QR is always suspicious; a
     * raw text message in an http:// link is just a phishing URL).
     *
     * @return array<int, array{flag:string, severity:string, category:string}>
     */
    public static function qrSpecificFlags(string $payload): array {
        $flags = [];
        $payloadLower = mb_strtolower($payload, 'UTF-8');

        // 1. Payment-protocol QR vs HTTPS web QR
        if (preg_match('~^https?://~i', $payload)) {
            if (preg_match('~^http://~i', $payload)) {
                $flags[] = [
                    'flag'     => 'QR points to an unencrypted HTTP URL — legitimate banking or e-wallet QRs always use HTTPS.',
                    'severity' => 'high',
                    'category' => 'qr_insecure_transport',
                ];
            }

            // Raw IP host instead of domain
            if (preg_match('~^https?://(\d+\.\d+\.\d+\.\d+)~i', $payload)) {
                $flags[] = [
                    'flag'     => 'QR resolves to a raw IP address — no legitimate Malaysian e-wallet or bank does this.',
                    'severity' => 'critical',
                    'category' => 'qr_ip_host',
                ];
            }

            // Suspicious TLD
            if (preg_match('~\.(xyz|top|tk|click|gq|cf|ml|loan|work|country|review|zip|mov)(/|$|\?|#)~i', $payload)) {
                $flags[] = [
                    'flag'     => 'QR uses a TLD frequently abused by scammers (.xyz, .top, .tk, .click, etc.).',
                    'severity' => 'high',
                    'category' => 'qr_suspicious_tld',
                ];
            }

            // Shorteners hide the real destination — bad for QR
            if (preg_match('~(bit\.ly|tinyurl|cutt\.ly|short\.io|rebrand\.ly|t\.co/|goo\.gl|is\.gd|ow\.ly)~i', $payload)) {
                $flags[] = [
                    'flag'     => 'QR uses a URL shortener to hide its real destination — unusual for legitimate businesses.',
                    'severity' => 'medium',
                    'category' => 'qr_shortener',
                ];
            }

            // Brand impersonation — common Malaysian e-wallets / banks
            $brandImpersonation = [
                'duitnow'    => ['duitnow.com.my', 'paynet.my'],
                'maybank'    => ['maybank2u.com.my', 'maybank.com', 'maybank2u.com'],
                'cimb'       => ['cimbclicks.com.my', 'cimb.com.my', 'cimb.com'],
                'tng'        => ['tngdigital.com.my', 'touchngo.com.my'],
                'touchngo'   => ['tngdigital.com.my', 'touchngo.com.my'],
                'boost'      => ['myboost.com.my'],
                'grabpay'    => ['grab.com'],
                'shopeepay'  => ['shopee.com.my', 'shopee.com'],
            ];
            foreach ($brandImpersonation as $brand => $legitDomains) {
                if (str_contains($payloadLower, $brand)) {
                    $host = parse_url($payload, PHP_URL_HOST) ?: '';
                    $hostLower = mb_strtolower($host, 'UTF-8');
                    $matchesLegit = false;
                    foreach ($legitDomains as $legit) {
                        if ($hostLower === $legit || str_ends_with($hostLower, '.' . $legit)) {
                            $matchesLegit = true;
                            break;
                        }
                    }
                    if (!$matchesLegit && $hostLower !== '') {
                        $flags[] = [
                            'flag'     => "QR mentions \"$brand\" but the domain is \"$hostLower\", not the official " . implode(' / ', $legitDomains) . '. Likely brand impersonation.',
                            'severity' => 'critical',
                            'category' => 'qr_brand_impersonation',
                        ];
                        break;
                    }
                }
            }
        } elseif (str_starts_with($payloadLower, 'upi://') || str_starts_with($payloadLower, 'duitnow://')) {
            // Payment-protocol URI. Looks legit on its face — note but don't flag.
        } elseif (preg_match('~^[A-Z]{2,4}\d{6,}~', $payload)) {
            // Looks like an EMVCo payment QR payload. Out of scope for URL flags.
        } else {
            // Bare text in a QR — sometimes used to deliver SMS/whatsapp content
            // No automatic flag; PatternScanner handles textual scam content.
        }

        return $flags;
    }
}
