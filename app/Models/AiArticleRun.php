<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiArticleRun extends Model
{
    protected $table = 'ai_article_runs';

    protected $fillable = [
        'blog_id', 'provider_id', 'model_id', 'run_type', 'status',
        'prompt_tokens', 'completion_tokens', 'total_tokens',
        'estimated_cost', 'duration_ms', 'error_message',
        'request_json', 'response_json',
    ];

    protected $casts = [
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
        'total_tokens' => 'integer',
        'estimated_cost' => 'decimal:6',
        'request_json' => 'array',
        'response_json' => 'array',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function provider(): BelongsTo { return $this->belongsTo(AiProvider::class, 'provider_id'); }
    public function model(): BelongsTo { return $this->belongsTo(AiModel::class, 'model_id'); }
}
