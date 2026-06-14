<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoSetting extends Model
{
    protected $table = 'seo_settings';

    protected $fillable = [
        'blog_id', 'site_title', 'site_description', 'default_og_image_id',
        'organization_name', 'organization_logo_id', 'author_name', 'robots_txt',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
}
