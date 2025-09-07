<?php

namespace App\Services\AI\Privacy;

use Illuminate\Support\Facades\Log;

class PIIScrubber
{
    private array $namePatterns = [
        // Turkish names pattern recognition
        '/\b[A-ZÇĞIŞÖÜ][a-zçğıişöü]{2,15}(?:\s+[A-ZÇĞIŞÖÜ][a-zçğıışöü]{2,20})?\b/',
        // Email patterns
        '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/',
        // Phone numbers
        '/(?:\+90|0)?[\s\-]?[1-9][\d\s\-]{8,12}/',
        // Turkish identification numbers
        '/\b\d{11}\b/',
        // Address indicators
        '/\b(?:mahalle|mah|sokak|sk|cad|cadde|apt|no|daire)\b/i',
    ];

    private array $locationPatterns = [
        // Turkish city names (most common ones)
        '/\b(?:İstanbul|Ankara|İzmir|Bursa|Antalya|Adana|Konya|Şanlıurfa|Gaziantep|Kayseri|Mersin|Eskişehir|Diyarbakır|Samsun|Denizli|Adapazarı|Malatya|Kocaeli|Erzurum|Van)\b/i',
        // District/neighborhood patterns
        '/\b\w+(?:\s+(?:mahallesi|mh|sokağı|sk|caddesi|cd))\b/i',
    ];

    private array $sensitiveKeywords = [
        // Personal details
        'doğum tarihi', 'birthday', 'yaş', 'age',
        // Work-related
        'şirket', 'company', 'işyeri', 'workplace', 'patron', 'boss',
        // Medical terms that might be PII
        'doktor', 'dr.', 'hastane', 'hospital', 'ilaç', 'medicine',
        // Financial
        'banka', 'bank', 'kredi kartı', 'credit card', 'maaş', 'salary',
    ];

    private array $replaceMap = [
        'names' => ['[İSİM]', '[BİRİ]', '[KİŞİ]'],
        'locations' => ['[YER]', '[ŞEHIR]', '[LOKASYON]'],
        'sensitive' => ['[GİZLİ]', '[ÖZEL]', '[BİLGİ]'],
    ];

    public function scrubContent(string $content): array
    {
        $original = $content;
        $scrubbed = $content;
        $replacements = [];

        // Scrub names
        foreach ($this->namePatterns as $pattern) {
            $scrubbed = preg_replace_callback($pattern, function($matches) use (&$replacements) {
                $replacement = $this->getRandomReplacement('names');
                $replacements[] = [
                    'type' => 'name',
                    'original' => $matches[0],
                    'replacement' => $replacement,
                    'position' => strpos($scrubbed ?? '', $matches[0])
                ];
                return $replacement;
            }, $scrubbed);
        }

        // Scrub locations
        foreach ($this->locationPatterns as $pattern) {
            $scrubbed = preg_replace_callback($pattern, function($matches) use (&$replacements) {
                $replacement = $this->getRandomReplacement('locations');
                $replacements[] = [
                    'type' => 'location',
                    'original' => $matches[0],
                    'replacement' => $replacement,
                    'position' => strpos($scrubbed ?? '', $matches[0])
                ];
                return $replacement;
            }, $scrubbed);
        }

        // Scrub sensitive keywords contexts
        foreach ($this->sensitiveKeywords as $keyword) {
            if (stripos($scrubbed, $keyword) !== false) {
                // Replace the context around sensitive keywords
                $pattern = '/\b\w*' . preg_quote($keyword, '/') . '\w*(?:\s+\w+){0,2}/i';
                $scrubbed = preg_replace_callback($pattern, function($matches) use (&$replacements, $keyword) {
                    $replacement = $this->getRandomReplacement('sensitive');
                    $replacements[] = [
                        'type' => 'sensitive',
                        'original' => $matches[0],
                        'replacement' => $replacement,
                        'keyword' => $keyword
                    ];
                    return $replacement;
                }, $scrubbed);
            }
        }

        // Log PII scrubbing activity (without logging the actual PII)
        if (!empty($replacements)) {
            Log::info('PII scrubbing performed', [
                'content_length' => strlen($original),
                'replacements_count' => count($replacements),
                'types' => array_unique(array_column($replacements, 'type')),
                'scrubbed_length' => strlen($scrubbed)
            ]);
        }

        return [
            'scrubbed_content' => $scrubbed,
            'has_pii' => !empty($replacements),
            'replacement_count' => count($replacements),
            'pii_types' => array_unique(array_column($replacements, 'type')),
            'original_length' => strlen($original),
            'scrubbed_length' => strlen($scrubbed),
            // Note: We don't return actual replacements to avoid logging PII
        ];
    }

    public function maskSensitiveData(array $data): array
    {
        $masked = $data;
        
        // Mask any potential PII in structured data
        foreach ($masked as $key => $value) {
            if (is_string($value)) {
                $result = $this->scrubContent($value);
                $masked[$key] = $result['scrubbed_content'];
            } elseif (is_array($value)) {
                $masked[$key] = $this->maskSensitiveData($value);
            }
        }

        return $masked;
    }

    private function getRandomReplacement(string $type): string
    {
        $replacements = $this->replaceMap[$type] ?? ['[MASKELENMIŞ]'];
        return $replacements[array_rand($replacements)];
    }

    public function validateContentSafety(string $content): array
    {
        $issues = [];

        // Check content length
        if (strlen($content) > config('ai.content_filtering.max_content_length', 10000)) {
            $issues[] = [
                'type' => 'length_violation',
                'message' => 'İçerik çok uzun',
                'severity' => 'warning'
            ];
        }

        // Check for obvious PII patterns
        $piiCount = 0;
        foreach ($this->namePatterns as $pattern) {
            $piiCount += preg_match_all($pattern, $content);
        }

        if ($piiCount > 5) {
            $issues[] = [
                'type' => 'high_pii_risk',
                'message' => 'Yüksek kişisel bilgi riski tespit edildi',
                'severity' => 'high',
                'count' => $piiCount
            ];
        }

        // Check for blocked patterns from config
        $blockedPatterns = config('ai.content_filtering.blocked_patterns', []);
        foreach ($blockedPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                $issues[] = [
                    'type' => 'blocked_content',
                    'message' => 'Engellenmiş içerik tespit edildi',
                    'severity' => 'high'
                ];
                break;
            }
        }

        return [
            'is_safe' => empty($issues) || !in_array('high', array_column($issues, 'severity')),
            'issues' => $issues,
            'risk_level' => $this->calculateRiskLevel($issues)
        ];
    }

    private function calculateRiskLevel(array $issues): string
    {
        if (empty($issues)) {
            return 'low';
        }

        $severities = array_column($issues, 'severity');
        
        if (in_array('high', $severities)) {
            return 'high';
        } elseif (in_array('warning', $severities)) {
            return 'medium';
        }

        return 'low';
    }

    /**
     * Create a privacy-safe log entry
     */
    public function createSafeLogEntry(string $content, array $metadata = []): array
    {
        $result = $this->scrubContent($content);
        
        return [
            'content_hash' => hash('sha256', $content),
            'content_length' => $result['original_length'],
            'scrubbed_content' => $result['scrubbed_content'],
            'has_pii' => $result['has_pii'],
            'pii_types' => $result['pii_types'],
            'metadata' => $this->maskSensitiveData($metadata),
            'timestamp' => now()->toISOString(),
        ];
    }
}