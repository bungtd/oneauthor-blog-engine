<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    protected $fillable = ['blog_id', 'key', 'value_json'];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
}
