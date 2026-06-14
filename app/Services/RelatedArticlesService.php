<?php

namespace App\Services;

use App\Models\Article;
use App\Support\DatabaseHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RelatedArticlesService
{
    /**
     * Get related articles for a given article.
     * Layered fallback: same category → shared tags → latest articles.
     * If pgvector is available, attempts cosine similarity via embedding.
     * Always returns a Collection.
     */
    public function getRelated(Article $article, int $limit = 4): Collection
    {
        // Layer 1: Same category (excluding self)
        $sameCategory = Article::where('blog_id', $article->blog_id)
            ->where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->where('status', 'published')
            ->with(['author', 'category', 'featuredMedia'])
            ->orderBy('published_at', 'desc')
            ->limit($limit)
            ->get();

        if ($sameCategory->count() >= $limit) {
            return $sameCategory;
        }

        $related = $sameCategory;
        $needed = $limit - $related->count();
        $existingIds = $related->pluck('id')->push($article->id);

        // Layer 2: Shared tags
        $tagIds = $article->tags()->pluck('tags.id');
        if ($tagIds->isNotEmpty() && $needed > 0) {
            $tagRelated = Article::where('blog_id', $article->blog_id)
                ->where('status', 'published')
                ->whereNotIn('id', $existingIds->toArray())
                ->whereHas('tags', function ($q) use ($tagIds) {
                    $q->whereIn('tags.id', $tagIds);
                })
                ->with(['author', 'category', 'featuredMedia'])
                ->orderBy('published_at', 'desc')
                ->limit($needed)
                ->get();

            $related = $related->concat($tagRelated);
            $existingIds = $related->pluck('id')->push($article->id);
            $needed = $limit - $related->count();
        }

        // Layer 3: Latest articles (fill remaining)
        if ($needed > 0) {
            $latest = Article::where('blog_id', $article->blog_id)
                ->where('status', 'published')
                ->whereNotIn('id', $existingIds->toArray())
                ->with(['author', 'category', 'featuredMedia'])
                ->orderBy('published_at', 'desc')
                ->limit($needed)
                ->get();

            $related = $related->concat($latest);
        }

        // Bonus: If pgvector is available, try vector similarity
        if (DatabaseHelper::supportsVectorSearch() && config('oneauthor.related.vector_enabled', false)) {
            $vectorRelated = $this->getVectorRelated($article, $limit, $related->pluck('id')->push($article->id));
            if ($vectorRelated->isNotEmpty()) {
                // Merge and deduplicate, prefer vector results first
                $merged = $vectorRelated->concat($related)->unique('id')->take($limit);
                return $merged;
            }
        }

        return $related->take($limit);
    }

    /**
     * Attempt pgvector cosine similarity for related articles.
     */
    protected function getVectorRelated(Article $article, int $limit, Collection $excludeIds): Collection
    {
        // Only works if pgvector is available and article has embedding
        if (! DatabaseHelper::supportsVectorSearch()) {
            return collect();
        }

        // Check if embedding column exists and has value
        try {
            $embedding = DB::table('articles')->where('id', $article->id)->value('embedding');
            if (empty($embedding)) {
                return collect();
            }

            $excludeArray = $excludeIds->toArray();

            $results = DB::table('articles')
                ->where('blog_id', $article->blog_id)
                ->where('status', 'published')
                ->whereNotIn('id', $excludeArray)
                ->whereNotNull('embedding')
                ->select('id')
                ->selectRaw("1 - (embedding <=> ?) AS similarity", [$embedding])
                ->orderByDesc('similarity')
                ->limit($limit)
                ->get();

            if ($results->isEmpty()) {
                return collect();
            }

            $ids = $results->pluck('id')->toArray();

            return Article::whereIn('id', $ids)
                ->with(['author', 'category', 'featuredMedia'])
                ->orderByRaw('CASE id ' . implode(' ', array_map(function ($id, $i) {
                    return "WHEN {$id} THEN {$i}";
                }, $ids, array_keys($ids))) . ' END')
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }
}
