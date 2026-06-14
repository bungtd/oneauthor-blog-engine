<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Redirect extends Model
{
    protected $fillable = [
        'blog_id', 'from_path', 'to_url', 'status_code', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'status_code' => 'integer'];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
}
