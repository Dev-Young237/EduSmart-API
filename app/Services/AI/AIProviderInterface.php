<?php

namespace App\Services\AI;

/**
 * AIProviderInterface — Contract for all AI providers.
 *
 * To add a new provider (OpenAI, Anthropic, etc.):
 * 1. Create a new class implementing this interface.
 * 2. Update AIServiceProvider to bind the correct implementation.
 * 3. Set AI_PROVIDER=openai (or relevant value) in .env.
 * No other code changes required.
 */
interface AIProviderInterface
{
    /**
     * @param  string  $userMessage
     * @param  array   $history   [{role: 'user'|'assistant', content: string}]
     * @param  array   $context   {subject?, level?, language?, topic?}
     * @return array   {content: string, tokens_used: int, model: string}
     */
    public function chat(string $userMessage, array $history = [], array $context = []): array;

    public function getModel(): string;
}
