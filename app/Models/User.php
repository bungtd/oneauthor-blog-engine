<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function blogs(): BelongsToMany
    {
        return $this->belongsToMany(Blog::class, 'blog_user_roles')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function blogUserRoles(): HasMany
    {
        return $this->hasMany(BlogUserRole::class);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Get the user's role for a specific blog.
     */
    public function roleFor(Blog $blog): ?string
    {
        $role = $this->blogUserRoles()->where('blog_id', $blog->id)->first();
        return $role?->role;
    }

    /**
     * Check if the user is a blog admin or super admin for a blog.
     */
    public function isBlogAdmin(Blog $blog): bool
    {
        return in_array($this->roleFor($blog), ['super_admin', 'blog_admin']);
    }
}
