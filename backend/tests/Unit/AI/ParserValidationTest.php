<?php

namespace Tests\Unit\AI;

use Tests\TestCase;
use App\Services\AI\Parsers\AnalysisOutputParser;
use App\Services\AI\Parsers\EmbedOutputParser;
use App\Services\AI\Exceptions\AiParsingException;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ParserValidationTest extends TestCase
{
    use RefreshDatabase;

    private AnalysisOutputParser $analysisParser;
    private EmbedOutputParser $embedParser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->analysisParser = new AnalysisOutputParser();
        $this->embedParser = new EmbedOutputParser();
    }

    /** @dataProvider validAnalysisResponseProvider */
    public function test_parser_accepts_valid_analysis_responses(array $analysisData): void
    {
        $json = json_encode($analysisData);
        $result = $this->analysisParser->parseAndValidate($json);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('emotions', $result);
        $this->assertArrayHasKey('symbols', $result);
        $this->assertArrayHasKey('themes', $result);
        $this->assertArrayHasKey('probability_map', $result);

        // Validate data integrity
        $this->assertIsString($result['summary']);
        $this->assertIsArray($result['emotions']);
        $this->assertIsArray($result['symbols']);
        $this->assertIsArray($result['themes']);
        $this->assertIsArray($result['probability_map']);

        // Validate emotion structure
        foreach ($result['emotions'] as $emotion) {
            $this->assertArrayHasKey('emotion', $emotion);
            $this->assertArrayHasKey('score', $emotion);
            $this->assertIsString($emotion['emotion']);
            $this->assertIsFloat($emotion['score']);
            $this->assertGreaterThanOrEqual(0, $emotion['score']);
            $this->assertLessThanOrEqual(1, $emotion['score']);
        }

        // Validate symbol structure
        foreach ($result['symbols'] as $symbol) {
            $this->assertArrayHasKey('symbol', $symbol);
            $this->assertArrayHasKey('interpretation', $symbol);
            $this->assertArrayHasKey('confidence', $symbol);
            $this->assertIsString($symbol['symbol']);
            $this->assertIsString($symbol['interpretation']);
            $this->assertIsFloat($symbol['confidence']);
            $this->assertGreaterThanOrEqual(0, $symbol['confidence']);
            $this->assertLessThanOrEqual(1, $symbol['confidence']);
        }

        // Validate probability map
        foreach ($result['probability_map'] as $key => $value) {
            $this->assertIsString($key);
            $this->assertIsFloat($value);
            $this->assertGreaterThanOrEqual(0, $value);
            $this->assertLessThanOrEqual(1, $value);
        }
    }

    /** @dataProvider invalidAnalysisResponseProvider */
    public function test_parser_handles_invalid_analysis_responses(array $analysisData, string $expectedIssue): void
    {
        $json = json_encode($analysisData);
        
        // Should not throw exception but handle gracefully
        $result = $this->analysisParser->parseAndValidate($json);
        
        // Should return valid structure even with invalid input
        $this->assertIsArray($result);
        $this->assertArrayHasKey('summary', $result);
        
        // Confidence should be lower for handled invalid responses
        if (isset($result['confidence_score'])) {
            $this->assertLessThan(0.8, $result['confidence_score']);
        }
    }

    /** @dataProvider embeddingResponseProvider */
    public function test_embedding_parser_handles_different_formats(array $embeddingData, int $expectedDimensions): void
    {
        $result = $this->embedParser->parseEmbeddingResponse($embeddingData);

        $this->assertIsArray($result);
        $this->assertCount($expectedDimensions, $result);
        
        foreach ($result as $value) {
            $this->assertIsFloat($value);
            $this->assertTrue(is_finite($value));
        }

        // Check vector is normalized
        $norm = sqrt(array_sum(array_map(fn($x) => $x * $x, $result)));
        $this->assertEqualsWithDelta(1.0, $norm, 0.001);
    }

    public function test_embedding_parser_rejects_invalid_dimensions(): void
    {
        $this->expectException(AiParsingException::class);
        
        // Empty array should throw exception
        $this->embedParser->parseEmbeddingResponse([]);
    }

    public function test_embedding_parser_handles_non_numeric_values(): void
    {
        $this->expectException(AiParsingException::class);
        
        $invalidData = array_fill(0, 1536, 'not_a_number');
        $this->embedParser->parseEmbeddingResponse($invalidData);
    }

    /** @dataProvider sampleDreamAnalysesProvider */
    public function test_parser_with_real_world_dream_samples(string $dreamContent, array $mockAiResponse): void
    {
        $json = json_encode($mockAiResponse);
        $result = $this->analysisParser->parseAndValidate($json);

        // Should always produce valid output
        $this->assertIsArray($result);
        $this->assertNotEmpty($result['summary']);
        $this->assertNotEmpty($result['emotions']);
        $this->assertNotEmpty($result['symbols']);
        $this->assertNotEmpty($result['themes']);
        
        // Validate Turkish content is preserved
        if (preg_match('/[çğıöşüÇĞIİÖŞÜ]/', $dreamContent)) {
            $this->assertMatchesRegularExpression('/[çğıöşüÇĞIİÖŞÜ]/', $result['summary']);
        }
    }

    public function test_parser_performance_with_large_responses(): void
    {
        // Create large but valid response
        $largeResponse = [
            'summary' => str_repeat('Bu rüya analizi çok detaylı bir inceleme sonucu oluşturulmuştur. ', 50),
            'emotions' => [],
            'symbols' => [],
            'themes' => [],
            'probability_map' => []
        ];

        // Add maximum allowed emotions
        for ($i = 0; $i < 10; $i++) {
            $largeResponse['emotions'][] = ['emotion' => 'test_emotion_' . $i, 'score' => 0.5];
        }

        // Add maximum allowed symbols
        for ($i = 0; $i < 15; $i++) {
            $largeResponse['symbols'][] = [
                'symbol' => 'test_symbol_' . $i,
                'interpretation' => str_repeat('Detaylı sembol analizi. ', 20),
                'confidence' => 0.7
            ];
        }

        // Add themes
        for ($i = 0; $i < 8; $i++) {
            $largeResponse['themes'][] = 'test_theme_' . $i;
        }

        $largeResponse['probability_map'] = [
            'anxiety_level' => 0.3,
            'positive_outcome' => 0.7,
            'symbolic_meaning' => 0.8,
            'emotional_intensity' => 0.6
        ];

        $startTime = microtime(true);
        $result = $this->analysisParser->parseAndValidate(json_encode($largeResponse));
        $processingTime = microtime(true) - $startTime;

        // Should complete within reasonable time (< 1 second)
        $this->assertLessThan(1.0, $processingTime);
        
        // Should handle limits correctly
        $this->assertLessThanOrEqual(10, count($result['emotions']));
        $this->assertLessThanOrEqual(15, count($result['symbols']));
        $this->assertLessThanOrEqual(8, count($result['themes']));
    }

    public static function validAnalysisResponseProvider(): array
    {
        return [
            'minimal_valid' => [
                [
                    'summary' => 'Minimal geçerli rüya analizi.',
                    'emotions' => [['emotion' => 'huzur', 'score' => 0.7]],
                    'symbols' => [['symbol' => 'su', 'interpretation' => 'Temizlik', 'confidence' => 0.8]],
                    'themes' => ['iç huzur'],
                    'probability_map' => ['anxiety_level' => 0.3, 'positive_outcome' => 0.7, 'symbolic_meaning' => 0.8]
                ]
            ],
            'complete_valid' => [
                [
                    'summary' => 'Bu rüya kişisel gelişim ve özgürlük arayışı hakkında derin içgörüler sunuyor.',
                    'emotions' => [
                        ['emotion' => 'mutluluk', 'score' => 0.8],
                        ['emotion' => 'merak', 'score' => 0.6],
                        ['emotion' => 'huzur', 'score' => 0.7]
                    ],
                    'symbols' => [
                        ['symbol' => 'uçmak', 'interpretation' => 'Özgürlük arzusu', 'confidence' => 0.9],
                        ['symbol' => 'kuş', 'interpretation' => 'Ruhsal yükselme', 'confidence' => 0.8]
                    ],
                    'themes' => ['kişisel gelişim', 'özgürlük arayışı', 'manevi arayış'],
                    'probability_map' => [
                        'anxiety_level' => 0.2,
                        'positive_outcome' => 0.9,
                        'symbolic_meaning' => 0.8,
                        'lucid_dream_indicator' => 0.3
                    ],
                    'cautions' => ['Bu bir olasılık analizidir'],
                    'suggestions' => ['Yaratıcılığınızı keşfedin', 'Yeni deneyimlere açık olun'],
                    'confidence_score' => 0.85
                ]
            ]
        ];
    }

    public static function invalidAnalysisResponseProvider(): array
    {
        return [
            'missing_summary' => [
                [
                    'emotions' => [['emotion' => 'test', 'score' => 0.5]],
                    'symbols' => [['symbol' => 'test', 'interpretation' => 'test', 'confidence' => 0.5]],
                    'themes' => ['test'],
                    'probability_map' => ['test' => 0.5]
                ],
                'missing_summary'
            ],
            'invalid_emotion_scores' => [
                [
                    'summary' => 'Test summary',
                    'emotions' => [
                        ['emotion' => 'test', 'score' => 2.0], // Invalid score
                        ['emotion' => 'test2', 'score' => -0.5] // Invalid score
                    ],
                    'symbols' => [['symbol' => 'test', 'interpretation' => 'test', 'confidence' => 0.5]],
                    'themes' => ['test'],
                    'probability_map' => ['test' => 0.5]
                ],
                'invalid_scores'
            ],
            'empty_arrays' => [
                [
                    'summary' => 'Test summary',
                    'emotions' => [],
                    'symbols' => [],
                    'themes' => [],
                    'probability_map' => []
                ],
                'empty_arrays'
            ]
        ];
    }

    public static function embeddingResponseProvider(): array
    {
        return [
            'openai_format' => [
                [
                    'data' => [
                        ['embedding' => array_fill(0, 1536, 0.1)]
                    ]
                ],
                1536
            ],
            'direct_array' => [
                array_fill(0, 1536, 0.2),
                1536
            ],
            'anthropic_format' => [
                [
                    'embedding' => array_fill(0, 1536, 0.3)
                ],
                1536
            ]
        ];
    }

    public static function sampleDreamAnalysesProvider(): array
    {
        return [
            'flying_dream' => [
                'dream_content' => 'Gökyüzünde uçuyordum, bulutların arasından geçiyordum. Çok özgür hissediyordum.',
                'mock_response' => [
                    'summary' => 'Bu rüya özgürlük arayışınızı ve sınırları aşma arzunuzu simgeliyor.',
                    'emotions' => [
                        ['emotion' => 'özgürlük', 'score' => 0.9],
                        ['emotion' => 'huzur', 'score' => 0.8]
                    ],
                    'symbols' => [
                        ['symbol' => 'uçmak', 'interpretation' => 'Kısıtlamalardan kurtulma arzusu', 'confidence' => 0.9],
                        ['symbol' => 'bulut', 'interpretation' => 'Belirsizlikle barışma', 'confidence' => 0.7]
                    ],
                    'themes' => ['özgürlük arayışı', 'kişisel gelişim'],
                    'probability_map' => [
                        'anxiety_level' => 0.1,
                        'positive_outcome' => 0.9,
                        'symbolic_meaning' => 0.9
                    ]
                ]
            ],
            'water_dream' => [
                'dream_content' => 'Berrak bir gölde yüzüyordum. Su çok temizdi ve kendimi çok sakin hissediyordum.',
                'mock_response' => [
                    'summary' => 'Bu rüya iç huzurunuzu ve duygusal temizliğinizi temsil ediyor.',
                    'emotions' => [
                        ['emotion' => 'huzur', 'score' => 0.9],
                        ['emotion' => 'sakinlik', 'score' => 0.8]
                    ],
                    'symbols' => [
                        ['symbol' => 'su', 'interpretation' => 'Duygusal arınma ve yenilenme', 'confidence' => 0.8],
                        ['symbol' => 'yüzmek', 'interpretation' => 'Duygularla uyum içinde olma', 'confidence' => 0.7]
                    ],
                    'themes' => ['iç huzur', 'duygusal denge'],
                    'probability_map' => [
                        'anxiety_level' => 0.1,
                        'positive_outcome' => 0.9,
                        'symbolic_meaning' => 0.8
                    ]
                ]
            ],
            'nightmare' => [
                'dream_content' => 'Karanlık bir koridor da kaybolmuştum. Birisi beni takip ediyordu.',
                'mock_response' => [
                    'summary' => 'Bu rüya içsel korkularınız ve güvensizlikleriniz hakkında olabilir.',
                    'emotions' => [
                        ['emotion' => 'korku', 'score' => 0.8],
                        ['emotion' => 'kaygı', 'score' => 0.7]
                    ],
                    'symbols' => [
                        ['symbol' => 'karanlık', 'interpretation' => 'Bilinmeyen durumlar', 'confidence' => 0.8],
                        ['symbol' => 'takip edilmek', 'interpretation' => 'Kaçınılan sorumluluklar', 'confidence' => 0.7]
                    ],
                    'themes' => ['korku ve kaygı', 'güvensizlik'],
                    'probability_map' => [
                        'anxiety_level' => 0.8,
                        'positive_outcome' => 0.3,
                        'symbolic_meaning' => 0.8
                    ],
                    'cautions' => ['Bu sadece bir olasılık analizidir, sürekli kabus görüyorsanız uzman desteği alabilirsiniz.']
                ]
            ]
        ];
    }
}