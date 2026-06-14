<?php

namespace App\Services;

use App\Models\Blog;
use Illuminate\Support\Facades\Cache;

class BlogResolver
{
    protected ?Blog $currentBlog = null;

    /**
     * Resolve the current blog from the request domain.
     * Returns null if no matching blog is found.
     */
    public function resolve(?string $domain = null): ?Blog
    {
        $domain = $domain ?? request()->getHost();

        // Strip 'www.' prefix
        $domain = preg_replace('/^www\\./', '', $domain);

        $cacheKey = "blog:domain:{$domain}";

        $blog = Cache::rememberForever($cacheKey, function () use ($domain) {
            return Blog::where('domain', $domain)
                ->where('status', 'active')
                ->first();
        });

        // Fallback for local/dev: if domain is localhost/127.0.0.1, return first active blog
        if (! $blog && in_array($domain, ['127.0.0.1', 'localhost', '::1']) && app()->environment('local')) {
            $blog = Blog::where('status', 'active')->first();
        }

        if ($blog) {
            $this->currentBlog = $blog;
            app()->instance('current_blog', $blog);
        }

        return $blog;
    }

    /**
     * Resolve blog by blog_key. Useful for admin routes and CLI commands.
     */
    public function resolveByKey(string $blogKey): ?Blog
    {
        $blog = Blog::where('blog_key', $blogKey)->first();

        if ($blog) {
            $this->currentBlog = $blog;
            app()->instance('current_blog', $blog);
        }

        return $blog;
    }

    /**
     * Get the currently resolved blog.
     */
    public function current(): ?Blog
    {
        if ($this->currentBlog) {
            return $this->currentBlog;
        }

        return app()->bound('current_blog') ? app('current_blog') : null;
    }

    /**
     * Get current blog or fail with 404.
     */
    public function currentOrFail(): Blog
    {
        $blog = $this->current();
        abort_unless($blog, 404, 'Blog not found.');
        return $blog;
    }

    /**
     * Resolve blog from request domain or fail.
     * Used as middleware for public routes.
     */
    public function resolveOrFail(): Blog
    {
        $blog = $this->resolve();
        abort_unless($blog, 404, 'Blog not found.');
        return $blog;
    }

    /**
     * Resolve blog for admin routes using {blog_key} route parameter.
     */
    public function resolveAdmin(): Blog
    {
        $blogKey = request()->route('blog_key');
        $blog = $this->resolveByKey($blogKey);
        abort_unless($blog, 404, 'Blog not found.');
        return $blog;
    }

    /**
     * Clear the domain cache for a blog.
     */
    public function clearCache(Blog $blog): void
    {
        Cache::forget("blog:domain:{$blog->domain}");
        $blog->refresh();
    }
}
