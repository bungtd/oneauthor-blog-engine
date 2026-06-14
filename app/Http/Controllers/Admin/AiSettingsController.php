<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\BlogAiSetting;
use App\Models\BlogWritingProfile;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class AiSettingsController extends Controller
{
    public function edit()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $settings = BlogAiSetting::firstOrCreate(['blog_id' => $blog->id], [
            'token_saving_mode' => true,
            'use_compact_profile' => true,
            'quality_threshold' => 85,
        ]);

        $providers = AiProvider::where('status', 'active')->get();
        $models = AiModel::with('provider')->where('status', 'active')->get();

        return view('admin.ai.settings', compact('blog', 'settings', 'providers', 'models'));
    }

    public function update(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'default_provider_id' => 'nullable|exists:ai_providers,id',
            'default_model_id' => 'nullable|exists:ai_models,id',
            'planner_model_id' => 'nullable|exists:ai_models,id',
            'writer_model_id' => 'nullable|exists:ai_models,id',
            'reviewer_model_id' => 'nullable|exists:ai_models,id',
            'temperature' => 'nullable|numeric|min:0|max:2',
            'max_tokens' => 'nullable|integer|min:100|max:131072',
            'retry_attempts' => 'nullable|integer|min:1|max:10',
            'timeout_seconds' => 'nullable|integer|min:10|max:600',
            'token_saving_mode' => 'boolean',
            'use_compact_profile' => 'boolean',
            'max_sources_per_article' => 'nullable|integer|min:1|max:10',
            'quality_threshold' => 'nullable|integer|min:0|max:100',
            'daily_min_articles' => 'nullable|integer|min:1|max:100',
            'daily_max_articles' => 'nullable|integer|min:1|max:200',
            'auto_schedule_enabled' => 'boolean',
            'high_risk_requires_review' => 'boolean',
            'store_full_prompts' => 'boolean',
        ]);

        $settings = BlogAiSetting::where('blog_id', $blog->id)->first();
        $settings->update($validated);

        return redirect()->route('admin.ai.settings', $blog->blog_key)
            ->with('success', 'AI settings updated.');
    }
}
