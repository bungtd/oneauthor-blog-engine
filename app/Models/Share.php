<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Share extends Model
{
    protected $fillable = ['blog_id', 'article_id', 'provider', 'count'];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function article(): BelongsTo { return $this->belongsTo(Article::class); }
}
