<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EditorialArticleDraft extends Model
{
    protected $table = 'editorial_article_drafts';
    protected $fillable = [
        'blog_id', 'topic_candidate_id', 'article_id', 'title', 'slug', 'excerpt',
        'content_html', 'meta_title', 'meta_description', 'category_id', 'tags_json',
        'cover_image_asset_id', 'inline_images_json', 'sources_used_json',
        'internal_links_used_json', 'structured_data_json', 'editorial_notes_json', 'status',
    ];
    protected $casts = [
        'tags_json' => 'array', 'inline_images_json' => 'array',
        'sources_used_json' => 'array', 'internal_links_used_json' => 'array',
        'structured_data_json' => 'array', 'editorial_notes_json' => 'array',
    ];

    public function topic() { return $this->belongsTo(EditorialTopicCandidate::class, 'topic_candidate_id'); }
    public function article() { return $this->belongsTo(Article::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function coverImage() { return $this->belongsTo(EditorialImageAsset::class, 'cover_image_asset_id'); }
}
