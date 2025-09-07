<?php

namespace Tests\Unit\AI;

use Tests\TestCase;
use App\Services\AI\Parsers\AnalysisOutputParser;
use App\Services\AI\Parsers\EmbedOutputParser;
use App\Services\AI\Privacy\PIIScrubber;
use App\Services\AI\CircuitBreaker\CircuitBreakerManager;
use App\Services\AI\Exceptions\AiParsingException;
use App\Services\AI\Exceptions\CircuitBreakerException;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AnalysisPromptTest extends TestCase
{
    use RefreshDatabase;

    private AnalysisOutputParser $analysisParser;
    private EmbedOutputParser $embedParser;
    private PIIScrubber $piiScrubber;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->analysisParser = new AnalysisOutputParser();
        $this->embedParser = new EmbedOutputParser();
        $this->piiScrubber = new PIIScrubber();
    }

    public function test_analysis_parser_validates_valid_json(): void
    {
        $validJson = json_encode([
            'summary' => 'Bu rüya kişisel gelişim hakkında içgörüler sunuyor.',
            'emotions' => [
                ['emotion' => 'huzur', 'score' => 0.8],
                ['emotion' => 'merak', 'score' => 0.6]
            ],
            'symbols' => [
                [
                    'symbol' => 'uçmak',
                    'interpretation' => 'Özgürlük arzusunu temsil ediyor',
                    'confidence' => 0.9
                ]
            ],
            'themes' => ['kişisel gelişim', 'özgürlük arayışı'],
            'probability_map' => [
                'anxiety_level' => 0.3,
                'positive_outcome' => 0.8,
                'symbolic_meaning' => 0.9
            ],
            'cautions' => ['Bu bir olasılık analizidir'],
            'suggestions' => ['Yaratıcılığınızı keşfedin'],
            'confidence_score' => 0.85
        ]);

        $result = $this->analysisParser->parseAndValidate($validJson);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('emotions', $result);
        $this->assertArrayHasKey('symbols', $result);
        $this->assertArrayHasKey('themes', $result);
        $this->assertArrayHasKey('probability_map', $result);
        $this->assertEquals(0.85, $result['confidence_score']);
    }

    public function test_analysis_parser_handles_malformed_json(): void
    {
        $malformedJson = '{"summary": "Test", "emotions": [invalid}';

        $result = $this->analysisParser->parseAndValidate($malformedJson);

        // Should return fallback structure
        $this->assertIsArray($result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('emotions', $result);
        $this->assertLessThan(0.5, $result['confidence_score']); // Low confidence for fallback
    }

    public function test_analysis_parser_sanitizes_therapeutic_language(): void
    {
        $jsonWithTherapeuticLanguage = json_encode([
            'summary' => 'You need therapy for your depression and should be diagnosed immediately.',
            'emotions' => [['emotion' => 'depressed', 'score' => 0.9]],
            'symbols' => [['symbol' => 'death', 'interpretation' => 'You will die soon', 'confidence' => 0.8]],
            'themes' => ['mental illness'],
            'probability_map' => ['anxiety_level' => 0.5, 'positive_outcome' => 0.5, 'symbolic_meaning' => 0.5]
        ]);

        $result = $this->analysisParser->parseAndValidate($jsonWithTherapeuticLanguage);

        // Should sanitize therapeutic language
        $this->assertStringNotContainsString('therapy', $result['summary']);
        $this->assertStringNotContainsString('diagnosed', $result['summary']);
        $this->assertStringNotContainsString('depression', $result['summary']);
    }

    public function test_analysis_parser_validates_emotion_scores(): void
    {
        $jsonWithInvalidScores = json_encode([
            'summary' => 'Test summary',
            'emotions' => [
                ['emotion' => 'mutluluk', 'score' => 1.5], // Invalid: > 1
                ['emotion' => 'kaygı', 'score' => -0.2],   // Invalid: < 0
                ['emotion' => 'huzur', 'score' => 0.7]     // Valid
            ],
            'symbols' => [['symbol' => 'su', 'interpretation' => 'Test', 'confidence' => 0.5]],
            'themes' => ['test'],
            'probability_map' => ['anxiety_level' => 0.5, 'positive_outcome' => 0.5, 'symbolic_meaning' => 0.5]
        ]);

        $result = $this->analysisParser->parseAndValidate($jsonWithInvalidScores);

        // Should normalize scores to 0-1 range
        foreach ($result['emotions'] as $emotion) {
            $this->assertGreaterThanOrEqual(0, $emotion['score']);
            $this->assertLessThanOrEqual(1, $emotion['score']);
        }
    }

    public function test_embedding_parser_validates_dimensions(): void
    {
        $embedding = array_fill(0, 1536, 0.5); // OpenAI ada-002 dimensions
        
        $result = $this->embedParser->parseEmbeddingResponse($embedding);

        $this->assertCount(1536, $result);
        $this->assertIsFloat($result[0]);
    }

    public function test_embedding_parser_handles_dimension_mismatch(): void
    {
        $wrongDimensionEmbedding = array_fill(0, 768, 0.5); // Wrong dimensions
        
        $result = $this->embedParser->parseEmbeddingResponse($wrongDimensionEmbedding);

        // Should adjust to expected dimensions
        $this->assertCount(1536, $result);
    }

    public function test_embedding_parser_validates_openai_format(): void
    {
        $openaiResponse = [
            'data' => [
                ['embedding' => array_fill(0, 1536, 0.1)]
            ]
        ];

        $result = $this->embedParser->parseEmbeddingResponse($openaiResponse);

        $this->assertCount(1536, $result);
        $this->assertIsArray($result);
    }

    public function test_pii_scrubber_removes_names(): void
    {
        $contentWithPII = 'Rüyamda Ahmet Yılmaz ile konuşuyordum ve Fatma Hanım da vardı.';

        $result = $this->piiScrubber->scrubContent($contentWithPII);

        $this->assertTrue($result['has_pii']);
        $this->assertGreaterThan(0, $result['replacement_count']);
        $this->assertStringNotContainsString('Ahmet Yılmaz', $result['scrubbed_content']);
        $this->assertStringNotContainsString('Fatma Hanım', $result['scrubbed_content']);
        $this->assertStringContainsString('[', $result['scrubbed_content']); // Contains replacement markers
    }

    public function test_pii_scrubber_removes_locations(): void
    {
        $contentWithLocation = 'İstanbul\'da Kadıköy mahallesi\'nde yürüyordum.';

        $result = $this->piiScrubber->scrubContent($contentWithLocation);

        $this->assertTrue($result['has_pii']);
        $this->assertStringNotContainsString('İstanbul', $result['scrubbed_content']);
        $this->assertStringNotContainsString('Kadıköy', $result['scrubbed_content']);
    }

    public function test_pii_scrubber_validates_content_safety(): void
    {
        $safeContent = 'Rüyamda uçuyordum ve çok mutluydum.';
        $unsafeContent = 'Mehmet Öz 05551234567 numaralı telefonla aradı.';

        $safeResult = $this->piiScrubber->validateContentSafety($safeContent);
        $unsafeResult = $this->piiScrubber->validateContentSafety($unsafeContent);

        $this->assertTrue($safeResult['is_safe']);
        $this->assertEquals('low', $safeResult['risk_level']);
        
        $this->assertFalse($unsafeResult['is_safe']);
        $this->assertEquals('high', $unsafeResult['risk_level']);
    }

    public function test_circuit_breaker_opens_after_failures(): void
    {
        $circuitBreaker = new CircuitBreakerManager('test_service');

        // Simulate multiple failures
        for ($i = 0; $i < 5; $i++) {
            try {
                $circuitBreaker->call(function() {
                    throw new \Exception('Service failure');
                });
            } catch (\Exception $e) {
                // Expected to fail
            }
        }

        // Should throw CircuitBreakerException on next call
        $this->expectException(CircuitBreakerException::class);
        $circuitBreaker->call(function() {
            return 'success';
        });
    }

    public function test_circuit_breaker_returns_fallback_data(): void
    {
        $circuitBreaker = new CircuitBreakerManager('test_service_with_fallback');

        // Trigger failures to open circuit
        for ($i = 0; $i < 5; $i++) {
            try {
                $circuitBreaker->call(function() {
                    throw new \Exception('Service failure');
                });
            } catch (\Exception $e) {
                // Expected
            }
        }

        $fallbackData = ['fallback' => true];
        $result = $circuitBreaker->call(function() {
            throw new \Exception('Service failure');
        }, $fallbackData);

        $this->assertEquals($fallbackData, $result);
    }

    public function test_circuit_breaker_status_reporting(): void
    {
        $circuitBreaker = new CircuitBreakerManager('test_status_service');

        $status = $circuitBreaker->getStatus();

        $this->assertArrayHasKey('service', $status);
        $this->assertArrayHasKey('state', $status);
        $this->assertArrayHasKey('failure_count', $status);
        $this->assertArrayHasKey('is_available', $status);
        $this->assertEquals('test_status_service', $status['service']);
        $this->assertTrue($status['is_available']); // Should start available
    }

    /** @dataProvider sampleDreamProvider */
    public function test_end_to_end_dream_analysis_validation(string $dreamContent, array $expectedStructure): void
    {
        // Step 1: PII Scrubbing
        $piiResult = $this->piiScrubber->scrubContent($dreamContent);
        $scrubbedContent = $piiResult['scrubbed_content'];

        // Step 2: Mock AI Response (simulate what AI would return)
        $mockAiResponse = json_encode([
            'summary' => 'Bu rüya ' . $expectedStructure['theme'] . ' hakkında içgörüler sunuyor.',
            'emotions' => [
                ['emotion' => $expectedStructure['primary_emotion'], 'score' => 0.8],
                ['emotion' => 'merak', 'score' => 0.5]
            ],
            'symbols' => [
                [
                    'symbol' => $expectedStructure['primary_symbol'],
                    'interpretation' => 'Sembolik anlam analizi',
                    'confidence' => 0.7
                ]
            ],
            'themes' => [$expectedStructure['theme']],
            'probability_map' => [
                'anxiety_level' => $expectedStructure['anxiety_level'],
                'positive_outcome' => 0.7,
                'symbolic_meaning' => 0.8
            ],
            'confidence_score' => 0.75
        ]);

        // Step 3: Parse and Validate
        $result = $this->analysisParser->parseAndValidate($mockAiResponse);

        // Assertions
        $this->assertIsArray($result);
        $this->assertStringContainsString($expectedStructure['theme'], $result['summary']);
        $this->assertEquals($expectedStructure['primary_emotion'], $result['emotions'][0]['emotion']);
        $this->assertEquals($expectedStructure['primary_symbol'], $result['symbols'][0]['symbol']);
        $this->assertContains($expectedStructure['theme'], $result['themes']);
        $this->assertEquals($expectedStructure['anxiety_level'], $result['probability_map']['anxiety_level']);
        $this->assertGreaterThan(0.5, $result['confidence_score']);
    }

    public static function sampleDreamProvider(): array
    {
        return [
            'flying_dream' => [
                'dream_content' => 'Rüyamda uçuyordum, çok özgür hissediyordum.',
                'expected_structure' => [
                    'theme' => 'özgürlük arayışı',
                    'primary_emotion' => 'huzur',
                    'primary_symbol' => 'uçmak',
                    'anxiety_level' => 0.2
                ]
            ],
            'water_dream' => [
                'dream_content' => 'Denizde yüzüyordum, sular çok berraktı.',
                'expected_structure' => [
                    'theme' => 'iç huzur',
                    'primary_emotion' => 'huzur',
                    'primary_symbol' => 'su',
                    'anxiety_level' => 0.1
                ]
            ],
            'chase_dream' => [
                'dream_content' => 'Birisi beni kovalıyordu, çok korkmuştum.',
                'expected_structure' => [
                    'theme' => 'korku ve kaygı',
                    'primary_emotion' => 'korku',
                    'primary_symbol' => 'kaçmak',
                    'anxiety_level' => 0.8
                ]
            ]
        ];
    }

    public function test_embedding_similarity_calculation(): void
    {
        $vector1 = array_fill(0, 1536, 1.0);
        $vector2 = array_fill(0, 1536, 1.0);
        $vector3 = array_fill(0, 1536, 0.0);

        // Identical vectors should have similarity of 1
        $similarity1 = $this->embedParser->calculateCosineSimilarity($vector1, $vector2);
        $this->assertEquals(1.0, $similarity1, '', 0.001);

        // Orthogonal vectors should have similarity of 0
        $similarity2 = $this->embedParser->calculateCosineSimilarity($vector1, $vector3);
        $this->assertEquals(0.0, $similarity2, '', 0.001);
    }

    public function test_embedding_quality_validation(): void
    {
        $goodEmbedding = [];
        for ($i = 0; $i < 1536; $i++) {
            $goodEmbedding[] = sin($i * 0.01); // Varied values
        }

        $badEmbedding = array_fill(0, 1536, 0.0); // All zeros

        $goodQuality = $this->embedParser->validateEmbeddingQuality($goodEmbedding);
        $badQuality = $this->embedParser->validateEmbeddingQuality($badEmbedding);

        $this->assertTrue($goodQuality['is_valid']);
        $this->assertGreaterThan(0.5, $goodQuality['quality_score']);

        $this->assertFalse($badQuality['is_valid']);
        $this->assertLessThan(0.5, $badQuality['quality_score']);
    }
}