<?php

namespace App\Http\Controllers;

use App\Models\Share;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class ShareController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Record a share event for an article.
     * Increments existing share count or creates a new record.
     */
    public function record(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $request->validate([
            'article_id' => 'required|integer|exists:articles,id',
            'provider' => 'required|string|max:50',
        ]);

        $share = Share::where('blog_id', $blog->id)
            ->where('article_id', $request->article_id)
            ->where('provider', $request->provider)
            ->first();

        if ($share) {
            $share->increment('count');
        } else {
            $share = Share::create([
                'blog_id' => $blog->id,
                'article_id' => $request->article_id,
                'provider' => $request->provider,
                'count' => 1,
            ]);
        }

        $totalShares = Share::where('blog_id', $blog->id)
            ->where('article_id', $request->article_id)
            ->sum('count');

        return response()->json([
            'message' => 'Share recorded.',
            'provider' => $request->provider,
            'provider_count' => $share->count,
            'total_shares' => $totalShares,
        ]);
    }
}
