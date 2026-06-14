<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleStatsDaily;
use App\Models\ArticleViewEvent;
use App\Services\BlogResolver;
use Illuminate\Support\Facades\DB;

class StatsService
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Roll up view events into daily stats.
     * Aggregates ArticleViewEvent rows into ArticleStatsDaily rows.
     */
    public function rollup(int $blogId): int
    {
        $rows = 0;

        // Get all view events for this blog not yet rolled up
        $events = ArticleViewEvent::where('blog_id', $blogId)
            ->select(
                'article_id',
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as views'),
                DB::raw('COUNT(DISTINCT visitor_hash) as unique_views'),
                DB::raw("SUM(CASE WHEN event_type = 'read' OR event_type = 'engaged_read' THEN 1 ELSE 0 END) as reads"),
                DB::raw("SUM(CASE WHEN event_type = 'engaged_read' THEN 1 ELSE 0 END) as engaged_reads"),
                DB::raw('AVG(read_time) as avg_read_time'),
                DB::raw('AVG(scroll_depth) as avg_scroll_depth')
            )
            ->groupBy('article_id', DB::raw('DATE(created_at)'))
            ->get();

        foreach ($events as $event) {
            ArticleStatsDaily::updateOrCreate(
                [
                    'blog_id' => $blogId,
                    'article_id' => $event->article_id,
                    'date' => $event->date,
                ],
                [
                    'views' => $event->views,
                    'unique_views' => $event->unique_views,
                    'reads' => $event->reads,
                    'engaged_reads' => $event->engaged_reads,
                    'avg_read_time' => $event->avg_read_time,
                    'avg_scroll_depth' => $event->avg_scroll_depth,
                ]
            );
            $rows++;
        }

        // Also update likes/comments/shares counts in stats — merge into one operation
        $this->mergeEngagementCounts($blogId);

        return $rows;
    }

    /**
     * Merge engagement counts into existing daily stats rows.
     * Updates existing rows rather than creating duplicates.
     */
    protected function mergeEngagementCounts(int $blogId): void
    {
        $articles = Article::where('blog_id', $blogId)->withCount(['likes', 'comments', 'shares'])->get();
        $today = now()->toDateString();

        foreach ($articles as $article) {
            $row = ArticleStatsDaily::where('blog_id', $blogId)
                ->where('article_id', $article->id)
                ->where('date', $today)
                ->first();

            if ($row) {
                $row->update([
                    'likes' => $article->likes_count,
                    'comments' => $article->comments_count,
                    'shares' => $article->shares_count,
                ]);
            }
            // If no row exists for today, that's fine — will be created on next rollup
        }
    }

    /**
     * Calculate popular score for all articles in a blog.
     * Formula: (reads_last_30d * 3) + (unique_views_last_30d * 1) + (likes * 2) + (comments * 3) + (shares * 4)
     */
    public function calculatePopular(int $blogId): int
    {
        $cutoff = now()->subDays(30)->toDateString();

        $stats = ArticleStatsDaily::where('blog_id', $blogId)
            ->where('date', '>=', $cutoff)
            ->select(
                'article_id',
                DB::raw('SUM(reads) as total_reads'),
                DB::raw('SUM(unique_views) as total_unique_views'),
                DB::raw('MAX(likes) as max_likes'),
                DB::raw('MAX(comments) as max_comments'),
                DB::raw('MAX(shares) as max_shares')
            )
            ->groupBy('article_id')
            ->get();

        $updated = 0;
        foreach ($stats as $stat) {
            $score = ($stat->total_reads * 3)
                + ($stat->total_unique_views * 1)
                + ($stat->max_likes * 2)
                + ($stat->max_comments * 3)
                + ($stat->max_shares * 4);

            Article::where('id', $stat->article_id)
                ->where('blog_id', $blogId)
                ->update(['popular_score' => $score]);
            $updated++;
        }

        return $updated;
    }

    /**
     * Calculate trending score for all articles in a blog.
     * Formula: (reads_last_24h * 4) + (reads_last_72h * 2) + (shares_last_72h * 4) + (comments_last_72h * 3) + freshness_boost
     */
    public function calculateTrending(int $blogId): int
    {
        $last24h = now()->subHours(24)->toDateString();
        $last72h = now()->subHours(72)->toDateString();

        $stats = ArticleStatsDaily::where('blog_id', $blogId)
            ->where('date', '>=', $last72h)
            ->select(
                'article_id',
                DB::raw("SUM(CASE WHEN date >= '{$last24h}' THEN reads ELSE 0 END) as reads_24h"),
                DB::raw("SUM(CASE WHEN date >= '{$last72h}' THEN reads ELSE 0 END) as reads_72h"),
                DB::raw('MAX(shares) as max_shares'),
                DB::raw('MAX(comments) as max_comments')
            )
            ->groupBy('article_id')
            ->get();

        $updated = 0;
        foreach ($stats as $stat) {
            // Freshness boost: newer articles get a bonus
            $article = Article::find($stat->article_id);
            $freshnessBoost = 0;
            if ($article && $article->published_at) {
                $daysSincePublished = $article->published_at->diffInDays(now());
                if ($daysSincePublished <= 1) $freshnessBoost = 20;
                elseif ($daysSincePublished <= 3) $freshnessBoost = 10;
                elseif ($daysSincePublished <= 7) $freshnessBoost = 5;
            }

            $score = ($stat->reads_24h * 4)
                + ($stat->reads_72h * 2)
                + ($stat->max_shares * 4)
                + ($stat->max_comments * 3)
                + $freshnessBoost;

            Article::where('id', $stat->article_id)
                ->where('blog_id', $blogId)
                ->update(['trending_score' => $score]);
            $updated++;
        }

        return $updated;
    }
}
