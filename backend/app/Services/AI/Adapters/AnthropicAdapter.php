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

class AnthropicAdapter implements AiProviderInterface
{
    private string $apiKey;
    private string $baseUrl;
    private array $config;

    public function __construct(
        private PromptTemplateManager $templateManager,
        private ResponseParser $responseParser
    ) {
        $this->config = config('ai.providers.anthropic');
        $this->apiKey = $this->config['api_key'] ?? 'stub_key';
        $this->baseUrl = $this->config['base_url'] ?? 'https://api.anthropic.com';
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
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
            ])->timeout($this->config['timeout'] ?? 30)
            ->post($this->baseUrl . '/v1/messages', [
                'model' => $this->config['models']['analysis'],
                'max_tokens' => $this->config['max_tokens'] ?? 2000,
                'temperature' => $this->config['temperature'] ?? 0.7,
                'system' => $prompt['system'],
                'messages' => [
                    ['role' => 'user', 'content' => $prompt['user']]
                ]
            ]);

            if (!$response->successful()) {
                throw new AiProviderException(
                    "Anthropic API error: {$response->status()} - {$response->body()}"
                );
            }

            $data = $response->json();
            $content = $data['content'][0]['text'] ?? '';
            
            $parsedResponse = $this->responseParser->parseAnalysisResponse($content);
            
            // Note: Anthropic doesn't have embeddings, so we use a mock vector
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
            Log::error('Anthropic dream analysis failed', [
                'error' => $e->getMessage(),
                'dream_content_length' => strlen($request->dreamContent)
            ]);
            
            throw new AiProviderException(
                'Failed to analyze dream with Anthropic: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    public function generateShareCard(GenerateShareCardRequest $request): ShareCardResponse
    {
        if ($this->isStubMode()) {
            return new ShareCardResponse(
                title: 'Anthropic Rüya Kartı',
                description: 'Claude tarafından analiz edilen rüyanızın kısa özeti.',
                imagePrompt: 'A mystical, dreamy illustration representing deep subconscious thoughts',
                cardData: [
                    'template' => 'anthropic_style',
                    'main_emotion' => 'derinlik',
                    'key_symbol' => 'yolculuk',
                    'insight' => 'Bu rüya bilinçaltınızın size önemli bir mesaj vermeye çalıştığını gösteriyor.'
                ]
            );
        }

        try {
            $prompt = $this->templateManager->buildShareCardPrompt($request);
            
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
            ])->timeout($this->config['timeout'] ?? 30)
            ->post($this->baseUrl . '/v1/messages', [
                'model' => $this->config['models']['analysis'],
                'max_tokens' => 1000,
                'temperature' => 0.8,
                'system' => $prompt['system'],
                'messages' => [
                    ['role' => 'user', 'content' => $prompt['user']]
                ]
            ]);

            if (!$response->successful()) {
                throw new AiProviderException("Anthropic share card error: {$response->body()}");
            }

            $data = $response->json();
            $content = $data['content'][0]['text'] ?? '';
            
            $parsedCard = $this->responseParser->parseShareCardResponse($content);

            return new ShareCardResponse(
                title: $parsedCard['title'],
                description: $parsedCard['description'],
                imagePrompt: $parsedCard['image_prompt'],
                cardData: $parsedCard['card_data']
            );

        } catch (\Exception $e) {
            Log::error('Anthropic share card generation failed', [
                'error' => $e->getMessage()
            ]);
            
            throw new AiProviderException(
                'Failed to generate share card with Anthropic: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    public function generateEmbedding(EmbeddingRequest $request): EmbeddingResponse
    {
        // Anthropic doesn't provide embeddings API, so we use a deterministic mock
        // In production, you might want to use OpenAI's embeddings or another provider
        if ($this->isStubMode() || true) { // Always use stub for Anthropic embeddings
            // Generate a deterministic embedding based on content hash
            $hash = md5($request->text);
            $embedding = [];
            
            for ($i = 0; $i < 1536; $i++) {
                $embedding[] = (float) ((hexdec(substr($hash, $i % 32, 1)) / 15.0) * 2 - 1);
            }
            
            return new EmbeddingResponse($embedding);
        }

        throw new AiProviderException('Anthropic does not provide embeddings API. Use OpenAI or another provider.');
    }

    public function isAvailable(): bool
    {
        if ($this->isStubMode()) {
            return true;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
            ])->timeout(5)->post($this->baseUrl . '/v1/messages', [
                'model' => $this->config['models']['analysis'],
                'max_tokens' => 10,
                'messages' => [
                    ['role' => 'user', 'content' => 'Test connection']
                ]
            ]);

            return $response->successful();
        } catch (\Exception) {
            return false;
        }
    }

    public function getName(): string
    {
        return 'anthropic';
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
            ['emotion' => 'derin düşünce', 'score' => 0.9],
            ['emotion' => 'sakinlik', 'score' => 0.7],
            ['emotion' => 'merak', 'score' => 0.6]
        ];

        $symbols = [
            ['symbol' => 'labirent', 'interpretation' => 'Yaşamın karmaşıklığı ve çözüm arayışı', 'confidence' => 0.85],
            ['symbol' => 'ağaç', 'interpretation' => 'Büyüme ve köklerin derinliği', 'confidence' => 0.8],
            ['symbol' => 'ayna', 'interpretation' => 'Öz-farkındalık ve iç gözlem', 'confidence' => 0.9]
        ];

        $themes = [
            'iç yolculuk',
            'bilinçaltı keşfi',
            'kişisel dönüşüm'
        ];

        $probabilityMap = [
            'lucid_dream_indicator' => 0.1,
            'anxiety_level' => 0.2,
            'positive_outcome' => 0.9,
            'symbolic_meaning' => 0.95
        ];

        return new DreamAnalysisResponse(
            summary: 'Bu rüya, derin bir içsel yolculuğu ve bilinçaltınızın size sunduğu bilgeliği temsil ediyor. Claude\'s analiz yaklaşımıyla, rüyanız kişisel gelişiminizde önemli bir aşamayı işaret ediyor.',
            emotions: $emotions,
            symbols: $symbols,
            themes: $themes,
            probabilityMap: $probabilityMap,
            suggestions: [
                'Bu rüya size sabırlı olmayı ve içsel bilgeliğinize güvenmeyi öğretiyor olabilir.',
                'Günlük yaşamınızda daha fazla farkındalık pratiği yapmayı düşünebilirsiniz.'
            ],
            confidenceScore: 0.92,
            processingTimeMs: mt_rand(1000, 2500)
        );
    }
}