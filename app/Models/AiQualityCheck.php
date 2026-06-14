<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiQualityCheck extends Model
{
    protected $table = 'ai_quality_checks';

    protected $fillable = [
        'blog_id', 'article_plan_id', 'ai_run_id', 'total_score',
        'decision', 'scores_json', 'problems_json',
        'required_fixes_json', 'summary', 'is_rule_based',
    ];

    protected $casts = [
        'total_score' => 'integer',
        'scores_json' => 'array',
        'problems_json' => 'array',
        'required_fixes_json' => 'array',
        'is_rule_based' => 'boolean',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function articlePlan(): BelongsTo { return $this->belongsTo(AiArticlePlan::class, 'article_plan_id'); }
    public function aiRun(): BelongsTo { return $this->belongsTo(AiArticleRun::class, 'ai_run_id'); }
}
