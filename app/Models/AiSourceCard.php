<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSourceCard extends Model
{
    protected $table = 'ai_source_cards';

    protected $fillable = [
        'blog_id', 'article_plan_id', 'url', 'title',
        'snippet', 'relevance_score', 'bullets_json', 'status',
    ];

    protected $casts = [
        'bullets_json' => 'array',
        'relevance_score' => 'integer',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function articlePlan(): BelongsTo { return $this->belongsTo(AiArticlePlan::class, 'article_plan_id'); }
}
