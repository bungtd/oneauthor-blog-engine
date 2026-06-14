<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- AI Providers (global, not blog-scoped) ----
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type')->default('openai_compatible'); // deepseek, openai, gemini, anthropic, openrouter, groq, ollama, openai_compatible
            $table->string('base_url')->nullable();
            $table->text('api_key')->nullable()->comment('Encrypted at application level');
            $table->string('status')->default('inactive'); // active, inactive, needs_config
            $table->json('config_json')->nullable();
            $table->timestamps();
        });

        // ---- AI Models (belongs to provider) ----
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->string('model_name');
            $table->string('display_name')->nullable();
            $table->integer('context_window')->nullable();
            $table->boolean('is_default')->default(false);
            $table->string('status')->default('active'); // active, deprecated, inactive
            $table->timestamps();

            $table->unique(['provider_id', 'model_name']);
        });

        // ---- Blog AI Settings (one per blog) ----
        Schema::create('blog_ai_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->unique()->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('default_provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->foreignId('default_model_id')->nullable()->constrained('ai_models')->nullOnDelete();
            $table->foreignId('planner_model_id')->nullable()->constrained('ai_models')->nullOnDelete();
            $table->foreignId('writer_model_id')->nullable()->constrained('ai_models')->nullOnDelete();
            $table->foreignId('reviewer_model_id')->nullable()->constrained('ai_models')->nullOnDelete();
            $table->decimal('temperature', 3, 2)->default(0.7);
            $table->integer('max_tokens')->default(4096);
            $table->integer('retry_attempts')->default(3);
            $table->integer('timeout_seconds')->default(120);
            $table->boolean('token_saving_mode')->default(true);
            $table->boolean('use_compact_profile')->default(true);
            $table->integer('max_sources_per_article')->default(3);
            $table->integer('max_source_bullets_per_source')->default(5);
            $table->integer('quality_threshold')->default(85);
            $table->integer('daily_min_articles')->default(10);
            $table->integer('daily_max_articles')->default(20);
            $table->boolean('auto_schedule_enabled')->default(true);
            $table->boolean('high_risk_requires_review')->default(true);
            $table->boolean('store_full_prompts')->default(false);
            $table->timestamps();
        });

        // ---- Blog Writing Profiles (one per blog) ----
        Schema::create('blog_writing_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->unique()->constrained('blogs')->cascadeOnDelete();
            $table->string('language')->default('en');
            $table->string('audience')->default('general');
            $table->string('tone')->default('professional');
            $table->string('style')->nullable();
            $table->string('niche')->nullable();
            $table->json('must_include_json')->nullable();
            $table->json('avoid_json')->nullable();
            $table->json('high_risk_topics_json')->nullable();
            $table->text('safety_rule')->nullable();
            $table->text('compact_profile_text')->nullable()->comment('Token-optimized profile for AI prompts');
            $table->json('value_add_options_json')->nullable();
            $table->timestamps();
        });

        // ---- AI Prompt Templates (global or blog-specific) ----
        Schema::create('ai_prompt_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->nullable()->constrained('blogs')->nullOnDelete();
            $table->string('slug');
            $table->string('name');
            $table->string('type'); // system, user, planner, writer, reviewer
            $table->text('template_text');
            $table->string('status')->default('active');
            $table->timestamps();

            $table->unique(['blog_id', 'slug']);
        });

        // ---- AI Skills Registry (global or blog-specific) ----
        Schema::create('ai_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->nullable()->constrained('blogs')->nullOnDelete();
            $table->string('slug');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type')->default('blog_specific'); // global, blog_specific
            $table->string('status')->default('draft'); // draft, active, inactive
            $table->boolean('created_by_ai')->default(false);
            $table->text('prompt_template')->nullable();
            $table->json('config_json')->nullable();
            $table->timestamps();

            $table->unique(['blog_id', 'slug']);
        });

        // ---- AI Article Runs (blog-scoped) ----
        Schema::create('ai_article_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->foreignId('model_id')->nullable()->constrained('ai_models')->nullOnDelete();
            $table->string('run_type'); // planner, writer, reviewer, source_brief, hybrid
            $table->string('status')->default('pending'); // pending, running, completed, failed
            $table->integer('prompt_tokens')->nullable();
            $table->integer('completion_tokens')->nullable();
            $table->integer('total_tokens')->nullable();
            $table->decimal('estimated_cost', 10, 6)->nullable();
            $table->string('duration_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->json('request_json')->nullable()->comment('Prompt metadata only (no full prompt unless enabled)');
            $table->json('response_json')->nullable()->comment('AI response summary');
            $table->timestamps();

            $table->index(['blog_id', 'created_at']);
        });

        // ---- AI Article Plans (blog-scoped) ----
        Schema::create('ai_article_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->unsignedBigInteger('ai_run_id')->nullable();
            $table->date('planned_date');
            $table->time('scheduled_time')->nullable();
            $table->string('title');
            $table->string('primary_keyword')->nullable();
            $table->json('secondary_keywords_json')->nullable();
            $table->string('search_intent')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('article_type')->nullable(); // how-to, listicle, guide, comparison, news, evergreen
            $table->string('risk_level')->default('low'); // low, medium, high
            $table->string('status')->default('planned'); // planned, approved, writing, drafted, quality_checked, needs_review, scheduled, published, rejected, failed
            $table->integer('quality_score')->nullable();
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->json('brief_json')->nullable();
            $table->json('source_brief_json')->nullable();
            $table->integer('position')->default(0);
            $table->timestamps();

            $table->index(['blog_id', 'status']);
            $table->index(['blog_id', 'planned_date']);
        });

        // ---- AI Source Cards (blog-scoped) ----
        Schema::create('ai_source_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('article_plan_id')->nullable()->constrained('ai_article_plans')->nullOnDelete();
            $table->string('url')->nullable();
            $table->string('title')->nullable();
            $table->text('snippet')->nullable();
            $table->integer('relevance_score')->nullable();
            $table->json('bullets_json')->nullable();
            $table->string('status')->default('pending'); // pending, used, rejected
            $table->timestamps();

            $table->index(['blog_id', 'article_plan_id']);
        });

        // ---- AI Quality Checks (blog-scoped) ----
        Schema::create('ai_quality_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('article_plan_id')->constrained('ai_article_plans')->cascadeOnDelete();
            $table->foreignId('ai_run_id')->nullable()->constrained('ai_article_runs')->nullOnDelete();
            $table->integer('total_score')->default(0);
            $table->string('decision'); // auto_schedule, needs_review, reject_or_regenerate
            $table->json('scores_json')->nullable();
            $table->json('problems_json')->nullable();
            $table->json('required_fixes_json')->nullable();
            $table->text('summary')->nullable();
            $table->boolean('is_rule_based')->default(true);
            $table->timestamps();

            $table->index(['blog_id', 'article_plan_id']);
        });

        // ---- AI Execution Logs (blog-scoped) ----
        Schema::create('ai_execution_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('ai_run_id')->nullable()->constrained('ai_article_runs')->nullOnDelete();
            $table->string('command')->nullable();
            $table->string('status'); // started, completed, failed
            $table->text('message')->nullable();
            $table->text('error_detail')->nullable();
            $table->json('context_json')->nullable()->comment('Safe metadata only — no API keys or full prompts');
            $table->timestamps();

            $table->index(['blog_id', 'created_at']);
        });

        // ---- Modify articles table for embedding (if not exists) ----
        if (Schema::hasTable('articles') && !Schema::hasColumn('articles', 'embedding')) {
            Schema::table('articles', function (Blueprint $table) {
                // Only add on pgsql — handled by DatabaseHelper at runtime
                if (config('database.default') === 'pgsql') {
                    DB::statement('ALTER TABLE articles ADD COLUMN IF NOT EXISTS embedding vector(1536)');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_execution_logs');
        Schema::dropIfExists('ai_quality_checks');
        Schema::dropIfExists('ai_source_cards');
        Schema::dropIfExists('ai_article_plans');
        Schema::dropIfExists('ai_article_runs');
        Schema::dropIfExists('ai_skills');
        Schema::dropIfExists('ai_prompt_templates');
        Schema::dropIfExists('blog_writing_profiles');
        Schema::dropIfExists('blog_ai_settings');
        Schema::dropIfExists('ai_models');
        Schema::dropIfExists('ai_providers');
    }
};
