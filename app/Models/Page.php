<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends Model
{
    protected $fillable = [
        'blog_id', 'title', 'slug', 'content_html', 'status',
        'meta_title', 'meta_description', 'robots_meta',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
}
