<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    protected $fillable = [
        'blog_id', 'author_id', 'category_id', 'title', 'slug',
        'excerpt', 'content_html', 'featured_media_id',
        'image_caption', 'image_source_url', 'status',
        'published_at', 'updated_content_at', 'meta_title',
        'meta_description', 'canonical_url', 'robots_meta',
        'schema_type', 'toc_enabled', 'faq_json', 'sources_json',
        'is_featured', 'is_editor_pick', 'is_essential',
        'exclude_from_popular', 'exclude_from_trending',
        'popular_score', 'trending_score',
    ];

    protected $casts = [
        'toc_enabled' => 'boolean',
        'is_featured' => 'boolean',
        'is_editor_pick' => 'boolean',
        'is_essential' => 'boolean',
        'exclude_from_popular' => 'boolean',
        'exclude_from_trending' => 'boolean',
        'popular_score' => 'decimal:4',
        'trending_score' => 'decimal:4',
        'published_at' => 'datetime',
        'updated_content_at' => 'datetime',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function featuredMedia(): BelongsTo { return $this->belongsTo(Media::class, 'featured_media_id'); }
    public function tags(): BelongsToMany { return $this->belongsToMany(Tag::class, 'article_tag'); }
    public function comments(): HasMany { return $this->hasMany(Comment::class); }
    public function likes(): HasMany { return $this->hasMany(Like::class); }
    public function shares(): HasMany { return $this->hasMany(Share::class); }
    public function statsDaily(): HasMany { return $this->hasMany(ArticleStatsDaily::class); }
}
