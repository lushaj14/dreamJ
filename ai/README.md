# DreamJournal AI Agent System

## Purpose
The DreamJournal AI Agent System provides comprehensive AI integrations for dream analysis, share card generation, and semantic search. It uses a provider-agnostic adapter pattern to support multiple AI services while ensuring outputs are structured, validated, and privacy-compliant.

## Architecture Overview

### Core Components

```
├── backend/app/Services/AI/
│   ├── Contracts/
│   │   └── AiProviderInterface.php          # Main interface for all AI providers
│   ├── Adapters/
│   │   ├── OpenAiAdapter.php               # OpenAI implementation
│   │   ├── AnthropicAdapter.php            # Anthropic Claude implementation  
│   │   └── VertexAdapter.php               # Google Vertex AI implementation
│   ├── Privacy/
│   │   └── PIIScrubber.php                 # PII detection and scrubbing
│   ├── Parsers/
│   │   ├── AnalysisOutputParser.php        # Dream analysis validation
│   │   └── EmbedOutputParser.php           # Embedding processing
│   ├── CircuitBreaker/
│   │   └── CircuitBreakerManager.php       # Fault tolerance and recovery
│   └── Templates/
│       └── PromptTemplateManager.php       # Prompt management
├── backend/resources/ai/prompts/
│   ├── analysis.system.txt                 # System prompt for dream analysis
│   ├── analysis.user.txt                   # User prompt template
│   ├── sharecard.system.txt               # Share card generation prompts
│   └── sharecard.user.txt
├── ai/
│   ├── evaluation-dataset.json            # 20 sample dreams for testing
│   └── README.md                          # This file
└── backend/tests/Unit/AI/
    ├── AnalysisPromptTest.php             # Core functionality tests
    └── ParserValidationTest.php           # Schema validation tests
```

## Setup and Configuration

### 1. Environment Configuration

Configure your preferred AI provider in `.env`:

```bash
# Primary AI Provider
AI_PROVIDER=openai

# OpenAI Configuration
AI_OPENAI_API_KEY=sk-xxx
AI_OPENAI_ANALYSIS_MODEL=gpt-4
AI_OPENAI_EMBEDDING_MODEL=text-embedding-ada-002

# Anthropic Configuration (alternative)
AI_ANTHROPIC_API_KEY=sk-ant-xxx
AI_ANTHROPIC_ANALYSIS_MODEL=claude-3-sonnet-20240229

# Vertex AI Configuration (alternative)
AI_VERTEX_PROJECT_ID=your-project-id
AI_VERTEX_LOCATION=us-central1

# Circuit Breaker Settings
AI_CIRCUIT_BREAKER_FAILURE_THRESHOLD=5
AI_CIRCUIT_BREAKER_RECOVERY_TIMEOUT=60

# Privacy and Safety
AI_ENABLE_PII_SCRUBBING=true
AI_MAX_CONTENT_LENGTH=10000

# Performance
AI_REQUESTS_PER_MINUTE=60
AI_EMBEDDING_DIMENSIONS=1536
```

### 2. Database Setup

Ensure pgvector extension is enabled for embedding storage:

```sql
CREATE EXTENSION IF NOT EXISTS vector;

-- Embeddings are stored in dream_analyses table
-- Column: embedding vector(1536)
```

### 3. Testing

Run the comprehensive test suite:

```bash
# Run all AI tests
php artisan test --filter=AI

# Run specific test files
php artisan test tests/Unit/AI/AnalysisPromptTest.php
php artisan test tests/Unit/AI/ParserValidationTest.php
```

## Core Features

### 1. Dream Analysis

Processes dream content through AI providers and returns structured analysis:

```php
use App\Services\AI\Contracts\AiProviderInterface;
use App\Services\AI\DTOs\AnalysisDreamRequest;

$request = new AnalysisDreamRequest(
    dreamContent: "Rüyamda uçuyordum ve çok özgür hissediyordum...",
    userProfile: ['age_range' => '25-35'],
    language: 'tr'
);

$response = app(AiProviderInterface::class)->analyzeDream($request);
```

**Output Schema:**
```json
{
  "summary": "Rüyanın genel özeti (2-3 cümle)",
  "emotions": [
    {"emotion": "mutluluk", "score": 0.8},
    {"emotion": "huzur", "score": 0.6}
  ],
  "symbols": [
    {
      "symbol": "uçmak",
      "interpretation": "Özgürlük arayışını temsil ediyor",
      "confidence": 0.9
    }
  ],
  "themes": ["özgürlük arayışı", "kişisel gelişim"],
  "probability_map": {
    "anxiety_level": 0.2,
    "positive_outcome": 0.9,
    "symbolic_meaning": 0.8
  },
  "cautions": ["Bu bir olasılık analizidir"],
  "suggestions": ["Yaratıcılığınızı keşfedin"],
  "confidence_score": 0.85
}
```

### 2. Share Card Generation

Creates social media-friendly dream cards:

```php
$shareCardRequest = new GenerateShareCardRequest(
    dreamAnalysis: $analysisResponse,
    template: 'mystical',
    includeWatermark: true
);

$shareCard = $aiProvider->generateShareCard($shareCardRequest);
```

### 3. Embedding Generation

Generates vector embeddings for semantic similarity search:

```php
$embeddingRequest = new EmbeddingRequest("Rüya içeriği...");
$embedding = $aiProvider->generateEmbedding($embeddingRequest);

// Stored in PostgreSQL with pgvector
$dreamAnalysis->embedding = $embedding->embedding;
```

### 4. Privacy Protection

Automatically scrubs PII from dream content before AI processing:

```php
use App\Services\AI\Privacy\PIIScrubber;

$scrubber = new PIIScrubber();
$result = $scrubber->scrubContent($dreamContent);

// Result contains scrubbed content safe for AI processing
$safeDreamContent = $result['scrubbed_content'];
```

**PII Detection Features:**
- Turkish names and surnames
- Email addresses and phone numbers
- Location names (cities, neighborhoods)
- Sensitive keywords and contexts
- Turkish ID numbers and addresses

### 5. Circuit Breaker Protection

Prevents cascade failures when AI services are down:

```php
use App\Services\AI\CircuitBreaker\CircuitBreakerManager;

$circuitBreaker = new CircuitBreakerManager('openai_analysis');

$result = $circuitBreaker->call(
    function() use ($request) {
        return $this->callAiService($request);
    },
    CircuitBreakerManager::createAnalysisFallback() // Fallback response
);
```

## Provider Implementation

### Adding New AI Providers

1. Create adapter class implementing `AiProviderInterface`:

```php
namespace App\Services\AI\Adapters;

use App\Services\AI\Contracts\AiProviderInterface;

class NewProviderAdapter implements AiProviderInterface
{
    public function analyzeDream(AnalysisDreamRequest $request): DreamAnalysisResponse
    {
        // Implementation
    }
    
    public function generateShareCard(GenerateShareCardRequest $request): ShareCardResponse
    {
        // Implementation
    }
    
    public function generateEmbedding(EmbeddingRequest $request): EmbeddingResponse
    {
        // Implementation
    }
    
    // ... other required methods
}
```

2. Update `config/ai.php` with provider configuration:

```php
'providers' => [
    'new_provider' => [
        'driver' => 'new_provider',
        'api_key' => env('NEW_PROVIDER_API_KEY'),
        'models' => [
            'analysis' => 'provider-model-name'
        ]
    ]
]
```

3. Register the provider in service container.

## Validation and Quality Assurance

### Schema Validation

All AI outputs undergo strict validation:

- **Required fields**: summary, emotions, symbols, themes, probability_map
- **Data types**: Proper string/array/numeric validation
- **Ranges**: Scores normalized to 0-1 range
- **Limits**: Maximum items per array (emotions: 10, symbols: 15, themes: 8)
- **Content filtering**: Removal of therapeutic/medical language

### Evaluation Dataset

The system includes 20 carefully curated dream samples in `ai/evaluation-dataset.json` covering:

- Flying dreams (freedom, limitation themes)
- Water dreams (emotion, purification themes)  
- Chase dreams (avoidance, fear themes)
- Family dreams (relationships, nostalgia themes)
- Work dreams (stress, achievement themes)
- Animal dreams (instincts, relationships themes)
- House dreams (self, exploration themes)
- Death dreams (transformation, change themes)

### Quality Metrics

Expected performance benchmarks:

- **Schema compliance**: 100%
- **Cultural appropriateness**: >95%
- **Therapeutic boundary respect**: 100%
- **Probability language usage**: >90%
- **PII safety score**: 100%

## Error Handling and Resilience

### Circuit Breaker States

- **Closed**: Normal operation, requests pass through
- **Open**: Service failing, requests blocked, fallback used
- **Half-Open**: Testing service recovery, limited requests

### Fallback Strategies

1. **Analysis Fallback**: Basic structure with low confidence
2. **Share Card Fallback**: Simple template with generic content
3. **Embedding Fallback**: Deterministic random vector
4. **PII Scrubbing**: Conservative masking when in doubt

### Logging and Monitoring

- Privacy-safe logging (PII automatically scrubbed)
- Performance metrics (processing time, success rate)
- Error tracking (parser failures, API errors)
- Circuit breaker status monitoring

## Development and Testing

### Running Tests

```bash
# Full test suite
php artisan test --filter=AI

# Test with coverage
php artisan test --coverage --filter=AI

# Test specific components
php artisan test tests/Unit/AI/AnalysisPromptTest.php::test_analysis_parser_validates_valid_json
```

### Mock Mode

For development without API keys:

```bash
AI_OPENAI_API_KEY=stub_key
```

All adapters automatically detect stub mode and return realistic mock data.

### Evaluation Workflow

1. **Unit Tests**: Core component functionality
2. **Integration Tests**: Full workflow with real API calls (when keys available)
3. **Validation Tests**: Schema compliance with evaluation dataset
4. **Performance Tests**: Response time and throughput benchmarks

## Security Considerations

### PII Protection
- All dream content scrubbed before AI processing
- No personal information stored in logs
- Safe fallback when PII detection uncertain

### API Security
- API keys stored in environment variables
- Request rate limiting
- Circuit breaker prevents API abuse
- Timeout controls prevent hanging requests

### Data Validation
- Strict input validation on all AI responses
- Sanitization of therapeutic/medical language
- Content length limits
- Malformed JSON handling

## Monitoring and Maintenance

### Health Checks
```bash
# Check AI provider availability
php artisan ai:health-check

# Circuit breaker status
php artisan ai:circuit-status

# Reset circuit breaker
php artisan ai:circuit-reset openai_analysis
```

### Performance Monitoring
- Track AI response times
- Monitor embedding generation speed
- Circuit breaker trigger rates
- PII scrubbing effectiveness

### Maintenance Tasks
- Regular prompt template updates
- Evaluation dataset expansion
- Provider configuration optimization
- Performance benchmarking

## Future Enhancements

1. **Multi-language Support**: Extend beyond Turkish
2. **Advanced RAG**: Symbol dictionary and literature integration  
3. **Custom Models**: Fine-tuned models for dream analysis
4. **Real-time Processing**: WebSocket-based streaming responses
5. **Advanced Analytics**: Dream pattern analysis across users
6. **A/B Testing**: Prompt template optimization

## Support and Contributing

### Getting Help
- Check test files for usage examples
- Review evaluation dataset for expected outputs
- Examine existing adapter implementations

### Contributing
1. Add test cases for new features
2. Update evaluation dataset when adding capabilities
3. Follow existing code patterns and documentation
4. Ensure PII scrubbing for any new data handling

---

**Note**: This system prioritizes user privacy, cultural sensitivity, and ethical AI practices. All interpretations are presented as probabilistic insights, never as medical advice or definitive statements about users' mental states.