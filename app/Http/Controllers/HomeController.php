<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Show the blog homepage.
     */
    public function index(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        // Featured articles (is_featured=true, published)
        $featuredArticles = Article::where('blog_id', $blog->id)
            ->where('is_featured', true)
            ->where('status', 'published')
            ->with(['author', 'category', 'featuredMedia'])
            ->orderBy('published_at', 'desc')
            ->limit(10)
            ->get();

        // Latest articles (paginated, 12 per page)
        $latestArticles = Article::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->with(['author', 'category', 'featuredMedia'])
            ->orderBy('published_at', 'desc')
            ->paginate(12);

        // Popular articles (orderBy popular_score desc, limit 5)
        $popularArticles = Article::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->where('exclude_from_popular', false)
            ->with(['author', 'category', 'featuredMedia'])
            ->orderBy('popular_score', 'desc')
            ->limit(5)
            ->get();

        // Trending articles (orderBy trending_score desc, limit 5)
        $trendingArticles = Article::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->where('exclude_from_trending', false)
            ->with(['author', 'category', 'featuredMedia'])
            ->orderBy('trending_score', 'desc')
            ->limit(5)
            ->get();

        // Editor picks (is_editor_pick=true, limit 5)
        $editorPicks = Article::where('blog_id', $blog->id)
            ->where('is_editor_pick', true)
            ->where('status', 'published')
            ->with(['author', 'category', 'featuredMedia'])
            ->orderBy('published_at', 'desc')
            ->limit(5)
            ->get();

        return view('home', compact(
            'blog',
            'featuredArticles',
            'latestArticles',
            'popularArticles',
            'trendingArticles',
            'editorPicks'
        ));
    }

    /**
     * AJAX endpoint for infinite scroll on homepage.
     */
    public function loadMore(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();
        $page = (int) $request->get('page', 2);

        $articles = Article::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->with(['author', 'category', 'featuredMedia'])
            ->orderBy('published_at', 'desc')
            ->paginate(12, ['*'], 'page', $page);

        $html = '';
        foreach ($articles as $article) {
            $html .= view('components.public.article-card', ['article' => $article])->render();
        }

        return response($html);
    }
}
