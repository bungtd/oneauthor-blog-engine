<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Editorial Runs (pipeline execution tracking)
        Schema::create('editorial_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $table->string('run_type');
            $table->string('status')->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('summary_json')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        // 2. Topic Candidates
        Schema::create('editorial_topic_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('working_title')->nullable();
            $table->string('primary_keyword')->nullable();
            $table->json('secondary_keywords_json')->nullable();
            $table->text('reader_problem')->nullable();
            $table->string('search_intent')->nullable();
            $table->integer('usefulness_score')->default(0);
            $table->integer('originality_score')->default(0);
            $table->integer('difficulty_score')->default(0);
            $table->string('risk_level')->default('low');
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->json('tags_json')->nullable();
            $table->text('topic_angle')->nullable();
            $table->text('why_this_is_useful')->nullable();
            $table->string('status')->default('candidate');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamps();
        });

        // 3. Research Sources
        Schema::create('editorial_research_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_candidate_id')->constrained('editorial_topic_candidates')->cascadeOnDelete();
            $table->string('title');
            $table->text('url');
            $table->string('domain')->nullable();
            $table->string('source_type')->default('unknown');
            $table->integer('credibility_score')->default(0);
            $table->json('key_facts_json')->nullable();
            $table->json('claims_supported_json')->nullable();
            $table->boolean('used_in_article')->default(false);
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });

        // 4. Image Assets
        Schema::create('editorial_image_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_candidate_id')->nullable()->constrained('editorial_topic_candidates')->nullOnDelete();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider')->nullable();
            $table->text('image_url')->nullable();
            $table->string('local_path')->nullable();
            $table->string('license')->nullable();
            $table->string('attribution_text')->nullable();
            $table->string('creator_name')->nullable();
            $table->text('source_url')->nullable();
            $table->string('alt_text')->nullable();
            $table->text('caption')->nullable();
            $table->string('placement')->default('cover');
            $table->string('status')->default('candidate');
            $table->timestamps();
        });

        // 5. Article Drafts
        Schema::create('editorial_article_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_candidate_id')->nullable()->constrained('editorial_topic_candidates')->nullOnDelete();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('content_html')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->json('tags_json')->nullable();
            $table->foreignId('cover_image_asset_id')->nullable()->constrained('editorial_image_assets')->nullOnDelete();
            $table->json('inline_images_json')->nullable();
            $table->json('sources_used_json')->nullable();
            $table->json('internal_links_used_json')->nullable();
            $table->json('structured_data_json')->nullable();
            $table->json('editorial_notes_json')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        // 6. Quality Checks v2
        Schema::create('editorial_quality_checks_v2', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_candidate_id')->nullable()->constrained('editorial_topic_candidates')->nullOnDelete();
            $table->foreignId('article_draft_id')->nullable()->constrained('editorial_article_drafts')->nullOnDelete();
            $table->integer('total_score');
            $table->string('decision');
            $table->integer('helpfulness_score')->default(0);
            $table->integer('reliability_score')->default(0);
            $table->integer('originality_score')->default(0);
            $table->integer('source_score')->default(0);
            $table->integer('internal_link_score')->default(0);
            $table->integer('image_score')->default(0);
            $table->integer('seo_score')->default(0);
            $table->integer('readability_score')->default(0);
            $table->integer('safety_score')->default(0);
            $table->json('problems_json')->nullable();
            $table->json('required_fixes_json')->nullable();
            $table->timestamps();
        });

        // 7. Pipeline Logs
        Schema::create('editorial_pipeline_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_candidate_id')->nullable()->constrained('editorial_topic_candidates')->nullOnDelete();
            $table->foreignId('article_draft_id')->nullable()->constrained('editorial_article_drafts')->nullOnDelete();
            $table->string('step');
            $table->string('level')->default('info');
            $table->text('message');
            $table->json('context_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_pipeline_logs');
        Schema::dropIfExists('editorial_quality_checks_v2');
        Schema::dropIfExists('editorial_article_drafts');
        Schema::dropIfExists('editorial_image_assets');
        Schema::dropIfExists('editorial_research_sources');
        Schema::dropIfExists('editorial_topic_candidates');
        Schema::dropIfExists('editorial_runs');
    }
};
