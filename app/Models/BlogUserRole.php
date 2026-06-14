<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class BlogUserRole extends Pivot
{
    protected $table = 'blog_user_roles';

    protected $fillable = ['blog_id', 'user_id', 'role'];

    public function blog() { return $this->belongsTo(Blog::class); }
    public function user() { return $this->belongsTo(User::class); }
}
