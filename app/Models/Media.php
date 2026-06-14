<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    protected $fillable = [
        'blog_id', 'uploaded_by', 'disk', 'path', 'url',
        'original_filename', 'mime_type', 'size', 'width', 'height',
        'alt_text', 'caption', 'source_url', 'creator_name', 'license_note',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
