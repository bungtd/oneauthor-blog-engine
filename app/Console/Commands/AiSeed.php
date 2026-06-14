<?php

namespace App\Console\Commands;

use App\Models\AiModel;
use App\Models\AiPromptTemplate;
use App\Models\AiProvider;
use App\Models\Blog;
use App\Models\BlogAiSetting;
use App\Models\BlogWritingProfile;
use Illuminate\Console\Command;

class AiSeed extends Command
{
    protected $signature = 'ai:seed {blog_key : Blog key to seed AI data for}';
    protected $description = 'Seed AI providers, models, settings, profiles, templates and skills';

    public function handle(): int
    {
        $blogKey = $this->argument('blog_key');
        $blog = Blog::where('blog_key', $blogKey)->first();

        if (! $blog) {
            $this->error("Blog '{$blogKey}' not found.");
            return self::FAILURE;
        }

        $this->info("Seeding AI configuration for '{$blog->name}'...");

        // 1. Seed DeepSeek provider (inactive unless API key exists)
        $deepseek = AiProvider::firstOrCreate(
            ['slug' => 'deepseek'],
            [
                'name' => 'DeepSeek',
                'type' => 'deepseek',
                'base_url' => 'https://api.deepseek.com',
                'status' => env('DEEPSEEK_API_KEY') ? 'active' : 'needs_config',
            ]
        );

        // Set API key from env if available
        if (env('DEEPSEEK_API_KEY') && ! $deepseek->getDecryptedApiKey()) {
            $deepseek->api_key = env('DEEPSEEK_API_KEY');
            $deepseek->status = 'active';
            $deepseek->save();
        }

        $this->info("  Provider: {$deepseek->name} [{$deepseek->status}]");

        // 2. Seed default models
        $chatModel = AiModel::firstOrCreate(
            ['provider_id' => $deepseek->id, 'model_name' => 'deepseek-chat'],
            ['display_name' => 'DeepSeek Chat', 'context_window' => 65536, 'is_default' => true, 'status' => 'active']
        );
        $this->info("  Model: {$chatModel->display_name}");

        // 3. Blog AI Settings
        $settings = BlogAiSetting::firstOrCreate(
            ['blog_id' => $blog->id],
            [
                'default_provider_id' => $deepseek->id,
                'default_model_id' => $chatModel->id,
                'planner_model_id' => $chatModel->id,
                'writer_model_id' => $chatModel->id,
                'reviewer_model_id' => $chatModel->id,
                'temperature' => 0.7,
                'max_tokens' => 16384,
                'retry_attempts' => 3,
                'timeout_seconds' => 120,
                'token_saving_mode' => true,
                'use_compact_profile' => true,
                'max_sources_per_article' => 3,
                'max_source_bullets_per_source' => 5,
                'quality_threshold' => 85,
                'daily_min_articles' => 10,
                'daily_max_articles' => 20,
                'auto_schedule_enabled' => true,
                'high_risk_requires_review' => true,
                'store_full_prompts' => false,
            ]
        );
        $this->info("  AI Settings: configured [token_saving={$settings->token_saving_mode}]");

        // 4. Blog Writing Profile
        $profile = BlogWritingProfile::firstOrCreate(
            ['blog_id' => $blog->id],
            [
                'language' => 'English',
                'audience' => 'everyday homeowners and renters',
                'tone' => 'practical, calm, warm, trustworthy',
                'style' => 'Medium-like helpful guide, clear, no hype',
                'niche' => 'home maintenance, home safety, smart home, energy saving, HVAC, plumbing, roofing, remodeling, healthy home',
                'must_include_json' => ['quick answer', 'checklist', 'common mistakes', 'FAQ', 'sources', 'when to call a professional'],
                'avoid_json' => ['dangerous DIY', 'fake prices', 'fake statistics', 'keyword stuffing', 'filler', 'unsupported claims'],
                'high_risk_topics_json' => [
                    'electrical repair', 'gas leak', 'carbon monoxide', 'fire safety technical instructions',
                    'roof repair at height', 'foundation damage', 'structural damage', 'mold remediation',
                    'asbestos', 'lead paint', 'major plumbing repair',
                ],
                'safety_rule' => 'For safety-critical topics, avoid risky step-by-step repair instructions and recommend qualified professionals.',
                'compact_profile_text' => $this->buildCompactProfile($blog),
            ]
        );
        $this->info("  Writing Profile: configured [niche={$profile->niche}]");

        // 5. Seed prompt templates
        $this->seedPromptTemplate($blog, 'seven_day_planner', '7-Day Planner Prompt', 'planner');
        $this->seedPromptTemplate($blog, 'writer_seo_combined', 'Writer+SEO Combined Prompt', 'writer');
        $this->seedPromptTemplate($blog, 'quality_reviewer', 'Quality Reviewer Prompt', 'reviewer');
        $this->seedPromptTemplate($blog, 'source_brief_builder', 'Source Brief Builder Prompt', 'system');
        $this->seedPromptTemplate($blog, 'image_caption_generator', 'Image Caption Generator Prompt', 'system');
        $this->info("  Prompt Templates: 5 seeded");

        // 6. Seed AI skills
        $this->seedSkills($blog);
        $this->info("  AI Skills: seeded");

        $this->info("AI seed complete for '{$blog->name}'.");
        return self::SUCCESS;
    }

    protected function buildCompactProfile(Blog $blog): string
    {
        return "BLOG_PROFILE:{$blog->blog_key}\nLanguage: English\nAudience: everyday homeowners and renters\nTone: practical, calm, warm, trustworthy\nStyle: Medium-like helpful guide, clear, no hype\nNiche: home maintenance, home safety, smart home, energy saving, HVAC, plumbing, roofing, remodeling, healthy home\nMust include when relevant: quick answer, checklist, common mistakes, FAQ, sources, when to call a professional\nAvoid: dangerous DIY, fake prices, fake statistics, keyword stuffing, filler, unsupported claims\nHigh-risk: electrical, gas, carbon monoxide, fire, roof, foundation, mold, asbestos, lead, structural issues\nSafety rule: For safety-critical topics, avoid risky step-by-step repair instructions and recommend qualified professionals.";
    }

    protected function seedPromptTemplate(Blog $blog, string $slug, string $name, string $type): void
    {
        AiPromptTemplate::firstOrCreate(
            ['blog_id' => null, 'slug' => $slug],
            [
                'name' => $name,
                'type' => $type,
                'template_text' => '',
                'status' => 'active',
            ]
        );
    }

    protected function seedSkills(Blog $blog): void
    {
        $skills = [
            ['slug' => 'seo_title_generator', 'name' => 'SEO Title Generator', 'type' => 'global', 'status' => 'active'],
            ['slug' => 'meta_description_generator', 'name' => 'Meta Description Generator', 'type' => 'global', 'status' => 'active'],
            ['slug' => 'faq_generator', 'name' => 'FAQ Generator', 'type' => 'global', 'status' => 'active'],
            ['slug' => 'source_brief_builder', 'name' => 'Source Brief Builder', 'type' => 'global', 'status' => 'active'],
            ['slug' => 'duplicate_intent_checker', 'name' => 'Duplicate Intent Checker', 'type' => 'global', 'status' => 'active'],
            ['slug' => 'rule_based_quality_checker', 'name' => 'Rule-Based Quality Checker', 'type' => 'global', 'status' => 'active'],
            ['slug' => 'jsonld_generator', 'name' => 'JSON-LD Generator', 'type' => 'global', 'status' => 'active'],
            ['slug' => 'image_caption_generator', 'name' => 'Image Caption Generator', 'type' => 'global', 'status' => 'active'],
            ['slug' => 'internal_link_suggester', 'name' => 'Internal Link Suggester', 'type' => 'global', 'status' => 'active'],
            ['slug' => 'home_safety_disclaimer_skill', 'name' => 'Home Safety Disclaimer', 'type' => 'blog_specific', 'status' => 'active'],
            ['slug' => 'when_to_call_professional_skill', 'name' => 'When to Call a Professional', 'type' => 'blog_specific', 'status' => 'active'],
            ['slug' => 'homeowner_checklist_skill', 'name' => 'Homeowner Checklist', 'type' => 'blog_specific', 'status' => 'active'],
            ['slug' => 'energy_saving_source_skill', 'name' => 'Energy Saving Source', 'type' => 'blog_specific', 'status' => 'active'],
            ['slug' => 'smart_home_comparison_skill', 'name' => 'Smart Home Comparison', 'type' => 'blog_specific', 'status' => 'active'],
        ];

        foreach ($skills as $s) {
            \App\Models\AiSkill::firstOrCreate(
                ['blog_id' => $s['type'] === 'blog_specific' ? $blog->id : null, 'slug' => $s['slug']],
                [
                    'name' => $s['name'],
                    'description' => $s['name'],
                    'type' => $s['type'],
                    'status' => $s['status'],
                    'created_by_ai' => false,
                ]
            );
        }
    }
}
