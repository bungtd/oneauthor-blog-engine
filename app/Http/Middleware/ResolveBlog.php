<?php

namespace App\Http\Middleware;

use App\Services\BlogResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class ResolveBlog
{
    public function handle(Request $request, Closure $next)
    {
        $resolver = app(BlogResolver::class);
        $blog = $resolver->resolveOrFail();

        // Share blog with all views
        View::share('blog', $blog);
        View::share('theme', config("themes.{$blog->theme_key}", config('themes.default')));

        return $next($request);
    }
}
