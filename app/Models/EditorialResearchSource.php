<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EditorialResearchSource extends Model
{
    protected $table = 'editorial_research_sources';
    protected $fillable = [
        'blog_id', 'topic_candidate_id', 'title', 'url', 'domain', 'source_type',
        'credibility_score', 'key_facts_json', 'claims_supported_json', 'used_in_article', 'fetched_at',
    ];
    protected $casts = ['key_facts_json' => 'array', 'claims_supported_json' => 'array', 'used_in_article' => 'bool', 'fetched_at' => 'datetime'];

    public function topic() { return $this->belongsTo(EditorialTopicCandidate::class, 'topic_candidate_id'); }
}
