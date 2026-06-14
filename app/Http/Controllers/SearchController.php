<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\BlogResolver;
use App\Support\DatabaseHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SearchController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Search articles by title or content within the current blog.
     * Uses SQLite FTS if available, falls back to LIKE.
     */
    public function index(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $query = trim($request->input('q', ''));
        $articles = collect();
        $resultCount = 0;
        $searchMethod = 'like';

        if (!empty($query)) {
            // Try SQLite FTS if the database driver supports it
            if (DatabaseHelper::isSqlite()) {
                $articles = $this->searchWithFtsOrLike($blog->id, $query, $searchMethod);
            } else {
                $articles = $this->searchWithLike($blog->id, $query);
            }

            $resultCount = $articles->total();
        }

        return view('search', compact('blog', 'articles', 'query', 'resultCount', 'searchMethod'));
    }

    /**
     * Search using LIKE with proper escaping on all text fields.
     * Blog-scoped, published only, ordered by relevance then date.
     */
    protected function searchWithLike(int $blogId, string $query)
    {
        $searchTerm = '%' . $query . '%';

        return Article::where('blog_id', $blogId)
            ->where('status', 'published')
            ->where(function ($q) use ($query, $searchTerm) {
                $q->where('title', 'LIKE', $searchTerm)
                  ->orWhere('excerpt', 'LIKE', $searchTerm)
                  ->orWhere('content_html', 'LIKE', $searchTerm);
            })
            ->with(['author', 'category', 'featuredMedia'])
            ->orderByRaw(
                "CASE WHEN title LIKE ? THEN 0 WHEN excerpt LIKE ? THEN 1 ELSE 2 END",
                ["%{$query}%", "%{$query}%"]
            )
            ->orderBy('published_at', 'desc')
            ->paginate(12)
            ->appends(['q' => $query]);
    }

    /**
     * Attempt SQLite FTS; fall back to LIKE if FTS table doesn't exist.
     */
    protected function searchWithFtsOrLike(int $blogId, string $query, string &$method): \Illuminate\Pagination\LengthAwarePaginator
    {
        // Check if the articles_fts virtual table exists
        try {
            $ftsExists = \Illuminate\Support\Facades\DB::select(
                "SELECT name FROM sqlite_master WHERE type='table' AND name='articles_fts'"
            );

            if (!empty($ftsExists)) {
                $method = 'fts';

                $results = \Illuminate\Support\Facades\DB::table('articles_fts')
                    ->where('articles_fts', 'MATCH', $query)
                    ->join('articles', 'articles.id', '=', 'articles_fts.rowid')
                    ->where('articles.blog_id', $blogId)
                    ->where('articles.status', 'published')
                    ->select('articles.*')
                    ->orderByRaw('rank')
                    ->get();

                $articleIds = $results->pluck('id')->toArray();

                if (!empty($articleIds)) {
                    $orderedPlaceholders = implode(',', array_fill(0, count($articleIds), '?'));

                    return Article::whereIn('id', $articleIds)
                        ->where('blog_id', $blogId)
                        ->where('status', 'published')
                        ->with(['author', 'category', 'featuredMedia'])
                        ->orderByRaw("CASE id " . implode(' ', array_map(function ($id, $i) {
                            return "WHEN {$id} THEN {$i}";
                        }, $articleIds, array_keys($articleIds))) . " END")
                        ->paginate(12)
                        ->appends(['q' => $query]);
                }

                // FTS found no results — return empty paginator
                $method = 'fts_no_results';
                return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 12);
            }
        } catch (\Throwable) {
            // FTS not available, fall through to LIKE
        }

        // Fallback to LIKE search
        $method = 'like';
        return $this->searchWithLike($blogId, $query);
    }
}
