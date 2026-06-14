<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleViewEvent extends Model
{
    protected $table = 'article_view_events';
    public $timestamps = false;

    protected $fillable = [
        'blog_id', 'article_id', 'visitor_hash', 'session_hash',
        'event_type', 'read_time', 'scroll_depth', 'created_at',
    ];

    protected $casts = ['created_at' => 'datetime'];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function article(): BelongsTo { return $this->belongsTo(Article::class); }
}
