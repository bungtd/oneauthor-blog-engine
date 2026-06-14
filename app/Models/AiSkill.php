<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSkill extends Model
{
    protected $table = 'ai_skills';

    protected $fillable = [
        'blog_id', 'slug', 'name', 'description', 'type',
        'status', 'created_by_ai', 'prompt_template', 'config_json',
    ];

    protected $casts = [
        'created_by_ai' => 'boolean',
        'config_json' => 'array',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }

    public function isGlobal(): bool { return $this->type === 'global'; }
    public function isActive(): bool { return $this->status === 'active'; }
}
