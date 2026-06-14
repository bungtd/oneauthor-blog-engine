<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogAiSetting extends Model
{
    protected $table = 'blog_ai_settings';

    protected $fillable = [
        'blog_id', 'default_provider_id', 'default_model_id',
        'planner_model_id', 'writer_model_id', 'reviewer_model_id',
        'temperature', 'max_tokens', 'retry_attempts', 'timeout_seconds',
        'token_saving_mode', 'use_compact_profile',
        'max_sources_per_article', 'max_source_bullets_per_source',
        'quality_threshold', 'daily_min_articles', 'daily_max_articles',
        'auto_schedule_enabled', 'high_risk_requires_review', 'store_full_prompts',
    ];

    protected $casts = [
        'token_saving_mode' => 'boolean',
        'use_compact_profile' => 'boolean',
        'auto_schedule_enabled' => 'boolean',
        'high_risk_requires_review' => 'boolean',
        'store_full_prompts' => 'boolean',
        'temperature' => 'decimal:2',
        'quality_threshold' => 'integer',
        'daily_min_articles' => 'integer',
        'daily_max_articles' => 'integer',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function defaultProvider(): BelongsTo { return $this->belongsTo(AiProvider::class, 'default_provider_id'); }
    public function defaultModel(): BelongsTo { return $this->belongsTo(AiModel::class, 'default_model_id'); }
    public function plannerModel(): BelongsTo { return $this->belongsTo(AiModel::class, 'planner_model_id'); }
    public function writerModel(): BelongsTo { return $this->belongsTo(AiModel::class, 'writer_model_id'); }
    public function reviewerModel(): BelongsTo { return $this->belongsTo(AiModel::class, 'reviewer_model_id'); }
}
