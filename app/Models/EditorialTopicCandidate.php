<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EditorialTopicCandidate extends Model
{
    protected $table = 'editorial_topic_candidates';
    protected $fillable = [
        'blog_id', 'title', 'working_title', 'primary_keyword', 'secondary_keywords_json',
        'reader_problem', 'search_intent', 'usefulness_score', 'originality_score',
        'difficulty_score', 'risk_level', 'category_id', 'tags_json', 'topic_angle',
        'why_this_is_useful', 'status', 'rejection_reason', 'scheduled_for',
    ];
    protected $casts = ['secondary_keywords_json' => 'array', 'tags_json' => 'array', 'scheduled_for' => 'datetime'];

    public function blog() { return $this->belongsTo(Blog::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function sources() { return $this->hasMany(EditorialResearchSource::class, 'topic_candidate_id'); }
    public function images() { return $this->hasMany(EditorialImageAsset::class, 'topic_candidate_id'); }
    public function drafts() { return $this->hasMany(EditorialArticleDraft::class, 'topic_candidate_id'); }
}
