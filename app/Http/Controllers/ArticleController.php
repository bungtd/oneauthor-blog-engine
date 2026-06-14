<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleViewEvent;
use App\Models\Category;
use App\Services\BlogResolver;
use App\Services\RelatedArticlesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArticleController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Show a single article by category slug and article slug.
     */
    public function show(Request $request, string $categorySlug, string $articleSlug)
    {
        $blog = $this->blogResolver->currentOrFail();

        $category = Category::where('blog_id', $blog->id)
            ->where('slug', $categorySlug)
            ->firstOrFail();

        $article = Article::where('blog_id', $blog->id)
            ->where('category_id', $category->id)
            ->where('slug', $articleSlug)
            ->with(['author', 'category', 'tags', 'featuredMedia'])
            ->firstOrFail();

        // 404 if not published
        abort_if($article->status !== 'published', 404);

        // Track view event
        $this->trackView($request, $blog->id, $article->id);

        // Related articles via service (layered fallback)
        $relatedArticles = app(RelatedArticlesService::class)->getRelated($article, 4);

        // SEO data for JSON-LD
        $seoData = [
            'article' => $article,
            'blog' => $blog,
            'category' => $category,
            'breadcrumbs' => [
                ['name' => 'Home', 'url' => route('home')],
                ['name' => $category->name, 'url' => route('category.show', $category->slug)],
                ['name' => $article->title, 'url' => route('article.show', [$category->slug, $article->slug])],
            ],
        ];

        return view('article', compact('blog', 'category', 'article', 'relatedArticles', 'seoData'));
    }

    /**
     * Track an article view event.
     */
    protected function trackView(Request $request, int $blogId, int $articleId): void
    {
        $visitorHash = $request->input('visitor_hash', $request->header('X-Visitor-Hash'));
        $eventType = $request->input('event_type', 'view');

        // Only track if we have a visitor hash
        if (empty($visitorHash)) {
            return;
        }

        try {
            DB::transaction(function () use ($blogId, $articleId, $visitorHash, $eventType, $request) {
                ArticleViewEvent::create([
                    'blog_id' => $blogId,
                    'article_id' => $articleId,
                    'visitor_hash' => $visitorHash,
                    'session_hash' => $request->header('X-Session-Hash'),
                    'event_type' => $eventType,
                    'read_time' => $request->input('read_time'),
                    'scroll_depth' => $request->input('scroll_depth'),
                    'created_at' => now(),
                ]);
            });
        } catch (\Exception $e) {
            // Silently fail view tracking — don't break the page
            report($e);
        }
    }
}
