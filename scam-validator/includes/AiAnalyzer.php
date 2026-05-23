<?php
// ============================================
// includes/AiAnalyzer.php
// Calls Groq Chat Completions API with Malaysian-context prompt
// ============================================

require_once __DIR__ . '/../config/database.php';

class AiAnalyzer {

    private string $apiKey;
    private string $model;
    private string $apiUrl;

    public function __construct() {
        $this->apiKey = GROQ_API_KEY;
        $this->model  = GROQ_MODEL;
        $this->apiUrl = GROQ_API_URL;
    }

    /**
     * Analyze a suspicious message/URL with full Malaysian context.
     * Returns structured JSON verdict.
     */
    public function analyze(
        string $input,
        string $inputType,
        array  $localFlags,
        string $language
    ): array {
        if ($this->apiKey === '') {
            throw new RuntimeException('Groq API key is missing. Please configure GROQ_API_KEY in your .env file.');
        }

        $payload = [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are a helpful scam detection assistant. Analyze the provided text and explain whether it looks suspicious or safe.',
                ],
                [
                    'role' => 'user',
                    'content' => $this->buildPrompt($input, $inputType, $localFlags, $language),
                ],
            ],
            'temperature' => 0.3,
            'max_tokens' => 1024,
        ];

        $result = $this->callApi($payload);

        $text = $result['choices'][0]['message']['content'] ?? '';
        if (trim($text) === '') {
            $reason = $result['choices'][0]['finish_reason'] ?? 'empty response';
            throw new RuntimeException("Groq returned an empty response: $reason");
        }

        return $this->parseResponse($text);
    }

    private function buildPrompt(
        string $input,
        string $inputType,
        array  $localFlags,
        string $language
    ): string {
        $flagSummary = 'None';
        if (!empty($localFlags)) {
            $lines = [];
            foreach ($localFlags as $flag) {
                $severity = $flag['severity'] ?? 'unknown';
                $category = $flag['category'] ?? 'unknown';
                $description = $flag['description'] ?? '';
                $lines[] = "- [$severity] $category: $description";
            }
            $flagSummary = implode("\n", $lines);
        }

        $typeLabel = match($inputType) {
            'url'   => 'URL / Link',
            'phone' => 'Phone Number',
            default => 'SMS / WhatsApp / Chat Message',
        };

        return <<<PROMPT
You are ScamShield MY, Malaysia's most expert scam detection AI.

You understand Bahasa Melayu, English, Manglish, Malaysian code-switching, and local banking/scam context.

Malaysian scam types to recognise:
1. Macau scam: impersonates PDRM, BNM, LHDN, SPRM, courts; uses arrest threats, frozen accounts, court cases, or IVR prompts.
2. Loan scam: fast approval, no credit check, blacklisted borrowers accepted, upfront processing/admin fees.
3. Parcel scam: fake Pos Malaysia, J&T, DHL, customs tax, held parcel, suspicious payment link.
4. Banking phishing: fake Maybank2u, CIMB Clicks, RHB, Hong Leong, BSN, Bank Rakyat login or OTP/TAC requests.
5. Prize scam: fake Shopee/Lazada vouchers, lucky draw, rebates, "Tahniah anda menang".
6. Investment scam: fake forex, crypto, MLM, guaranteed high returns.
7. Love scam: romance or relationship grooming followed by emergency money requests.
8. Remote access/APK scam: asks user to install AnyDesk, TeamViewer, APK, or apps outside official stores.

Input type: {$typeLabel}
Detected language: {$language}
Local pre-scan flags:
{$flagSummary}

Content to analyze:
---
{$input}
---

Return ONLY valid JSON. Do not return markdown, explanations, comments, or code fences.
The JSON must contain exactly these keys:
{
  "verdict": "SAFE" | "SUSPICIOUS" | "SCAM",
  "confidence": <integer 0-100>,
  "risk_score": <integer 0-100>,
  "scam_type": "<category or null>",
  "language_detected": "<bahasa_melayu|english|manglish|mixed>",
  "summary": "<1-2 sentence plain English summary of findings>",
  "summary_bm": "<1-2 sentence Bahasa Melayu summary>",
  "red_flags": [
    {"flag": "<flag description>", "severity": "low|medium|high|critical"}
  ],
  "safe_indicators": ["<indicator if any>"],
  "recommended_action": "<clear advice to the user in plain language>"
}

Calibrate confidence carefully. Use "SCAM" only with strong evidence, "SUSPICIOUS" for uncertain cases, and "SAFE" only when content is clearly benign.
PROMPT;
    }

    private function callApi(array $payload): array {
        $encodedPayload = json_encode($payload);
        if ($encodedPayload === false) {
            throw new RuntimeException('Failed to encode Groq API request.');
        }

        $headers = [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
        ];

        if (function_exists('curl_init')) {
            $ch = curl_init($this->apiUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $encodedPayload,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_TIMEOUT        => 30,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error    = curl_error($ch);
            curl_close($ch);

            if ($error) {
                throw new RuntimeException('Groq API request failed. Please try again later.');
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers),
                    'content' => $encodedPayload,
                    'timeout' => 30,
                    'ignore_errors' => true,
                ],
            ]);

            $response = @file_get_contents($this->apiUrl, false, $context);
            $responseHeaders = $http_response_header ?? [];
            $httpCode = 0;
            if (isset($responseHeaders[0]) && preg_match('/\s(\d{3})\s/', $responseHeaders[0], $matches)) {
                $httpCode = (int) $matches[1];
            }
        }

        if ($response === false) {
            throw new RuntimeException('Groq API request failed. Please try again later.');
        }

        if (trim((string) $response) === '') {
            throw new RuntimeException('Groq API returned an empty HTTP response.');
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Failed to decode Groq API response.');
        }

        if ($httpCode === 429 || $this->isRateLimitError($decoded)) {
            throw new RuntimeException('Groq rate limit reached. Please try again later.');
        }

        if (isset($decoded['error'])) {
            $message = $this->cleanApiMessage($decoded['error']['message'] ?? '');
            throw new RuntimeException($message !== '' ? "Groq API error: $message" : 'Groq API request failed. Please try again later.');
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new RuntimeException("Groq API request failed with HTTP $httpCode.");
        }

        return $decoded;
    }

    private function parseResponse(string $text): array {
        $clean = str_replace(['```json', '```'], '', $text);
        $clean = trim($clean);

        $data = json_decode($clean, true);
        if (!is_array($data)) {
            throw new RuntimeException('Groq returned an invalid analysis format. Please try again.');
        }

        return [
            'verdict'            => $data['verdict'] ?? 'SUSPICIOUS',
            'confidence'         => (int) ($data['confidence'] ?? 50),
            'risk_score'         => (int) ($data['risk_score'] ?? 50),
            'scam_type'          => $data['scam_type'] ?? null,
            'language_detected'  => $data['language_detected'] ?? 'unknown',
            'summary'            => $data['summary'] ?? 'Analysis completed.',
            'summary_bm'         => $data['summary_bm'] ?? 'Analisis selesai.',
            'red_flags'          => is_array($data['red_flags'] ?? null) ? $data['red_flags'] : [],
            'safe_indicators'    => is_array($data['safe_indicators'] ?? null) ? $data['safe_indicators'] : [],
            'recommended_action' => $data['recommended_action'] ?? 'When in doubt, do not click links or share personal information.',
        ];
    }

    private function isRateLimitError(array $decoded): bool {
        $error = $decoded['error'] ?? [];
        if (!is_array($error)) {
            return false;
        }

        $haystack = strtolower(
            (string) ($error['code'] ?? '') . ' ' .
            (string) ($error['type'] ?? '') . ' ' .
            (string) ($error['message'] ?? '')
        );

        return str_contains($haystack, 'rate') || str_contains($haystack, 'quota');
    }

    private function cleanApiMessage(string $message): string {
        $message = trim($message);
        if ($message === '') {
            return '';
        }

        $message = preg_replace('/gsk_[A-Za-z0-9_-]+/', '[redacted]', $message) ?? $message;
        return substr($message, 0, 240);
    }
}
