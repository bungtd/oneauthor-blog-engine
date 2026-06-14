<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiModelsController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $models = AiModel::with('provider')->orderBy('provider_id')->orderBy('display_name')->get();
        $providers = AiProvider::orderBy('name')->get();
        return view('admin.ai.models', compact('blog', 'models', 'providers'));
    }

    public function store(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $validated = $request->validate([
            'provider_id' => 'required|exists:ai_providers,id',
            'model_name' => 'required|string|max:255',
            'display_name' => 'nullable|string|max:255',
            'context_window' => 'nullable|integer|min:0',
            'is_default' => 'boolean',
            'status' => 'required|in:active,inactive',
        ]);
        $validated['display_name'] = $validated['display_name'] ?: $validated['model_name'];

        AiModel::create($validated);
        return back()->with('success', "Model '{$validated['display_name']}' added.");
    }

    public function update(Request $request, $blogKey, AiModel $model)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $validated = $request->validate([
            'provider_id' => 'required|exists:ai_providers,id',
            'model_name' => 'required|string|max:255',
            'display_name' => 'nullable|string|max:255',
            'context_window' => 'nullable|integer|min:0',
            'is_default' => 'boolean',
            'status' => 'required|in:active,inactive',
        ]);

        $model->update($validated);
        return back()->with('success', "Model '{$model->display_name}' updated.");
    }

    public function destroy($blogKey, AiModel $model)
    {
        $name = $model->display_name;
        $model->delete();
        return back()->with('success', "Model '{$name}' deleted.");
    }

    /**
     * Fetch available models from a provider's API endpoint.
     */
    public function fetch(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $provider = AiProvider::findOrFail($request->input('provider_id'));
        $apiKey = $provider->getDecryptedApiKey();
        $baseUrl = $provider->base_url ?: 'https://api.openai.com';

        if (! $apiKey) {
            return back()->with('error', "Provider '{$provider->name}' has no API key configured.");
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders(['Authorization' => "Bearer {$apiKey}"])
                ->get(rtrim($baseUrl, '/') . '/v1/models');

            if (! $response->successful()) {
                return back()->with('error', "API returned HTTP {$response->status()}: " . substr($response->body(), 0, 300));
            }

            $data = $response->json();
            $fetched = collect($data['data'] ?? []);
            $added = 0;

            foreach ($fetched as $m) {
                $modelName = $m['id'] ?? '';
                if (empty($modelName)) continue;

                AiModel::firstOrCreate(
                    ['provider_id' => $provider->id, 'model_name' => $modelName],
                    ['display_name' => $modelName, 'context_window' => null, 'is_default' => false, 'status' => 'active']
                );
                $added++;
            }

            return back()->with('success', "Fetched {$fetched->count()} models from {$provider->name}, {$added} added/updated.");
        } catch (\Throwable $e) {
            return back()->with('error', "Failed to fetch models: " . $e->getMessage());
        }
    }
}
