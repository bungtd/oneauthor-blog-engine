<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Services\BlogResolver;

class DashboardController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $stats = [
            'articles' => Article::where('blog_id', $blog->id)->count(),
            'published' => Article::where('blog_id', $blog->id)->where('status', 'published')->count(),
            'drafts' => Article::where('blog_id', $blog->id)->where('status', 'draft')->count(),
            'categories' => Category::where('blog_id', $blog->id)->count(),
            'comments' => Comment::where('blog_id', $blog->id)->count(),
            'pending_comments' => Comment::where('blog_id', $blog->id)->where('status', 'pending')->count(),
        ];

        $recentArticles = Article::where('blog_id', $blog->id)
            ->with('category', 'author')
            ->latest()
            ->take(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentArticles'));
    }

    public function stats()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        // Total views (all time)
        $totalViews = \App\Models\ArticleStatsDaily::where('blog_id', $blog->id)->sum('views');

        // Views today
        $viewsToday = \App\Models\ArticleStatsDaily::where('blog_id', $blog->id)
            ->where('date', now()->toDateString())
            ->sum('views');

        // Article count
        $articleCount = Article::where('blog_id', $blog->id)->count();

        // Comment count
        $commentCount = Comment::where('blog_id', $blog->id)->count();

        // Top articles by views (all time)
        $topArticles = \App\Models\ArticleStatsDaily::where('article_stats_daily.blog_id', $blog->id)
            ->join('articles', 'articles.id', '=', 'article_stats_daily.article_id')
            ->select('articles.id', 'articles.title', \Illuminate\Support\Facades\DB::raw('SUM(article_stats_daily.views) as views'))
            ->groupBy('articles.id', 'articles.title')
            ->orderByDesc('views')
            ->limit(10)
            ->get();

        // Category stats (article count per category)
        $categoryStats = Category::where('categories.blog_id', $blog->id)
            ->leftJoin('articles', 'articles.category_id', '=', 'categories.id')
            ->select('categories.name', \Illuminate\Support\Facades\DB::raw('COUNT(articles.id) as count'))
            ->groupBy('categories.name')
            ->orderByDesc('count')
            ->get();

        // Recent activity from audit logs
        $recentActivity = \App\Models\AuditLog::where('blog_id', $blog->id)
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.stats', compact(
            'blog',
            'totalViews',
            'viewsToday',
            'articleCount',
            'commentCount',
            'topArticles',
            'categoryStats',
            'recentActivity',
        ));
    }
}
