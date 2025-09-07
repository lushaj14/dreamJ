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

class VertexAdapter implements AiProviderInterface
{
    private array $config;
    private string $projectId;
    private string $location;
    private ?string $accessToken = null;

    public function __construct(
        private PromptTemplateManager $templateManager,
        private ResponseParser $responseParser
    ) {
        $this->config = config('ai.providers.vertex');
        $this->projectId = $this->config['project_id'] ?? 'stub_project';
        $this->location = $this->config['location'] ?? 'us-central1';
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
            $accessToken = $this->getAccessToken();
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ])->timeout($this->config['timeout'] ?? 30)
            ->post($this->getEndpoint('/generateContent'), [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $prompt['system'] . "\n\n" . $prompt['user']]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'maxOutputTokens' => 2000,
                    'temperature' => 0.7,
                ],
                'safetySettings' => [
                    [
                        'category' => 'HARM_CATEGORY_HARASSMENT',
                        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                    ],
                    [
                        'category' => 'HARM_CATEGORY_HATE_SPEECH',
                        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                    ]
                ]
            ]);

            if (!$response->successful()) {
                throw new AiProviderException(
                    "Vertex AI API error: {$response->status()} - {$response->body()}"
                );
            }

            $data = $response->json();
            $content = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            
            $parsedResponse = $this->responseParser->parseAnalysisResponse($content);
            
            // Generate embedding using Vertex text embedding API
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
            Log::error('Vertex AI dream analysis failed', [
                'error' => $e->getMessage(),
                'dream_content_length' => strlen($request->dreamContent)
            ]);
            
            throw new AiProviderException(
                'Failed to analyze dream with Vertex AI: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    public function generateShareCard(GenerateShareCardRequest $request): ShareCardResponse
    {
        if ($this->isStubMode()) {
            return new ShareCardResponse(
                title: 'Vertex AI Rüya Kartı',
                description: 'Gemini tarafından analiz edilen rüyanızın kısa özeti.',
                imagePrompt: 'A futuristic, AI-generated dreamscape with cosmic elements',
                cardData: [
                    'template' => 'vertex_style',
                    'main_emotion' => 'hayal gücü',
                    'key_symbol' => 'yıldızlar',
                    'insight' => 'Bu rüya teknoloji ve insan ruhunun buluşma noktasını temsil ediyor.'
                ]
            );
        }

        try {
            $prompt = $this->templateManager->buildShareCardPrompt($request);
            $accessToken = $this->getAccessToken();
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ])->timeout($this->config['timeout'] ?? 30)
            ->post($this->getEndpoint('/generateContent'), [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $prompt['system'] . "\n\n" . $prompt['user']]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'maxOutputTokens' => 1000,
                    'temperature' => 0.8,
                ]
            ]);

            if (!$response->successful()) {
                throw new AiProviderException("Vertex AI share card error: {$response->body()}");
            }

            $data = $response->json();
            $content = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            
            $parsedCard = $this->responseParser->parseShareCardResponse($content);

            return new ShareCardResponse(
                title: $parsedCard['title'],
                description: $parsedCard['description'],
                imagePrompt: $parsedCard['image_prompt'],
                cardData: $parsedCard['card_data']
            );

        } catch (\Exception $e) {
            Log::error('Vertex AI share card generation failed', [
                'error' => $e->getMessage()
            ]);
            
            throw new AiProviderException(
                'Failed to generate share card with Vertex AI: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    public function generateEmbedding(EmbeddingRequest $request): EmbeddingResponse
    {
        if ($this->isStubMode()) {
            // Generate a deterministic embedding based on content
            $words = str_word_count($request->text, 1);
            $embedding = [];
            
            // Create a more sophisticated mock embedding based on word patterns
            for ($i = 0; $i < 768; $i++) { // Vertex typically uses 768-dimensional embeddings
                $value = 0;
                foreach ($words as $j => $word) {
                    $value += sin(($i + $j) * strlen($word) * 0.1) * 0.1;
                }
                $embedding[] = tanh($value); // Normalize to [-1, 1]
            }
            
            return new EmbeddingResponse($embedding);
        }

        try {
            $accessToken = $this->getAccessToken();
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ])->post($this->getEmbeddingEndpoint(), [
                'instances' => [
                    ['content' => $request->text]
                ]
            ]);

            if (!$response->successful()) {
                throw new AiProviderException("Vertex AI embedding error: {$response->body()}");
            }

            $data = $response->json();
            $embedding = $data['predictions'][0]['embeddings']['values'] ?? [];

            return new EmbeddingResponse($embedding);

        } catch (\Exception $e) {
            Log::error('Vertex AI embedding generation failed', [
                'error' => $e->getMessage(),
                'text_length' => strlen($request->text)
            ]);
            
            throw new AiProviderException(
                'Failed to generate embedding with Vertex AI: ' . $e->getMessage(),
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
            $accessToken = $this->getAccessToken();
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
            ])->timeout(5)->post($this->getEndpoint('/generateContent'), [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => 'test']]
                    ]
                ],
                'generationConfig' => ['maxOutputTokens' => 1]
            ]);

            return $response->successful();
        } catch (\Exception) {
            return false;
        }
    }

    public function getName(): string
    {
        return 'vertex';
    }

    public function getSupportedModels(): array
    {
        return $this->config['models'] ?? [];
    }

    private function isStubMode(): bool
    {
        return $this->projectId === 'stub_project' || app()->environment('testing');
    }

    private function getAccessToken(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        // In production, you would use Google Cloud SDK or service account key
        // For now, we'll use a placeholder
        $credentialsPath = $this->config['credentials_path'] ?? null;
        
        if (!$credentialsPath || !file_exists($credentialsPath)) {
            throw new AiProviderException('Google Cloud credentials not found');
        }

        // This is a simplified implementation
        // In production, you should use proper Google Auth libraries
        $this->accessToken = 'mock_access_token';
        
        return $this->accessToken;
    }

    private function getEndpoint(string $path = ''): string
    {
        $model = $this->config['models']['analysis'] ?? 'gemini-pro';
        return "https://{$this->location}-aiplatform.googleapis.com/v1/projects/{$this->projectId}/locations/{$this->location}/publishers/google/models/{$model}:generateContent" . $path;
    }

    private function getEmbeddingEndpoint(): string
    {
        return "https://{$this->location}-aiplatform.googleapis.com/v1/projects/{$this->projectId}/locations/{$this->location}/publishers/google/models/textembedding-gecko:predict";
    }

    private function createStubAnalysisResponse(AnalysisDreamRequest $request): DreamAnalysisResponse
    {
        // Create realistic but fake analysis for development/testing
        $emotions = [
            ['emotion' => 'yaratıcılık', 'score' => 0.95],
            ['emotion' => 'umut', 'score' => 0.8],
            ['emotion' => 'merakla karışık heyecan', 'score' => 0.7]
        ];

        $symbols = [
            ['symbol' => 'işık', 'interpretation' => 'Yeni fikirlerin doğuşu ve aydınlanma', 'confidence' => 0.92],
            ['symbol' => 'köprü', 'interpretation' => 'Farklı dünyalar arasında bağlantı kurma', 'confidence' => 0.88],
            ['symbol' => 'kristal', 'interpretation' => 'Berraklık ve mükemmel yapı arayışı', 'confidence' => 0.85]
        ];

        $themes = [
            'teknolojik ilerleme',
            'gelecek vizyonu',
            'yenilikçi düşünce'
        ];

        $probabilityMap = [
            'lucid_dream_indicator' => 0.15,
            'anxiety_level' => 0.1,
            'positive_outcome' => 0.95,
            'symbolic_meaning' => 0.9
        ];

        return new DreamAnalysisResponse(
            summary: 'Bu rüya, gelecek odaklı düşüncenizi ve yenilikçi yaklaşımınızı temsil ediyor. Vertex AI\'ın analiz yaklaşımıyla, rüyanız teknoloji ve insanlık arasındaki uyumu simgeliyor.',
            emotions: $emotions,
            symbols: $symbols,
            themes: $themes,
            probabilityMap: $probabilityMap,
            suggestions: [
                'Bu rüya size yaratıcı projelerinizde cesur olmayı öğütlüyor olabilir.',
                'Teknoloji ve sanatı birleştiren projeler üzerinde çalışmayı düşünebilirsiniz.'
            ],
            confidenceScore: 0.89,
            processingTimeMs: mt_rand(1200, 3000)
        );
    }
}