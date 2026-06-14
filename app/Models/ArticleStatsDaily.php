<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleStatsDaily extends Model
{
    protected $table = 'article_stats_daily';

    protected $fillable = [
        'blog_id', 'article_id', 'date', 'views', 'unique_views',
        'reads', 'engaged_reads', 'avg_read_time', 'avg_scroll_depth',
        'likes', 'comments', 'shares',
    ];

    protected $casts = ['date' => 'date'];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function article(): BelongsTo { return $this->belongsTo(Article::class); }
}
