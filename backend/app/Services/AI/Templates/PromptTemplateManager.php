<?php

namespace App\Services\AI\Templates;

use App\Services\AI\DTOs\AnalysisDreamRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class PromptTemplateManager
{
    private string $templatesPath;
    private bool $cacheEnabled;
    private int $cacheTtl;

    public function __construct()
    {
        $this->templatesPath = config('ai.prompts.templates_path', resource_path('ai/prompts'));
        $this->cacheEnabled = config('ai.prompts.cache_enabled', true);
        $this->cacheTtl = config('ai.prompts.cache_ttl', 3600);
    }

    public function buildAnalysisPrompt(AnalysisDreamRequest $request): array
    {
        $cacheKey = 'ai_prompt_analysis_' . $request->language;
        
        if ($this->cacheEnabled && Cache::has($cacheKey)) {
            $templates = Cache::get($cacheKey);
        } else {
            $templates = $this->loadAnalysisTemplates($request->language);
            
            if ($this->cacheEnabled) {
                Cache::put($cacheKey, $templates, $this->cacheTtl);
            }
        }

        return [
            'system' => $this->populateSystemPrompt($templates['system'], $request),
            'user' => $this->populateUserPrompt($templates['user'], $request)
        ];
    }

    public function buildShareCardPrompt(string $dreamSummary, array $analysis): array
    {
        // Implementation for share card prompt building
        return [
            'system' => 'Create a shareable card for a dream analysis...',
            'user' => "Dream: {$dreamSummary}\nAnalysis: " . json_encode($analysis)
        ];
    }

    private function loadAnalysisTemplates(string $language): array
    {
        $templateFile = $this->templatesPath . "/analysis_{$language}.json";
        
        if (!File::exists($templateFile)) {
            $templateFile = $this->templatesPath . '/analysis_tr.json'; // fallback
        }

        if (File::exists($templateFile)) {
            return json_decode(File::get($templateFile), true);
        }

        // Fallback to hardcoded templates if files don't exist
        return $this->getDefaultAnalysisTemplates($language);
    }

    private function populateSystemPrompt(string $template, AnalysisDreamRequest $request): string
    {
        $replacements = [
            '{{language}}' => $request->language === 'tr' ? 'Türkçe' : 'English',
            '{{user_profile}}' => $this->formatUserProfile($request->userProfile),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    private function populateUserPrompt(string $template, AnalysisDreamRequest $request): string
    {
        $replacements = [
            '{{dream_content}}' => $request->dreamContent,
            '{{previous_analyses}}' => $request->previousAnalyses ?? 'Yok',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    private function formatUserProfile(?array $profile): string
    {
        if (!$profile) {
            return 'Profil bilgisi mevcut değil';
        }

        $formatted = [];
        if (isset($profile['age_range'])) {
            $formatted[] = "Yaş aralığı: {$profile['age_range']}";
        }
        if (isset($profile['interests'])) {
            $formatted[] = "İlgi alanları: " . implode(', ', $profile['interests']);
        }

        return implode(', ', $formatted) ?: 'Temel profil bilgileri';
    }

    private function getDefaultAnalysisTemplates(string $language): array
    {
        if ($language === 'tr') {
            return [
                'system' => 'Sen deneyimli bir rüya analisti ve psikologsun. Rüyaları {{language}} dilinde analiz ediyorsun. Kullanıcının profil bilgileri: {{user_profile}}. 

Görevin:
1. Rüyanın detaylı bir özetini çıkar
2. Rüyadaki duyguları analiz et (0-1 arası skorlarla)
3. Sembolleri yorumla (güvenilirlik skorlarıyla)
4. Ana temaları belirle
5. Olasılık haritası oluştur
6. Gerekirse uyarılar ve öneriler ver

Yanıtını SADECE geçerli JSON formatında ver. Açıklama yazma.',

                'user' => 'Rüya içeriği:
{{dream_content}}

Önceki analizler (varsa):
{{previous_analyses}}

Lütfen bu rüyayı analiz et ve sonucu JSON formatında ver.'
            ];
        }

        return [
            'system' => 'You are an experienced dream analyst and psychologist. You analyze dreams in {{language}}. User profile: {{user_profile}}.

Your task:
1. Create a detailed summary of the dream
2. Analyze emotions (with scores 0-1)
3. Interpret symbols (with confidence scores)
4. Identify main themes
5. Create probability map
6. Provide warnings and suggestions if needed

Respond ONLY in valid JSON format. Do not write explanations.',

            'user' => 'Dream content:
{{dream_content}}

Previous analyses (if any):
{{previous_analyses}}

Please analyze this dream and return the result in JSON format.'
        ];
    }
}