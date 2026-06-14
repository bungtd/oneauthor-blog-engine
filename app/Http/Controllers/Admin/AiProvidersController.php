<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiProvider;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class AiProvidersController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $providers = AiProvider::orderBy('name')->get();
        $types = ['deepseek' => 'DeepSeek', 'openai' => 'OpenAI', 'anthropic' => 'Anthropic', 'gemini' => 'Gemini', 'openrouter' => 'OpenRouter', 'groq' => 'Groq', 'ollama' => 'Ollama', 'custom' => 'Custom (OpenAI-compatible)'];
        return view('admin.ai.providers', compact('blog', 'providers', 'types'));
    }

    public function store(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:50|unique:ai_providers,slug',
            'type' => 'required|in:deepseek,openai,anthropic,gemini,openrouter,groq,ollama,custom',
            'base_url' => 'nullable|url|max:500',
            'api_key' => 'nullable|string|max:2000',
            'status' => 'required|in:active,inactive,needs_config',
        ]);

        $provider = AiProvider::create($validated);
        return back()->with('success', "Provider '{$provider->name}' created.");
    }

    public function update(Request $request, $blogKey, AiProvider $provider)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => "required|string|max:50|unique:ai_providers,slug,{$provider->id}",
            'type' => 'required|in:deepseek,openai,anthropic,gemini,openrouter,groq,ollama,custom',
            'base_url' => 'nullable|url|max:500',
            'api_key' => 'nullable|string|max:2000',
            'status' => 'required|in:active,inactive,needs_config',
        ]);

        $provider->update($validated);
        return back()->with('success', "Provider '{$provider->name}' updated.");
    }

    public function destroy($blogKey, AiProvider $provider)
    {
        $name = $provider->name;
        $provider->delete();
        return back()->with('success', "Provider '{$name}' deleted.");
    }
}
