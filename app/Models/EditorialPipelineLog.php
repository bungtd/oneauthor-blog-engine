<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EditorialPipelineLog extends Model
{
    protected $table = 'editorial_pipeline_logs';
    protected $fillable = ['blog_id', 'topic_candidate_id', 'article_draft_id', 'step', 'level', 'message', 'context_json'];
    protected $casts = ['context_json' => 'array'];

    public function blog() { return $this->belongsTo(Blog::class); }
}
