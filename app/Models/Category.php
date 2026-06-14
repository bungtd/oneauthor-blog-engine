<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'blog_id', 'name', 'slug', 'description', 'color',
        'sort_order', 'is_visible',
    ];

    protected $casts = ['is_visible' => 'boolean', 'sort_order' => 'integer'];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function articles(): HasMany { return $this->hasMany(Article::class); }
}
