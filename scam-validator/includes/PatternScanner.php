<?php
// ============================================
// includes/PatternScanner.php
// Pre-screen with local DB patterns before AI
// ============================================

require_once __DIR__ . '/Database.php';

class PatternScanner {
    private array $patterns = [];

    public function __construct() {
        $this->patterns = Database::fetchAll(
            "SELECT * FROM scam_patterns WHERE is_active = 1 ORDER BY severity DESC"
        );
    }

    /**
     * Scan input text/URL against local pattern DB.
     * Returns array of matched flags.
     */
    public function scan(string $input, string $inputType = 'text'): array {
        $inputLower = mb_strtolower($input, 'UTF-8');
        $triggered  = [];

        foreach ($this->patterns as $p) {
            // Skip phone patterns for non-phone inputs
            if ($p['pattern_type'] === 'phone_prefix' && $inputType !== 'phone') {
                continue;
            }

            $matched = false;

            switch ($p['pattern_type']) {
                case 'keyword':
                    $matched = str_contains($inputLower, mb_strtolower($p['pattern'], 'UTF-8'));
                    break;

                case 'regex':
                    $pattern = str_replace('~', '\~', $p['pattern']);
                    $matched = (bool) preg_match('~' . $pattern . '~iu', $input);
                    break;

                case 'domain':
                    $matched = str_contains($inputLower, mb_strtolower($p['pattern'], 'UTF-8'));
                    break;

                case 'phone_prefix':
                    $cleanInput = preg_replace('/\D/', '', $input);
                    $cleanPattern = preg_replace('/\D/', '', $p['pattern']);
                    $matched = str_starts_with($cleanInput, $cleanPattern);
                    break;
            }

            if ($matched) {
                $triggered[] = [
                    'category'    => $p['category'],
                    'description' => $p['description'],
                    'severity'    => $p['severity'],
                    'language'    => $p['language'],
                    'pattern'     => $p['pattern'],
                ];
            }
        }

        return $triggered;
    }

    /**
     * Convert triggered flags → preliminary risk score (0-100)
     */
    public static function calcLocalRisk(array $flags): int {
        if (empty($flags)) return 0;

        $severityWeights = [
            'critical' => 35,
            'high'     => 20,
            'medium'   => 10,
            'low'      => 5,
        ];

        $score = 0;
        foreach ($flags as $f) {
            $score += $severityWeights[$f['severity']] ?? 5;
        }
        return min(100, $score);
    }

    /**
     * Detect language mix in text
     */
    public static function detectLanguage(string $text): string {
        $bmKeywords = ['anda', 'saya', 'ini', 'itu', 'dengan', 'untuk', 'tidak', 'ada',
                       'boleh', 'akan', 'telah', 'dalam', 'kepada', 'dari', 'yang'];
        $manglishKeywords = ['lah', 'lor', 'meh', 'weh', 'bro', 'sis', 'la', 'kan',
                              'je', 'pun', 'ke', 'eh', 'tak', 'dah', 'ni', 'tu'];

        $textLower = mb_strtolower($text, 'UTF-8');
        $words = preg_split('/\s+/', $textLower);

        $bmCount = 0;
        $manglishCount = 0;
        $englishCount = 0;

        foreach ($words as $word) {
            if (in_array($word, $bmKeywords))       $bmCount++;
            elseif (in_array($word, $manglishKeywords)) $manglishCount++;
            elseif (preg_match('/^[a-z]+$/', $word)) $englishCount++;
        }

        $total = count($words) ?: 1;

        if ($manglishCount / $total > 0.1)                           return 'manglish';
        if ($bmCount / $total > 0.15)                                return 'bahasa_melayu';
        if ($englishCount / $total > 0.5 && $bmCount / $total < 0.1) return 'english';
        return 'mixed';
    }
}
