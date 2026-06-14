<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Store a new comment (auth required, blog-scoped).
     */
    public function store(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $request->validate([
            'article_id' => 'required|integer|exists:articles,id',
            'body' => 'required|string|max:5000',
            'parent_id' => 'nullable|integer|exists:comments,id',
        ]);

        $comment = Comment::create([
            'blog_id' => $blog->id,
            'article_id' => $request->article_id,
            'user_id' => Auth::id(),
            'parent_id' => $request->parent_id,
            'body' => $request->body,
            'status' => 'pending',
        ]);

        $comment->load(['user', 'replies']);

        return response()->json([
            'message' => 'Comment submitted for review.',
            'comment' => $comment,
        ], 201);
    }

    /**
     * Update a comment (owner only).
     */
    public function update(Request $request, int $id)
    {
        $blog = $this->blogResolver->currentOrFail();

        $comment = Comment::where('blog_id', $blog->id)
            ->where('id', $id)
            ->firstOrFail();

        abort_if($comment->user_id !== Auth::id(), 403, 'Unauthorized.');

        $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $comment->update([
            'body' => $request->body,
            'edited_at' => now(),
        ]);

        return response()->json([
            'message' => 'Comment updated.',
            'comment' => $comment->fresh(['user', 'replies']),
        ]);
    }

    /**
     * Delete a comment (owner only, soft delete).
     */
    public function destroy(Request $request, int $id)
    {
        $blog = $this->blogResolver->currentOrFail();

        $comment = Comment::where('blog_id', $blog->id)
            ->where('id', $id)
            ->firstOrFail();

        abort_if($comment->user_id !== Auth::id(), 403, 'Unauthorized.');

        $comment->delete();

        return response()->json([
            'message' => 'Comment deleted.',
        ]);
    }
}
