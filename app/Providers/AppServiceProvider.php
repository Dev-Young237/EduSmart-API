<?php

namespace App\Providers;

use App\Services\AI\AIProviderInterface;
use App\Services\AI\GeminiService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        /**
         * Bind AIProviderInterface to the configured implementation.
         *
         * To swap AI providers, change AI_PROVIDER in .env.
         * Currently supported: 'gemini'
         * Future: 'openai', 'anthropic' — add cases below and implement the interface.
         */
        $this->app->bind(AIProviderInterface::class, function () {
            return match (config('ai.provider')) {
                'gemini' => new GeminiService(),
                default  => new GeminiService(), // fallback
            };
        });
    }

    public function boot(): void
    {
        /**
         * Rate limiters — defined here and applied in routes/api.php as middleware.
         */

        // Standard API: 60 requests per minute per authenticated user
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // AI Tutor: configurable per-user hourly limit (default: 20 requests/hour)
        RateLimiter::for('ai-tutor', function (Request $request) {
            $limit = config('ai.rate_limit_per_user_per_hour', 20);
            return Limit::perHour($limit)
                ->by($request->user()?->id ?: $request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'AI Tutor usage limit reached. Please wait before sending more messages.',
                        'code'    => 'ai_rate_limit_exceeded',
                        'retry_after' => 'Try again next hour.',
                    ], 429);
                });
        });
    }
}
