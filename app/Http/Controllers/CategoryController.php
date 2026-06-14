<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Show a category and its published articles.
     */
    public function show(Request $request, string $slug)
    {
        $blog = $this->blogResolver->currentOrFail();

        $category = Category::where('blog_id', $blog->id)
            ->where('slug', $slug)
            ->firstOrFail();

        $articles = Article::where('blog_id', $blog->id)
            ->where('category_id', $category->id)
            ->where('status', 'published')
            ->with(['author', 'featuredMedia', 'tags'])
            ->orderBy('published_at', 'desc')
            ->paginate(12);

        return view('category', compact('blog', 'category', 'articles'));
    }
}
