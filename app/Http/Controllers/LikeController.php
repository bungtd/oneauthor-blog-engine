<?php

namespace App\Http\Controllers;

use App\Models\Like;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LikeController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Toggle like on an article (auth required, blog-scoped).
     */
    public function toggle(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $request->validate([
            'article_id' => 'required|integer|exists:articles,id',
        ]);

        $existing = Like::where('blog_id', $blog->id)
            ->where('article_id', $request->article_id)
            ->where('user_id', Auth::id())
            ->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            Like::create([
                'blog_id' => $blog->id,
                'article_id' => $request->article_id,
                'user_id' => Auth::id(),
            ]);
            $liked = true;
        }

        $likeCount = Like::where('blog_id', $blog->id)
            ->where('article_id', $request->article_id)
            ->count();

        return response()->json([
            'liked' => $liked,
            'count' => $likeCount,
        ]);
    }
}
