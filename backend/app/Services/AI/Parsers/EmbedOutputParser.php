<?php

namespace App\Services\AI\Parsers;

use App\Services\AI\Exceptions\AiParsingException;
use Illuminate\Support\Facades\Log;

class EmbedOutputParser
{
    private int $expectedDimensions;

    public function __construct()
    {
        $this->expectedDimensions = config('ai.embeddings.dimensions', 1536);
    }

    public function parseEmbeddingResponse($data): array
    {
        if (is_string($data)) {
            try {
                $data = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $e) {
                throw new AiParsingException('Invalid JSON in embedding response: ' . $e->getMessage());
            }
        }

        if (!is_array($data)) {
            throw new AiParsingException('Embedding response must be an array');
        }

        // Handle different provider response formats
        $embedding = $this->extractEmbeddingVector($data);
        
        // Validate the embedding
        $validated = $this->validateEmbedding($embedding);
        
        Log::debug('Embedding parsed successfully', [
            'dimensions' => count($validated),
            'vector_norm' => $this->calculateVectorNorm($validated)
        ]);

        return $validated;
    }

    private function extractEmbeddingVector(array $data): array
    {
        // OpenAI format: {"data": [{"embedding": [...]}]}
        if (isset($data['data'][0]['embedding'])) {
            return $data['data'][0]['embedding'];
        }

        // Anthropic format (hypothetical): {"embedding": [...]}
        if (isset($data['embedding'])) {
            return $data['embedding'];
        }

        // Vertex AI format (hypothetical): {"predictions": [{"embeddings": [...]}]}
        if (isset($data['predictions'][0]['embeddings'])) {
            return $data['predictions'][0]['embeddings'];
        }

        // Direct array format
        if (isset($data[0]) && is_numeric($data[0])) {
            return $data;
        }

        throw new AiParsingException('Unable to extract embedding vector from response');
    }

    private function validateEmbedding(array $embedding): array
    {
        if (empty($embedding)) {
            throw new AiParsingException('Embedding vector is empty');
        }

        // Check dimensions
        $actualDimensions = count($embedding);
        if ($actualDimensions !== $this->expectedDimensions) {
            Log::warning('Embedding dimension mismatch', [
                'expected' => $this->expectedDimensions,
                'actual' => $actualDimensions
            ]);
            
            // Adjust if necessary
            $embedding = $this->adjustDimensions($embedding, $this->expectedDimensions);
        }

        // Validate all values are numeric
        foreach ($embedding as $index => $value) {
            if (!is_numeric($value)) {
                throw new AiParsingException("Invalid embedding value at index {$index}: {$value}");
            }
            
            // Convert to float and validate range
            $embedding[$index] = (float) $value;
            
            if (!is_finite($embedding[$index])) {
                throw new AiParsingException("Invalid embedding value at index {$index}: not finite");
            }
        }

        // Normalize the vector if needed
        $embedding = $this->normalizeVector($embedding);

        return $embedding;
    }

    private function adjustDimensions(array $embedding, int $targetDimensions): array
    {
        $currentDimensions = count($embedding);

        if ($currentDimensions > $targetDimensions) {
            // Truncate
            return array_slice($embedding, 0, $targetDimensions);
        } elseif ($currentDimensions < $targetDimensions) {
            // Pad with zeros
            return array_pad($embedding, $targetDimensions, 0.0);
        }

        return $embedding;
    }

    private function normalizeVector(array $vector): array
    {
        $norm = $this->calculateVectorNorm($vector);
        
        if ($norm == 0) {
            throw new AiParsingException('Cannot normalize zero vector');
        }

        // Only normalize if the vector is not already unit length
        if (abs($norm - 1.0) > 0.001) {
            for ($i = 0; $i < count($vector); $i++) {
                $vector[$i] = $vector[$i] / $norm;
            }
            
            Log::debug('Vector normalized', [
                'original_norm' => $norm,
                'new_norm' => $this->calculateVectorNorm($vector)
            ]);
        }

        return $vector;
    }

    private function calculateVectorNorm(array $vector): float
    {
        $sumSquares = 0;
        foreach ($vector as $value) {
            $sumSquares += $value * $value;
        }
        
        return sqrt($sumSquares);
    }

    public function formatForDatabase(array $embedding): string
    {
        // Format as PostgreSQL array for pgvector
        return '[' . implode(',', $embedding) . ']';
    }

    public function parseFromDatabase(string $dbValue): array
    {
        // Parse PostgreSQL array format
        $cleaned = trim($dbValue, '[]');
        $values = explode(',', $cleaned);
        
        return array_map('floatval', $values);
    }

    public function calculateCosineSimilarity(array $vector1, array $vector2): float
    {
        if (count($vector1) !== count($vector2)) {
            throw new AiParsingException('Vectors must have same dimensions for similarity calculation');
        }

        $dotProduct = 0;
        $norm1 = 0;
        $norm2 = 0;

        for ($i = 0; $i < count($vector1); $i++) {
            $dotProduct += $vector1[$i] * $vector2[$i];
            $norm1 += $vector1[$i] * $vector1[$i];
            $norm2 += $vector2[$i] * $vector2[$i];
        }

        $norm1 = sqrt($norm1);
        $norm2 = sqrt($norm2);

        if ($norm1 == 0 || $norm2 == 0) {
            return 0.0;
        }

        return $dotProduct / ($norm1 * $norm2);
    }

    public function validateEmbeddingQuality(array $embedding): array
    {
        $issues = [];
        
        // Check for all zeros
        if (array_sum(array_map('abs', $embedding)) < 0.001) {
            $issues[] = [
                'type' => 'zero_vector',
                'message' => 'Embedding appears to be zero vector',
                'severity' => 'high'
            ];
        }

        // Check for unusual distribution
        $mean = array_sum($embedding) / count($embedding);
        $variance = 0;
        foreach ($embedding as $value) {
            $variance += pow($value - $mean, 2);
        }
        $variance /= count($embedding);
        $stdDev = sqrt($variance);

        if ($stdDev < 0.01) {
            $issues[] = [
                'type' => 'low_variance',
                'message' => 'Embedding has unusually low variance',
                'severity' => 'medium'
            ];
        }

        // Check for extreme values
        $maxValue = max($embedding);
        $minValue = min($embedding);
        
        if ($maxValue > 10 || $minValue < -10) {
            $issues[] = [
                'type' => 'extreme_values',
                'message' => 'Embedding contains extreme values',
                'severity' => 'medium'
            ];
        }

        return [
            'is_valid' => empty(array_filter($issues, fn($issue) => $issue['severity'] === 'high')),
            'quality_score' => $this->calculateQualityScore($embedding, $issues),
            'statistics' => [
                'dimensions' => count($embedding),
                'mean' => $mean,
                'std_dev' => $stdDev,
                'min_value' => $minValue,
                'max_value' => $maxValue,
                'norm' => $this->calculateVectorNorm($embedding)
            ],
            'issues' => $issues
        ];
    }

    private function calculateQualityScore(array $embedding, array $issues): float
    {
        $baseScore = 1.0;
        
        foreach ($issues as $issue) {
            switch ($issue['severity']) {
                case 'high':
                    $baseScore -= 0.5;
                    break;
                case 'medium':
                    $baseScore -= 0.2;
                    break;
                case 'low':
                    $baseScore -= 0.1;
                    break;
            }
        }

        return max(0.0, $baseScore);
    }

    /**
     * Create a fallback embedding when AI service fails
     */
    public function createFallbackEmbedding(): array
    {
        Log::warning('Creating fallback embedding due to service failure');
        
        // Generate a random but consistent embedding
        $embedding = [];
        for ($i = 0; $i < $this->expectedDimensions; $i++) {
            // Use deterministic randomness based on index
            $seed = $i * 37; // Prime number for better distribution
            mt_srand($seed);
            $embedding[] = (mt_rand(-1000, 1000) / 1000) * 0.1; // Small random values
        }

        // Normalize to ensure it's a valid unit vector
        return $this->normalizeVector($embedding);
    }

    /**
     * Batch validate multiple embeddings
     */
    public function batchValidate(array $embeddings): array
    {
        $results = [];
        
        foreach ($embeddings as $index => $embedding) {
            try {
                $validated = $this->validateEmbedding($embedding);
                $quality = $this->validateEmbeddingQuality($validated);
                
                $results[] = [
                    'index' => $index,
                    'status' => 'valid',
                    'embedding' => $validated,
                    'quality' => $quality
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'index' => $index,
                    'status' => 'error',
                    'error' => $e->getMessage(),
                    'embedding' => null,
                    'quality' => null
                ];
            }
        }

        return $results;
    }
}