<?php

namespace App\Services\AI\Parsers;

use App\Services\AI\Exceptions\AiParsingException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AnalysisOutputParser
{
    private array $emotionValidationList = [
        // Positive emotions
        'mutluluk', 'sevinç', 'neşe', 'huzur', 'sakinlik', 'umut', 'gurur', 
        'güven', 'sevgi', 'memnuniyet', 'heyecan', 'coşku', 'rahatlık',
        // Neutral/Complex emotions  
        'merak', 'şaşkınlık', 'nostalji', 'özlem', 'hayranlık',
        // Negative emotions
        'kaygı', 'korku', 'endişe', 'öfke', 'kızgınlık', 'hüzün', 'melankoli',
        'hayal kırıklığı', 'güvensizlik', 'yalnızlık', 'stres', 'üzüntü',
        'belirsiz', 'karışık'
    ];

    private array $symbolValidationList = [
        // Nature symbols
        'su', 'deniz', 'nehir', 'göl', 'ağaç', 'orman', 'dağ', 'güneş', 'ay', 
        'yıldız', 'çiçek', 'kuş', 'rüzgar', 'toprak', 'ateş',
        // Human-made symbols
        'ev', 'kapı', 'pencere', 'yol', 'köprü', 'araba', 'uçak', 'gemi',
        'anahtar', 'ayna', 'kitap', 'resim',
        // Abstract symbols
        'uçmak', 'düşmek', 'koşmak', 'kaçmak', 'aramak', 'bulmak',
        'kaybolmak', 'ölüm', 'doğum', 'evlilik',
        // Animals
        'köpek', 'kedi', 'kuş', 'balık', 'yılan', 'aslan', 'kartal',
        'belirsiz', 'bilinmeyen'
    ];

    private array $validThemes = [
        'kişisel gelişim', 'özgürlük arayışı', 'iç huzur', 'aile ilişkileri',
        'romantik ilişkiler', 'kariyer', 'başarı', 'korku ve kaygı',
        'geçmiş yaşantılar', 'gelecek planları', 'kimlik arayışı',
        'manevi arayış', 'çatışma çözümü', 'değişim ve dönüşüm',
        'güvenlik ihtiyacı', 'yaratıcılık', 'sorumluluk', 'özgüven',
        'belirsiz tema'
    ];

    private array $validProbabilityKeys = [
        'lucid_dream_indicator', 'anxiety_level', 'positive_outcome', 
        'symbolic_meaning', 'emotional_intensity', 'memory_processing',
        'subconscious_message', 'recurring_pattern', 'trauma_indicator',
        'creative_expression', 'problem_solving', 'wish_fulfillment'
    ];

    public function parseAndValidate(string $content): array
    {
        Log::info('Starting dream analysis parsing', [
            'content_length' => strlen($content),
            'content_preview' => substr($content, 0, 100) . '...'
        ]);

        // Clean and extract JSON
        $cleanContent = $this->cleanJsonResponse($content);
        
        try {
            $parsed = json_decode($cleanContent, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            Log::error('JSON parsing failed', [
                'error' => $e->getMessage(),
                'content' => substr($cleanContent, 0, 500)
            ]);
            
            // Try alternative parsing methods
            return $this->handleParsingFailure($content);
        }

        // Validate structure
        $validated = $this->validateAnalysisStructure($parsed);

        Log::info('Dream analysis parsing completed', [
            'emotions_count' => count($validated['emotions']),
            'symbols_count' => count($validated['symbols']),
            'themes_count' => count($validated['themes']),
            'confidence_score' => $validated['confidence_score']
        ]);

        return $validated;
    }

    private function validateAnalysisStructure(array $data): array
    {
        // Define validation rules
        $rules = [
            'summary' => 'required|string|min:10|max:1000',
            'emotions' => 'required|array|min:1|max:10',
            'emotions.*.emotion' => 'required|string|max:50',
            'emotions.*.score' => 'required|numeric|min:0|max:1',
            'symbols' => 'required|array|min:1|max:15',
            'symbols.*.symbol' => 'required|string|max:100',
            'symbols.*.interpretation' => 'required|string|max:500',
            'symbols.*.confidence' => 'required|numeric|min:0|max:1',
            'themes' => 'required|array|min:1|max:8',
            'themes.*' => 'required|string|max:100',
            'probability_map' => 'required|array|min:1',
            'cautions' => 'sometimes|array|max:5',
            'cautions.*' => 'string|max:200',
            'suggestions' => 'sometimes|array|max:5', 
            'suggestions.*' => 'string|max:200',
            'confidence_score' => 'sometimes|numeric|min:0|max:1'
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            Log::error('Dream analysis validation failed', [
                'errors' => $validator->errors()->toArray(),
                'data_keys' => array_keys($data)
            ]);
            
            throw new AiParsingException(
                'Analysis validation failed: ' . implode(', ', $validator->errors()->all())
            );
        }

        // Enhanced validation and sanitization
        return [
            'summary' => $this->sanitizeSummary($data['summary']),
            'emotions' => $this->validateAndSanitizeEmotions($data['emotions']),
            'symbols' => $this->validateAndSanitizeSymbols($data['symbols']),
            'themes' => $this->validateAndSanitizeThemes($data['themes']),
            'probability_map' => $this->validateProbabilityMap($data['probability_map']),
            'cautions' => $this->sanitizeArrayField($data, 'cautions', 5),
            'suggestions' => $this->sanitizeArrayField($data, 'suggestions', 5),
            'confidence_score' => $this->validateScore($data['confidence_score'] ?? 0.7),
        ];
    }

    private function sanitizeSummary(string $summary): string
    {
        $clean = trim(strip_tags($summary));
        
        // Ensure it ends with proper punctuation
        if (!preg_match('/[.!?]$/', $clean)) {
            $clean .= '.';
        }

        // Check for therapeutic language and replace
        $therapeuticPatterns = [
            '/\b(tedavi|therapy|depression|anxiety disorder)\b/i' => 'durumsal değerlendirme',
            '/\b(diagnose?d?|teşhis)\b/i' => 'analiz edilebilir',
            '/\b(cure|heal|iyileştir)\b/i' => 'anlayabilir'
        ];

        foreach ($therapeuticPatterns as $pattern => $replacement) {
            $clean = preg_replace($pattern, $replacement, $clean);
        }

        return $clean;
    }

    private function validateAndSanitizeEmotions(array $emotions): array
    {
        $sanitized = [];
        
        foreach ($emotions as $emotion) {
            if (!is_array($emotion) || !isset($emotion['emotion']) || !isset($emotion['score'])) {
                continue;
            }

            $emotionName = trim(strtolower($emotion['emotion']));
            $score = $this->validateScore($emotion['score']);

            // Validate against whitelist
            if (!in_array($emotionName, $this->emotionValidationList)) {
                // Try to map to valid emotion
                $emotionName = $this->mapToValidEmotion($emotionName);
            }

            $sanitized[] = [
                'emotion' => $emotionName,
                'score' => $score
            ];
        }

        // Ensure we have at least one emotion
        if (empty($sanitized)) {
            $sanitized[] = [
                'emotion' => 'belirsiz',
                'score' => 0.5
            ];
        }

        // Sort by score descending and limit to top 10
        usort($sanitized, fn($a, $b) => $b['score'] <=> $a['score']);
        
        return array_slice($sanitized, 0, 10);
    }

    private function validateAndSanitizeSymbols(array $symbols): array
    {
        $sanitized = [];
        
        foreach ($symbols as $symbol) {
            if (!is_array($symbol) || !isset($symbol['symbol'])) {
                continue;
            }

            $symbolName = trim(strtolower($symbol['symbol']));
            $interpretation = trim($symbol['interpretation'] ?? 'Yorumlanmıştır');
            $confidence = $this->validateScore($symbol['confidence'] ?? 0.6);

            // Validate symbol
            if (!in_array($symbolName, $this->symbolValidationList)) {
                $symbolName = $this->mapToValidSymbol($symbolName);
            }

            // Sanitize interpretation
            $interpretation = $this->sanitizeInterpretation($interpretation);

            $sanitized[] = [
                'symbol' => $symbolName,
                'interpretation' => $interpretation,
                'confidence' => $confidence
            ];
        }

        // Ensure we have at least one symbol
        if (empty($sanitized)) {
            $sanitized[] = [
                'symbol' => 'belirsiz',
                'interpretation' => 'Sembol analizi tamamlanamamıştır.',
                'confidence' => 0.3
            ];
        }

        // Sort by confidence and limit to top 15
        usort($sanitized, fn($a, $b) => $b['confidence'] <=> $a['confidence']);
        
        return array_slice($sanitized, 0, 15);
    }

    private function validateAndSanitizeThemes(array $themes): array
    {
        $sanitized = [];
        
        foreach ($themes as $theme) {
            if (!is_string($theme) || empty(trim($theme))) {
                continue;
            }

            $themeName = trim(strtolower($theme));
            
            // Validate against whitelist
            if (!in_array($themeName, $this->validThemes)) {
                $themeName = $this->mapToValidTheme($themeName);
            }

            if (!in_array($themeName, $sanitized)) {
                $sanitized[] = $themeName;
            }
        }

        // Ensure we have at least one theme
        if (empty($sanitized)) {
            $sanitized[] = 'belirsiz tema';
        }

        return array_slice($sanitized, 0, 8);
    }

    private function validateProbabilityMap(array $map): array
    {
        $sanitized = [];
        
        foreach ($map as $key => $value) {
            $score = $this->validateScore($value);
            
            // Validate key
            if (in_array($key, $this->validProbabilityKeys)) {
                $sanitized[$key] = $score;
            } else {
                // Map to valid key or skip
                $validKey = $this->mapToValidProbabilityKey($key);
                if ($validKey) {
                    $sanitized[$validKey] = $score;
                }
            }
        }

        // Ensure minimum required keys
        $requiredKeys = ['anxiety_level', 'positive_outcome', 'symbolic_meaning'];
        foreach ($requiredKeys as $key) {
            if (!isset($sanitized[$key])) {
                $sanitized[$key] = 0.5;
            }
        }

        return $sanitized;
    }

    private function sanitizeArrayField(array $data, string $field, int $maxItems): array
    {
        if (!isset($data[$field]) || !is_array($data[$field])) {
            return [];
        }

        $sanitized = [];
        foreach ($data[$field] as $item) {
            if (is_string($item) && !empty(trim($item))) {
                $sanitized[] = trim(strip_tags($item));
            }
        }

        return array_slice($sanitized, 0, $maxItems);
    }

    private function validateScore($score): float
    {
        if (!is_numeric($score)) {
            return 0.5;
        }
        
        return (float) max(0, min(1, $score));
    }

    private function mapToValidEmotion(string $emotion): string
    {
        $emotionMap = [
            'happy' => 'mutluluk',
            'sad' => 'hüzün', 
            'angry' => 'öfke',
            'scared' => 'korku',
            'worried' => 'kaygı',
            'excited' => 'heyecan',
            'calm' => 'huzur',
            'surprised' => 'şaşkınlık',
            'confused' => 'karışık'
        ];

        return $emotionMap[$emotion] ?? 'belirsiz';
    }

    private function mapToValidSymbol(string $symbol): string
    {
        $symbolMap = [
            'water' => 'su',
            'house' => 'ev',
            'tree' => 'ağaç',
            'bird' => 'kuş',
            'car' => 'araba',
            'door' => 'kapı',
            'window' => 'pencere',
            'sun' => 'güneş',
            'moon' => 'ay'
        ];

        return $symbolMap[$symbol] ?? 'bilinmeyen';
    }

    private function mapToValidTheme(string $theme): string
    {
        $themeMap = [
            'family' => 'aile ilişkileri',
            'work' => 'kariyer',
            'love' => 'romantik ilişkiler',
            'fear' => 'korku ve kaygı',
            'growth' => 'kişisel gelişim',
            'freedom' => 'özgürlük arayışı',
            'identity' => 'kimlik arayışı'
        ];

        return $themeMap[$theme] ?? 'belirsiz tema';
    }

    private function mapToValidProbabilityKey(string $key): ?string
    {
        $keyMap = [
            'lucid' => 'lucid_dream_indicator',
            'anxiety' => 'anxiety_level',
            'positive' => 'positive_outcome',
            'symbolic' => 'symbolic_meaning',
            'emotional' => 'emotional_intensity',
            'memory' => 'memory_processing'
        ];

        foreach ($keyMap as $pattern => $validKey) {
            if (stripos($key, $pattern) !== false) {
                return $validKey;
            }
        }

        return null;
    }

    private function sanitizeInterpretation(string $interpretation): string
    {
        $clean = trim(strip_tags($interpretation));
        
        // Remove therapeutic language
        $therapeuticPatterns = [
            '/\b(therapy|treatment|diagnosis)\b/i' => 'analiz',
            '/\byou should see a doctor\b/i' => 'profesyonel görüş alabilirsiniz',
            '/\bmental illness\b/i' => 'duygusal durum'
        ];

        foreach ($therapeuticPatterns as $pattern => $replacement) {
            $clean = preg_replace($pattern, $replacement, $clean);
        }

        return $clean;
    }

    private function cleanJsonResponse(string $content): string
    {
        // Remove markdown code blocks
        $content = preg_replace('/```json\s*/', '', $content);
        $content = preg_replace('/```\s*$/', '', $content);
        $content = preg_replace('/```/', '', $content);
        
        // Find JSON block within text
        if (preg_match('/\{.*\}/s', $content, $matches)) {
            $content = $matches[0];
        }
        
        return trim($content);
    }

    private function handleParsingFailure(string $content): array
    {
        Log::warning('Using fallback parsing for malformed AI response');
        
        // Extract basic information from free text
        return [
            'summary' => $this->extractSummaryFromText($content),
            'emotions' => $this->extractEmotionsFromText($content),
            'symbols' => $this->extractSymbolsFromText($content),
            'themes' => ['genel tema'],
            'probability_map' => [
                'anxiety_level' => 0.5,
                'positive_outcome' => 0.5,
                'symbolic_meaning' => 0.3
            ],
            'cautions' => ['Bu analiz otomatik fallback ile oluşturulmuştur.'],
            'suggestions' => ['Daha detaylı analiz için tekrar deneyin.'],
            'confidence_score' => 0.2
        ];
    }

    private function extractSummaryFromText(string $content): string
    {
        $sentences = preg_split('/[.!?]+/', $content);
        $bestSentence = '';
        
        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if (strlen($sentence) > 20 && strlen($sentence) < 200) {
                $bestSentence = $sentence;
                break;
            }
        }
        
        return $bestSentence ?: 'Rüya analizi tamamlanamamıştır.';
    }

    private function extractEmotionsFromText(string $content): array
    {
        $emotions = [];
        
        foreach ($this->emotionValidationList as $emotion) {
            if (stripos($content, $emotion) !== false) {
                $emotions[] = [
                    'emotion' => $emotion,
                    'score' => 0.6
                ];
            }
        }
        
        return $emotions ?: [['emotion' => 'belirsiz', 'score' => 0.5]];
    }

    private function extractSymbolsFromText(string $content): array
    {
        $symbols = [];
        
        foreach ($this->symbolValidationList as $symbol) {
            if (stripos($content, $symbol) !== false) {
                $symbols[] = [
                    'symbol' => $symbol,
                    'interpretation' => 'Metinde tespit edilmiştir.',
                    'confidence' => 0.4
                ];
            }
        }
        
        return $symbols ?: [[
            'symbol' => 'belirsiz',
            'interpretation' => 'Sembol analizi yapılamadı.',
            'confidence' => 0.2
        ]];
    }
}