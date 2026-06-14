<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Blog extends Model
{
    use HasFactory;
    protected $fillable = [
        'blog_key', 'name', 'domain', 'language', 'country_target',
        'timezone', 'theme_key', 'status',
    ];

    public function categories(): HasMany { return $this->hasMany(Category::class); }
    public function tags(): HasMany { return $this->hasMany(Tag::class); }
    public function articles(): HasMany { return $this->hasMany(Article::class); }
    public function pages(): HasMany { return $this->hasMany(Page::class); }
    public function media(): HasMany { return $this->hasMany(Media::class); }
    public function comments(): HasMany { return $this->hasMany(Comment::class); }
    public function likes(): HasMany { return $this->hasMany(Like::class); }
    public function shares(): HasMany { return $this->hasMany(Share::class); }
    public function adspaces(): HasMany { return $this->hasMany(AdSpace::class); }
    public function adCodes(): HasMany { return $this->hasMany(AdCode::class); }
    public function subscribers(): HasMany { return $this->hasMany(Subscriber::class); }
    public function settings(): HasMany { return $this->hasMany(Setting::class); }
    public function seoSettings(): HasOne { return $this->hasOne(SeoSetting::class); }
    public function blogUserRoles(): HasMany { return $this->hasMany(BlogUserRole::class); }
    public function users(): BelongsToMany { return $this->belongsToMany(User::class, 'blog_user_roles')->withPivot('role')->withTimestamps(); }
    public function aiSettings(): HasOne { return $this->hasOne(BlogAiSetting::class); }
    public function writingProfile(): HasOne { return $this->hasOne(BlogWritingProfile::class); }
}
