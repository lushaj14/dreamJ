<?php

namespace App\Services\AI\Adapters;

use App\Services\AI\Contracts\AiProviderInterface;
use App\Services\AI\DTOs\AnalysisDreamRequest;
use App\Services\AI\DTOs\DreamAnalysisResponse;
use App\Services\AI\DTOs\GenerateShareCardRequest;
use App\Services\AI\DTOs\ShareCardResponse;
use App\Services\AI\DTOs\EmbeddingRequest;
use App\Services\AI\DTOs\EmbeddingResponse;
use App\Services\AI\Exceptions\AiProviderException;
use App\Services\AI\Parsers\ResponseParser;
use App\Services\AI\Templates\PromptTemplateManager;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiAdapter implements AiProviderInterface
{
    private string $apiKey;
    private string $baseUrl;
    private array $config;

    public function __construct(
        private PromptTemplateManager $templateManager,
        private ResponseParser $responseParser
    ) {
        $this->config = config('ai.providers.openai');
        $this->apiKey = $this->config['api_key'] ?? 'stub_key';
        $this->baseUrl = $this->config['base_url'] ?? 'https://api.openai.com/v1';
    }

    public function analyzeDream(AnalysisDreamRequest $request): DreamAnalysisResponse
    {
        // In development/stub mode, return mock data
        if ($this->isStubMode()) {
            return $this->createStubAnalysisResponse($request);
        }

        $startTime = microtime(true);

        try {
            $prompt = $this->templateManager->buildAnalysisPrompt($request);
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout($this->config['timeout'] ?? 30)
            ->post($this->baseUrl . '/chat/completions', [
                'model' => $this->config['models']['analysis'],
                'messages' => [
                    ['role' => 'system', 'content' => $prompt['system']],
                    ['role' => 'user', 'content' => $prompt['user']]
                ],
                'max_tokens' => $this->config['max_tokens'],
                'temperature' => $this->config['temperature'],
            ]);

            if (!$response->successful()) {
                throw new AiProviderException(
                    "OpenAI API error: {$response->status()} - {$response->body()}"
                );
            }

            $data = $response->json();
            $content = $data['choices'][0]['message']['content'] ?? '';
            
            $parsedResponse = $this->responseParser->parseAnalysisResponse($content);
            
            // Generate embedding separately
            $embedding = $this->generateEmbedding(
                new EmbeddingRequest($request->dreamContent)
            );

            return new DreamAnalysisResponse(
                summary: $parsedResponse['summary'],
                emotions: $parsedResponse['emotions'],
                symbols: $parsedResponse['symbols'],
                themes: $parsedResponse['themes'],
                probabilityMap: $parsedResponse['probability_map'],
                cautions: $parsedResponse['cautions'] ?? null,
                suggestions: $parsedResponse['suggestions'] ?? null,
                embedding: $embedding->embedding,
                confidenceScore: $parsedResponse['confidence_score'] ?? null,
                processingTimeMs: (int)((microtime(true) - $startTime) * 1000),
                rawResponse: $data
            );

        } catch (\Exception $e) {
            Log::error('OpenAI dream analysis failed', [
                'error' => $e->getMessage(),
                'dream_content_length' => strlen($request->dreamContent)
            ]);
            
            throw new AiProviderException(
                'Failed to analyze dream with OpenAI: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    public function generateShareCard(GenerateShareCardRequest $request): ShareCardResponse
    {
        if ($this->isStubMode()) {
            return new ShareCardResponse(
                title: 'Rüya Analizi Kartı',
                description: 'AI tarafından analiz edilen rüyanızın kısa özeti.',
                imagePrompt: 'A dreamy, ethereal landscape representing the subconscious mind',
                cardData: [
                    'template' => 'default',
                    'main_emotion' => 'merak',
                    'key_symbol' => 'uçmak',
                    'insight' => 'Bu rüya özgürlük arayışınızı temsil ediyor olabilir.'
                ]
            );
        }

        // Implementation for real share card generation
        throw new AiProviderException('Share card generation not implemented in stub mode');
    }

    public function generateEmbedding(EmbeddingRequest $request): EmbeddingResponse
    {
        if ($this->isStubMode()) {
            // Generate a random embedding vector for development
            $embedding = array_fill(0, 1536, 0);
            for ($i = 0; $i < 1536; $i++) {
                $embedding[$i] = (mt_rand(-1000, 1000) / 1000);
            }
            
            return new EmbeddingResponse($embedding);
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/embeddings', [
                'model' => $this->config['models']['embedding'],
                'input' => $request->text,
            ]);

            if (!$response->successful()) {
                throw new AiProviderException("OpenAI embedding error: {$response->body()}");
            }

            $data = $response->json();
            $embedding = $data['data'][0]['embedding'] ?? [];

            return new EmbeddingResponse($embedding);

        } catch (\Exception $e) {
            Log::error('OpenAI embedding generation failed', [
                'error' => $e->getMessage(),
                'text_length' => strlen($request->text)
            ]);
            
            throw new AiProviderException(
                'Failed to generate embedding with OpenAI: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    public function isAvailable(): bool
    {
        if ($this->isStubMode()) {
            return true;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])->timeout(5)->get($this->baseUrl . '/models');

            return $response->successful();
        } catch (\Exception) {
            return false;
        }
    }

    public function getName(): string
    {
        return 'openai';
    }

    public function getSupportedModels(): array
    {
        return $this->config['models'] ?? [];
    }

    private function isStubMode(): bool
    {
        return $this->apiKey === 'stub_key' || app()->environment('testing');
    }

    private function createStubAnalysisResponse(AnalysisDreamRequest $request): DreamAnalysisResponse
    {
        // Create realistic but fake analysis for development/testing
        $emotions = [
            ['emotion' => 'merak', 'score' => 0.8],
            ['emotion' => 'huzur', 'score' => 0.6],
            ['emotion' => 'hafif kaygı', 'score' => 0.3]
        ];

        $symbols = [
            ['symbol' => 'uçmak', 'interpretation' => 'Özgürlük ve sınırları aşma arzusu', 'confidence' => 0.9],
            ['symbol' => 'su', 'interpretation' => 'Duygusal temizlik ve yenilenme', 'confidence' => 0.7],
            ['symbol' => 'ev', 'interpretation' => 'Güvenlik ve aidiyet duygusu', 'confidence' => 0.8]
        ];

        $themes = [
            'kişisel gelişim',
            'özgürlük arayışı',
            'iç huzur'
        ];

        $probabilityMap = [
            'lucid_dream_indicator' => 0.2,
            'anxiety_level' => 0.3,
            'positive_outcome' => 0.8,
            'symbolic_meaning' => 0.9
        ];

        return new DreamAnalysisResponse(
            summary: 'Bu rüya, kişisel özgürlük arayışınızı ve içsel bir yolculuğu temsil ediyor. Rüyada görülen semboller, yaşamınızda yeni olanaklar ve fırsatlar olabileceğini gösteriyor.',
            emotions: $emotions,
            symbols: $symbols,
            themes: $themes,
            probabilityMap: $probabilityMap,
            suggestions: [
                'Bu rüya size yaratıcılığınızı keşfetme konusunda ilham verebilir.',
                'Günlük yaşamınızda daha fazla özgürlük alanı yaratmayı düşünebilirsiniz.'
            ],
            confidenceScore: 0.85,
            processingTimeMs: mt_rand(800, 2000)
        );
    }
}