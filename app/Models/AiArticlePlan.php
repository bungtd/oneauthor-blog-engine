<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiArticlePlan extends Model
{
    protected $table = 'ai_article_plans';

    protected $fillable = [
        'blog_id', 'ai_run_id', 'planned_date', 'scheduled_time',
        'title', 'primary_keyword', 'secondary_keywords_json',
        'search_intent', 'category_id', 'article_type',
        'risk_level', 'status', 'quality_score', 'article_id',
        'brief_json', 'source_brief_json', 'position',
    ];

    protected $casts = [
        'planned_date' => 'date',
        'scheduled_time' => 'datetime',
        'secondary_keywords_json' => 'array',
        'brief_json' => 'array',
        'source_brief_json' => 'array',
        'quality_score' => 'integer',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function aiRun(): BelongsTo { return $this->belongsTo(AiArticleRun::class, 'ai_run_id'); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function article(): BelongsTo { return $this->belongsTo(Article::class); }

    public function isHighRisk(): bool { return $this->risk_level === 'high'; }
    public function isApproved(): bool { return $this->status === 'approved'; }
}
