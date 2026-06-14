<?php

namespace App\Http\Middleware;

use App\Services\BlogResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class ResolveAdminBlog
{
    public function handle(Request $request, Closure $next)
    {
        $resolver = app(BlogResolver::class);
        $blog = $resolver->resolveAdmin();

        // Share blog with admin views
        View::share('blog', $blog);
        View::share('theme', config("themes.{$blog->theme_key}", config('themes.default')));

        // Check admin role
        if (! $request->user() || ! $request->user()->isBlogAdmin($blog)) {
            abort(403, 'You do not have permission to access this blog admin.');
        }

        return $next($request);
    }
}
