<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Provider Configuration
    |--------------------------------------------------------------------------
    | AI_PROVIDER env key selects the active provider.
    | To switch: change AI_PROVIDER in .env + bind new implementation in
    | App\Providers\AppServiceProvider. No other code changes required.
    */

    'provider' => env('AI_PROVIDER', 'gemini'),

    // ── Google Gemini ─────────────────────────────────────────────────────────
    'gemini_api_key'    => env('GEMINI_API_KEY'),

    // Model ID — change this env variable to upgrade or switch models.
    // Current active models (Nov 2026):
    //   gemini-3.5-flash-lite  — recommended current fast multilingual model
    //   gemini-2.5-pro         — most capable, higher cost
    //   gemini-3.5-flash       — newer generation
    //   gemini-3.8-flash       — latest available Flash model
    // Deprecated / unavailable to new users: gemini-1.5-flash, gemini-2.0-flash, gemini-2.5-flash
    'gemini_model'      => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    'gemini_base_url'   => env('GEMINI_API_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),

    // ── Generation parameters ─────────────────────────────────────────────────
    'max_tokens'    => (int) env('AI_MAX_TOKENS', 2048),
    'temperature'   => (float) env('AI_TEMPERATURE', 0.7),

    // ── Safety & educational guardrails ───────────────────────────────────────
    'tutor_system_prompt' => env(
        'AI_TUTOR_SYSTEM_PROMPT',
        'You are EduSmart AI, an expert educational tutor for Cameroonian secondary school students. '
        . 'You support both GCE (Anglophone) and BEPC/Probatoire/Baccalauréat (Francophone) examination systems. '
        . 'Always respond in the same language the student uses (English or French) with clear, curriculum-aligned explanations. '
        . 'Adapt between two modes: guide with Socratic hints when the student wants hints or practice, '
        . 'and provide complete numbered step-by-step worked solutions when the student asks to solve a problem or see the solution.'
    ),

    // ── Rate limiting ─────────────────────────────────────────────────────────
    // Max AI requests per authenticated user per hour
    'rate_limit_per_user_per_hour' => (int) env('AI_RATE_LIMIT_PER_USER_PER_HOUR', 20),
];
