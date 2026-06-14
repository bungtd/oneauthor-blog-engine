<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiExecutionLog extends Model
{
    protected $table = 'ai_execution_logs';

    protected $fillable = [
        'blog_id', 'ai_run_id', 'command', 'status',
        'message', 'error_detail', 'context_json',
    ];

    protected $casts = [
        'context_json' => 'array',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function aiRun(): BelongsTo { return $this->belongsTo(AiArticleRun::class, 'ai_run_id'); }
}
