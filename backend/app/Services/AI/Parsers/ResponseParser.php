<?php

namespace App\Services\AI\Parsers;

use App\Services\AI\Exceptions\AiParsingException;
use Illuminate\Support\Facades\Log;

class ResponseParser
{
    private array $emotionKeywords = [
        'mutluluk', 'sevinç', 'neşe', 'kaygı', 'korku', 'endişe', 'huzur', 'sakinlik',
        'merak', 'şaşkınlık', 'öfke', 'kızgınlık', 'hüzün', 'melankoli', 'umut', 
        'hayal kırıklığı', 'gurur', 'güven', 'güvensizlik', 'yalnızlık', 'sevgi'
    ];

    private array $symbolKeywords = [
        'su', 'deniz', 'nehir', 'uçmak', 'kuş', 'ev', 'ev', 'yol', 'köprü',
        'ağaç', 'orman', 'hayvan', 'köpek', 'kedi', 'araba', 'kapı', 'pencere',
        'ayna', 'ateş', 'güneş', 'ay', 'yıldız', 'dağ', 'çiçek', 'anahtar'
    ];

    public function parseAnalysisResponse(string $content): array
    {
        // Clean the content
        $content = $this->cleanJsonResponse($content);

        try {
            $parsed = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            
            // Validate and sanitize response
            $validated = $this->validateAnalysisResponse($parsed);
            
            return $validated;

        } catch (\JsonException $e) {
            Log::error('Failed to parse AI analysis response as JSON', [
                'content' => substr($content, 0, 500) . '...', // Log only first 500 chars
                'error' => $e->getMessage()
            ]);
            
            // Try to extract JSON from mixed content
            return $this->extractJsonFromMixedContent($content);
        }
    }

    public function parseShareCardResponse(string $content): array
    {
        $content = $this->cleanJsonResponse($content);

        try {
            $parsed = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            
            // Validate share card response
            $this->validateShareCardResponse($parsed);
            
            return $parsed;

        } catch (\JsonException $e) {
            Log::error('Failed to parse AI share card response as JSON', [
                'content' => substr($content, 0, 500) . '...',
                'error' => $e->getMessage()
            ]);
            
            // Fallback share card
            return $this->createFallbackShareCard();
        }
    }

    private function cleanJsonResponse(string $content): string
    {
        // Remove markdown code blocks
        $content = preg_replace('/```json\s*/', '', $content);
        $content = preg_replace('/```\s*$/', '', $content);
        
        // Remove extra whitespace
        $content = trim($content);
        
        return $content;
    }

    private function validateAnalysisResponse(array $response): array
    {
        $requiredFields = ['summary', 'emotions', 'symbols', 'themes', 'probability_map'];
        
        // Ensure all required fields exist
        foreach ($requiredFields as $field) {
            if (!isset($response[$field])) {
                throw new AiParsingException("Missing required field: {$field}");
            }
        }

        // Validate and sanitize summary
        if (!is_string($response['summary']) || empty(trim($response['summary']))) {
            throw new AiParsingException("Summary must be a non-empty string");
        }
        $response['summary'] = trim($response['summary']);

        // Validate and sanitize emotions
        if (!is_array($response['emotions'])) {
            throw new AiParsingException("Emotions must be an array");
        }
        $response['emotions'] = $this->validateEmotionsArray($response['emotions']);

        // Validate and sanitize symbols
        if (!is_array($response['symbols'])) {
            throw new AiParsingException("Symbols must be an array");
        }
        $response['symbols'] = $this->validateSymbolsArray($response['symbols']);

        // Validate and sanitize themes
        if (!is_array($response['themes'])) {
            throw new AiParsingException("Themes must be an array");
        }
        $response['themes'] = $this->validateThemesArray($response['themes']);

        // Validate probability map
        if (!is_array($response['probability_map'])) {
            throw new AiParsingException("Probability map must be an array");
        }
        $response['probability_map'] = $this->validateProbabilityMap($response['probability_map']);

        // Validate optional fields
        if (isset($response['cautions']) && !is_array($response['cautions'])) {
            $response['cautions'] = [];
        }
        if (isset($response['suggestions']) && !is_array($response['suggestions'])) {
            $response['suggestions'] = [];
        }
        if (isset($response['confidence_score'])) {
            $response['confidence_score'] = $this->validateScore($response['confidence_score']);
        }

        return $response;
    }

    private function validateEmotionsArray(array $emotions): array
    {
        $validated = [];
        foreach ($emotions as $emotion) {
            if (is_array($emotion) && isset($emotion['emotion']) && isset($emotion['score'])) {
                $validated[] = [
                    'emotion' => trim((string) $emotion['emotion']),
                    'score' => $this->validateScore($emotion['score'])
                ];
            } elseif (is_string($emotion)) {
                $validated[] = [
                    'emotion' => trim($emotion),
                    'score' => 0.6 // Default score
                ];
            }
        }
        return $validated;
    }

    private function validateSymbolsArray(array $symbols): array
    {
        $validated = [];
        foreach ($symbols as $symbol) {
            if (is_array($symbol) && isset($symbol['symbol'])) {
                $validated[] = [
                    'symbol' => trim((string) $symbol['symbol']),
                    'interpretation' => trim((string) ($symbol['interpretation'] ?? 'Analiz edilmiştir')),
                    'confidence' => $this->validateScore($symbol['confidence'] ?? 0.6)
                ];
            } elseif (is_string($symbol)) {
                $validated[] = [
                    'symbol' => trim($symbol),
                    'interpretation' => 'Analiz edilmiştir',
                    'confidence' => 0.6
                ];
            }
        }
        return $validated;
    }

    private function validateThemesArray(array $themes): array
    {
        $validated = [];
        foreach ($themes as $theme) {
            if (is_string($theme) && !empty(trim($theme))) {
                $validated[] = trim($theme);
            }
        }
        return $validated;
    }

    private function validateProbabilityMap(array $map): array
    {
        $validated = [];
        $allowedKeys = ['lucid_dream_indicator', 'anxiety_level', 'positive_outcome', 'symbolic_meaning'];
        
        foreach ($map as $key => $value) {
            if (in_array($key, $allowedKeys) || is_string($key)) {
                $validated[$key] = $this->validateScore($value);
            }
        }
        
        return $validated;
    }

    private function validateScore($score): float
    {
        if (is_numeric($score)) {
            return (float) max(0, min(1, $score));
        }
        return 0.5;
    }

    private function validateShareCardResponse(array $response): void
    {
        $requiredFields = ['title', 'description', 'image_prompt', 'card_data'];
        
        foreach ($requiredFields as $field) {
            if (!isset($response[$field])) {
                throw new AiParsingException("Missing required share card field: {$field}");
            }
        }

        if (!is_string($response['title']) || empty(trim($response['title']))) {
            throw new AiParsingException("Title must be a non-empty string");
        }

        if (!is_array($response['card_data'])) {
            throw new AiParsingException("Card data must be an array");
        }
    }

    private function createFallbackShareCard(): array
    {
        return [
            'title' => 'Rüya Analizi',
            'description' => 'AI tarafından analiz edilen rüyanızın özeti.',
            'image_prompt' => 'A dreamy, ethereal landscape with soft colors representing the subconscious mind',
            'card_data' => [
                'template' => 'minimal',
                'main_emotion' => 'merak',
                'key_symbol' => 'belirsiz',
                'insight' => 'Bu rüya kişisel içgörüler içeriyor olabilir.',
                'color_palette' => ['#6B73FF', '#9B59B6', '#E8EAF6'],
                'typography' => 'modern',
                'layout' => 'centered'
            ]
        ];
    }

    private function extractJsonFromMixedContent(string $content): array
    {
        // Try to find JSON within the content
        preg_match('/\{.*\}/s', $content, $matches);
        
        if (!empty($matches[0])) {
            try {
                $parsed = json_decode($matches[0], true, 512, JSON_THROW_ON_ERROR);
                $this->validateAnalysisResponse($parsed);
                return $parsed;
            } catch (\Exception $e) {
                // Continue to fallback
            }
        }

        // Fallback: create a basic structure from the content
        Log::warning('Using fallback parsing for AI response', ['content' => $content]);
        
        return [
            'summary' => $this->extractSummary($content),
            'emotions' => $this->extractEmotions($content),
            'symbols' => $this->extractSymbols($content),
            'themes' => $this->extractThemes($content),
            'probability_map' => [],
            'confidence_score' => 0.5,
        ];
    }

    private function extractSummary(string $content): string
    {
        // Simple extraction logic
        $lines = explode("\n", $content);
        $summary = '';
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (strlen($line) > 20 && !str_contains($line, ':')) {
                $summary = $line;
                break;
            }
        }
        
        return $summary ?: 'Bu rüyanın analizi tamamlanamamıştır.';
    }

    private function extractEmotions(string $content): array
    {
        // Basic emotion extraction
        $emotions = ['mutluluk', 'kaygı', 'huzur', 'korku', 'merak'];
        $found = [];
        
        foreach ($emotions as $emotion) {
            if (stripos($content, $emotion) !== false) {
                $found[] = ['emotion' => $emotion, 'score' => 0.6];
            }
        }
        
        return $found ?: [['emotion' => 'belirsiz', 'score' => 0.5]];
    }

    private function extractSymbols(string $content): array
    {
        // Basic symbol extraction
        $commonSymbols = ['su', 'uçmak', 'ev', 'yol', 'hayvan', 'ağaç'];
        $found = [];
        
        foreach ($commonSymbols as $symbol) {
            if (stripos($content, $symbol) !== false) {
                $found[] = [
                    'symbol' => $symbol,
                    'interpretation' => "Bu sembol analiz edilmiştir",
                    'confidence' => 0.6
                ];
            }
        }
        
        return $found ?: [[
            'symbol' => 'belirsiz',
            'interpretation' => 'Sembol analizi tamamlanamamıştır',
            'confidence' => 0.3
        ]];
    }

    private function extractThemes(string $content): array
    {
        return ['genel tema', 'kişisel gelişim'];
    }
}