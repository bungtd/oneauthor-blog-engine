<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogWritingProfile extends Model
{
    protected $table = 'blog_writing_profiles';

    protected $fillable = [
        'blog_id', 'language', 'audience', 'tone', 'style', 'niche',
        'must_include_json', 'avoid_json', 'high_risk_topics_json',
        'safety_rule', 'compact_profile_text', 'value_add_options_json',
    ];

    protected $casts = [
        'must_include_json' => 'array',
        'avoid_json' => 'array',
        'high_risk_topics_json' => 'array',
        'value_add_options_json' => 'array',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }

    /**
     * Build a compact, token-efficient profile string for AI prompts.
     */
    public function buildCompactProfile(): string
    {
        return sprintf(
            "BLOG_PROFILE:%s\nLanguage: %s\nAudience: %s\nTone: %s\nStyle: %s\nNiche: %s\nMust include when relevant: %s\nAvoid: %s\nHigh-risk: %s\nSafety rule: %s",
            $this->blog->blog_key ?? 'unknown',
            $this->language,
            $this->audience,
            $this->tone,
            $this->style ?? 'helpful guide',
            $this->niche ?? 'general',
            implode(', ', $this->must_include_json ?? []),
            implode(', ', $this->avoid_json ?? []),
            implode(', ', $this->high_risk_topics_json ?? []),
            $this->safety_rule ?? 'For safety-critical topics, recommend qualified professionals.'
        );
    }
}
