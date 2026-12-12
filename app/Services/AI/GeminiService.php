<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\RequestException;

/**
 * GeminiService — Secure proxy for the Google Gemini API.
 *
 * DESIGN PRINCIPLES:
 * - API key never leaves this service (stays server-side)
 * - Model ID is configurable via env — no code changes needed to swap models
 * - System prompt enforces educational guardrails
 * - Bilingual (EN/FR) support built in
 * - Easily swappable: implement AIProviderInterface to add OpenAI/Anthropic
 */
class GeminiService implements AIProviderInterface
{
    private string $apiKey;
    private string $model;
    private string $baseUrl;
    private int    $maxTokens;
    private float  $temperature;
    private string $systemPrompt;

    public function __construct()
    {
        $this->apiKey      = config('ai.gemini_api_key');
        $this->model       = config('ai.gemini_model');           // e.g. gemini-3.8-flash
        $this->baseUrl     = config('ai.gemini_base_url');
        $this->maxTokens   = config('ai.max_tokens', 2048);
        $this->temperature = config('ai.temperature', 0.7);
        $this->systemPrompt = config('ai.tutor_system_prompt');
    }

    /**
     * Send a chat message to Gemini and receive a streamed or full response.
     *
     * @param  string  $userMessage     The student's question
     * @param  array   $history         Previous conversation turns [{role, content}]
     * @param  array   $context         Extra context: subject, level, language, topic
     * @return array   ['content' => string, 'tokens_used' => int, 'model' => string]
     */
    public function chat(string $userMessage, array $history = [], array $context = []): array
    {
        $systemInstruction = $this->buildSystemInstruction($context);
        $contents          = $this->buildContents($history, $userMessage);

        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemInstruction]]
            ],
            'contents'           => $contents,
            'generationConfig'   => [
                'maxOutputTokens' => $this->maxTokens,
                'temperature'     => $this->temperature,
                'topP'            => 0.95,
            ],
            'safetySettings'     => $this->safetySettings(),
        ];

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $this->apiKey,
                'Content-Type'   => 'application/json',
            ])
            ->timeout(30)
            ->post("{$this->baseUrl}/models/{$this->model}:generateContent", $payload);

            if ($response->failed()) {
                Log::error('Gemini API error', [
                    'status'  => $response->status(),
                    'body'    => $response->body(),
                    'model'   => $this->model,
                ]);
                throw new \RuntimeException(
                    "AI service error ({$response->status()}). Please try again."
                );
            }

            $data    = $response->json();
            $content = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $tokens  = $data['usageMetadata']['totalTokenCount'] ?? 0;

            return [
                'content'     => $content,
                'tokens_used' => $tokens,
                'model'       => $this->model,
            ];

        } catch (RequestException $e) {
            Log::error('Gemini request failed', ['error' => $e->getMessage()]);
            throw new \RuntimeException('AI service temporarily unavailable. Please try again.');
        }
    }

    /**
     * Build the per-request system instruction incorporating student context.
     */
    private function buildSystemInstruction(array $context): string
    {
        $base = $this->systemPrompt;

        if (!empty($context['subject'])) {
            $base .= "\n\nCurrent subject: {$context['subject']}.";
        }
        if (!empty($context['level'])) {
            $base .= " Student's level: {$context['level']}.";
        }
        if (!empty($context['language'])) {
            $lang  = $context['language'] === 'fr' ? 'French' : 'English';
            $base .= " Respond exclusively in {$lang}.";
        }
        if (!empty($context['topic'])) {
            $base .= " Current topic: {$context['topic']}.";
        }
        if (!empty($context['weak_topics']) && is_array($context['weak_topics'])) {
            $weakList = implode(', ', array_slice($context['weak_topics'], 0, 5));
            $base .= "\n\nStudent's weak topics needing reinforcement: {$weakList}. When relevant, scaffold explanations carefully and offer targeted practice.";
        }

        return $base;
    }

    /**
     * Convert conversation history to Gemini's `contents` format.
     * Gemini uses alternating user/model turns.
     */
    private function buildContents(array $history, string $userMessage): array
    {
        $contents = [];

        foreach ($history as $turn) {
            $role = $turn['role'] === 'assistant' ? 'model' : 'user';
            $contents[] = [
                'role'  => $role,
                'parts' => [['text' => $turn['content']]],
            ];
        }

        $contents[] = [
            'role'  => 'user',
            'parts' => [['text' => $userMessage]],
        ];

        return $contents;
    }

    /**
     * Safety settings — educational context, block harmful content.
     */
    private function safetySettings(): array
    {
        return [
            ['category' => 'HARM_CATEGORY_HARASSMENT',        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
            ['category' => 'HARM_CATEGORY_HATE_SPEECH',       'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
            ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_LOW_AND_ABOVE'],
            ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
        ];
    }

    /**
     * Return the currently configured model name.
     * Useful for logging and admin AI monitoring.
     */
    public function getModel(): string
    {
        return $this->model;
    }
}
