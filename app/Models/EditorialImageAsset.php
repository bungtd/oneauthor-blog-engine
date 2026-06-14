<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EditorialImageAsset extends Model
{
    protected $table = 'editorial_image_assets';
    protected $fillable = [
        'blog_id', 'topic_candidate_id', 'article_id', 'provider', 'image_url', 'local_path',
        'license', 'attribution_text', 'creator_name', 'source_url', 'alt_text', 'caption',
        'placement', 'status',
    ];

    public function topic() { return $this->belongsTo(EditorialTopicCandidate::class, 'topic_candidate_id'); }
}
