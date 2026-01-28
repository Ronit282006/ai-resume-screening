<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIService
{
    protected $apiKey;
    protected $baseUrl = 'https://generativelanguage.googleapis.com/v1/models/';

    public function __construct()
    {
        // Sanitize API Key to remove potential whitespace or quotes
        $this->apiKey = trim(str_replace(['"', "'"], '', env('GEMINI_API_KEY')));
    }

    public function analyzeResume(string $resumeText, string $jobRole, ?string $jobDescription): array
    {
        if (!$this->apiKey) {
            return ['error' => 'API Key missing'];
        }

        $prompt = $this->constructPrompt($resumeText, $jobRole, $jobDescription);

        // Models to try in order of preference (User confirmed 2.5 flash works on v1)
        $models = ['gemini-2.5-flash', 'gemini-1.5-flash', 'gemini-pro'];

        foreach ($models as $model) {
            $result = $this->callGemini($model, $prompt);
            
            if (!isset($result['error'])) {
                return $result;
            }
            
            Log::warning("Gemini Model $model failed: " . json_encode($result));
        }

        return ['error' => 'All AI models failed. Please check your API Key permissions.'];
    }

    protected function callGemini(string $model, string $prompt): array
    {
        try {
            $url = "{$this->baseUrl}{$model}:generateContent?key={$this->apiKey}";
            
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.4,
                    'topK' => 32,
                    'topP' => 1,
                    'maxOutputTokens' => 4096,
                ]
            ]);

            if ($response->failed()) {
                Log::error("Gemini API Error ($model)", $response->json());
                return ['error' => 'API Error'];
            }

            $responseData = $response->json();
            $candidates = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if ($candidates) {
                return $this->cleanAndParseJson($candidates);
            }

            return ['error' => 'No response content'];

        } catch (\Exception $e) {
            Log::error("AI Service Exception ($model)", ['message' => $e->getMessage()]);
            return ['error' => 'Exception'];
        }
    }

    protected function cleanAndParseJson(string $text): array
    {
        Log::info("Raw AI Response: " . $text);

        // 1. Strip Markdown
        $text = preg_replace('/```json/i', '', $text);
        $text = str_replace(['```', '`'], '', $text);
        
        // 2. Locate JSON bounds
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        
        if ($start !== false && $end !== false) {
             $text = substr($text, $start, $end - $start + 1);
        } else {
             // If we found start but no end, maybe truncated?
             if ($start !== false) {
                 $text = substr($text, $start); // Take everything from first {
             } else {
                 return ['error' => 'No JSON object found'];
             }
        }

        // 3. Balance Braces (Fix for truncation)
        $openCount = substr_count($text, '{');
        $closeCount = substr_count($text, '}');
        
        if ($openCount > $closeCount) {
            $text .= str_repeat('}', $openCount - $closeCount);
            Log::warning("Fixed truncated JSON by appending " . ($openCount - $closeCount) . " braces.");
        }

        // 4. Decode
        $decoded = json_decode($text, true);

        // 5. Retry with trailing comma fix
        if (json_last_error() !== JSON_ERROR_NONE) {
            $text = preg_replace('/,\s*}/', '}', $text);
            $text = preg_replace('/,\s*]/', ']', $text);
            $decoded = json_decode($text, true);
        }

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('JSON Error: ' . json_last_error_msg());
            return ['error' => 'Invalid JSON'];
        }

        return $decoded;
    }

    protected function constructPrompt(string $resumeText, string $jobRole, ?string $jobDescription): string
    {
        // Truncate resume if too long to avoid output truncation
        $resumeText = substr($resumeText, 0, 10000); 

        return <<<EOT
You are a Resume Scorer. Analyze this resume for the role: $jobRole.

RESUME:
"""
$resumeText
"""

OUTPUT STRICT JSON (NO MARKDOWN, NO BACKTICKS):
{
  "candidate_summary": { "overall_fit": "Good", "one_line_feedback": "Summary" },
  "extracted_skills": ["skill1", "skill2", "skill3"],
  "section_scores": {
    "skills": { "score": 80, "feedback": "content" },
    "experience": { "score": 80, "feedback": "content" },
    "education": { "score": 80, "feedback": "content" },
    "projects": { "score": 80, "feedback": "content" },
    "resume_formatting": { "score": 80, "feedback": "content" },
    "keyword_matching": { "score": 80, "feedback": "content" }
  },
  "final_resume_score": 80,
  "strengths": ["s1", "s2"],
  "weaknesses": ["w1", "w2"],
  "resume_improvement_suggestions": {
    "skills": "tip",
    "experience": "tip",
    "projects": "tip",
    "overall_resume": "tip"
  },
  "job_role_specific_tips": ["tip1", "tip2"]
}
EOT;
    }
}
