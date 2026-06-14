<?php

namespace App\Services\Ai;

use App\Models\AiExecutionLog;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\Blog;
use Illuminate\Support\Facades\Http;

/**
 * Manages AI provider API calls with token-saving, encryption, and graceful failure.
 */
class AiProviderManager
{
    /**
     * Resolve provider and model for a blog. Returns config array or throws.
     */
    public function resolveForBlog(Blog $blog, string $purpose = 'default'): array
    {
        $settings = $blog->aiSettings ?? throw new \RuntimeException("Blog '{$blog->blog_key}' has no AI settings configured.");

        $providerId = match ($purpose) {
            'planner' => $settings->planner_model_id ? AiModel::find($settings->planner_model_id)?->provider_id : null,
            'writer' => $settings->writer_model_id ? AiModel::find($settings->writer_model_id)?->provider_id : null,
            'reviewer' => $settings->reviewer_model_id ? AiModel::find($settings->reviewer_model_id)?->provider_id : null,
            default => $settings->default_provider_id,
        } ?? $settings->default_provider_id;

        $modelId = match ($purpose) {
            'planner' => $settings->planner_model_id,
            'writer' => $settings->writer_model_id,
            'reviewer' => $settings->reviewer_model_id,
            default => $settings->default_model_id,
        } ?? $settings->default_model_id;

        $provider = $providerId ? AiProvider::find($providerId) : AiProvider::where('slug', config('ai.default_provider', 'deepseek'))->first();
        $model = $modelId ? \App\Models\AiModel::find($modelId) : ($provider?->models()->where('is_default', true)->first());

        if (! $provider) {
            throw new \RuntimeException("No AI provider configured for blog '{$blog->blog_key}'. Configure one at /admin/{$blog->blog_key}/ai/settings");
        }

        $apiKey = $provider->getDecryptedApiKey();
        if (empty($apiKey)) {
            throw new \RuntimeException("AI provider '{$provider->name}' has no API key. Set it in the admin panel.");
        }

        if (! $model) {
            throw new \RuntimeException("No AI model configured for provider '{$provider->name}'. Add a model in the admin panel.");
        }

        return [
            'provider' => $provider,
            'model' => $model,
            'api_key' => $apiKey,
            'base_url' => $provider->base_url ?: 'https://api.deepseek.com',
            'model_name' => $model->model_name,
            'temperature' => (float) ($settings->temperature ?? 0.7),
            'max_tokens' => (int) ($settings->max_tokens ?? 4096),
            'timeout' => (int) ($settings->timeout_seconds ?? 120),
        ];
    }

    /**
     * Send a chat completion request to the AI provider.
     */
    public function chatCompletion(array $config, array $messages, Blog $blog, string $runType = 'writer'): array
    {
        $startTime = microtime(true);

        try {
            $response = Http::timeout($config['timeout'])
                ->withHeaders([
                    'Authorization' => "Bearer {$config['api_key']}",
                    'Content-Type' => 'application/json',
                ])
                ->post(rtrim($config['base_url'], '/') . '/v1/chat/completions', [
                    'model' => $config['model_name'],
                    'messages' => $messages,
                    'temperature' => $config['temperature'],
                    'max_tokens' => $config['max_tokens'],
                ]);

            $durationMs = round((microtime(true) - $startTime) * 1000);

            if (! $response->successful()) {
                $errorBody = $response->body();
                $this->logError($blog, "AI API error: HTTP {$response->status()}", $errorBody);
                throw new \RuntimeException("AI API returned HTTP {$response->status()}: " . substr($errorBody, 0, 500));
            }

            $data = $response->json();
            $usage = $data['usage'] ?? [];
            $content = $data['choices'][0]['message']['content'] ?? '';

            // Only store full prompts if explicitly enabled
            $storeFull = $blog->aiSettings?->store_full_prompts ?? false;
            $requestMeta = $storeFull
                ? ['messages' => $messages]
                : ['prompt_length' => strlen(json_encode($messages)), 'model' => $config['model_name']];

            // Log the run
            \App\Models\AiArticleRun::create([
                'blog_id' => $blog->id,
                'provider_id' => $config['provider']->id,
                'model_id' => $config['model']->id,
                'run_type' => $runType,
                'status' => 'completed',
                'prompt_tokens' => $usage['prompt_tokens'] ?? null,
                'completion_tokens' => $usage['completion_tokens'] ?? null,
                'total_tokens' => $usage['total_tokens'] ?? null,
                'duration_ms' => (string) $durationMs,
                'request_json' => $storeFull ? $requestMeta : null,
                'response_json' => ['content_length' => strlen($content)],
            ]);

            return ['content' => $content, 'usage' => $usage, 'duration_ms' => $durationMs];

        } catch (\Throwable $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000);

            \App\Models\AiArticleRun::create([
                'blog_id' => $blog->id,
                'provider_id' => $config['provider']->id,
                'model_id' => $config['model']->id,
                'run_type' => $runType,
                'status' => 'failed',
                'duration_ms' => (string) $durationMs,
                'error_message' => $e->getMessage(),
            ]);

            $this->logError($blog, "AI call failed", $e->getMessage());
            throw $e;
        }
    }

    /**
     * Log an AI execution error safely (no API keys).
     */
    public function logError(Blog $blog, string $message, string $detail = ''): void
    {
        AiExecutionLog::create([
            'blog_id' => $blog->id,
            'status' => 'failed',
            'message' => $message,
            'error_detail' => \Illuminate\Support\Str::limit($detail, 2000),
        ]);
    }

    /**
     * Log a successful AI execution step.
     */
    public function logSuccess(Blog $blog, string $message, array $context = []): void
    {
        AiExecutionLog::create([
            'blog_id' => $blog->id,
            'status' => 'completed',
            'message' => $message,
            'context_json' => $context,
        ]);
    }

    /**
     * Extract JSON from AI response, handling markdown code fences and edge cases.
     */
    public function extractJson(string $content): ?array
    {
        // Strip any BOM or leading whitespace
        $content = trim($content);

        // Try to find JSON inside ```json ... ``` or ``` ... ``` code fences
        if (preg_match('/```(?:json)?\s*\n?(.*?)\n?```/s', $content, $matches)) {
            $content = trim($matches[1]);
        }

        // Try direct decode first (clean JSON)
        $decoded = json_decode($content, true);
        if (is_array($decoded)) return $decoded;

        // Try to extract a JSON object from the text
        if (preg_match('/\{.*\}/s', $content, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) return $decoded;
        }

        // Last resort: try to fix common JSON issues (trailing commas, unquoted keys)
        $cleaned = preg_replace('/,\s*\}/', '}', $content);
        $cleaned = preg_replace('/,\s*\]/', ']', $cleaned);
        $decoded = json_decode($cleaned, true);
        return is_array($decoded) ? $decoded : null;
    }
}
