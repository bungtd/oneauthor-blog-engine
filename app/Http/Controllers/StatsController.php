<?php

namespace App\Http\Controllers;

use App\Models\ArticleViewEvent;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Track an article view event (AJAX/no-cache endpoint).
     */
    public function trackView(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $request->validate([
            'article_id' => 'required|integer|exists:articles,id',
            'visitor_hash' => 'required|string|max:64',
            'event_type' => 'nullable|string|in:view,read,scroll,exit',
        ]);

        try {
            ArticleViewEvent::create([
                'blog_id' => $blog->id,
                'article_id' => $request->article_id,
                'visitor_hash' => $request->visitor_hash,
                'session_hash' => $request->header('X-Session-Hash'),
                'event_type' => $request->input('event_type', 'view'),
                'read_time' => $request->input('read_time'),
                'scroll_depth' => $request->input('scroll_depth'),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['error' => 'Failed to record view event.'], 500);
        }

        return response()->json(['message' => 'View event recorded.'], 201);
    }
}
