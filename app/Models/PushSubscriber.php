<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushSubscriber extends Model
{
    protected $table = 'push_subscribers';

    protected $fillable = [
        'blog_id', 'user_id', 'endpoint', 'public_key',
        'auth_token', 'user_agent', 'status',
    ];

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
