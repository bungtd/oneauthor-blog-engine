<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiPromptTemplate extends Model
{
    protected $table = 'ai_prompt_templates';

    protected $fillable = [
        'blog_id', 'slug', 'name', 'type', 'template_text', 'status',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
}
