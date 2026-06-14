<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Article;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $query = Comment::where('blog_id', $blog->id)
            ->with(['article:id,title,slug', 'user:id,name,email'])
            ->withCount('replies');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('article_id')) {
            $query->where('article_id', $request->article_id);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('body', 'like', '%'.$request->search.'%');
            });
        }

        $comments = $query->latest()->paginate(50);

        // Get articles for filter dropdown
        $articles = Article::where('blog_id', $blog->id)
            ->orderBy('title')
            ->get(['id', 'title']);

        $statuses = ['pending', 'approved', 'hidden', 'spam'];

        return view('admin.comments.index', compact('comments', 'articles', 'statuses'));
    }

    public function approve($blogKey, Comment $comment)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $comment->update(['status' => 'approved']);

        return redirect()->route('admin.comments.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Comment approved.');
    }

    public function hide($blogKey, Comment $comment)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $comment->update(['status' => 'hidden']);

        return redirect()->route('admin.comments.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Comment hidden.');
    }

    public function spam($blogKey, Comment $comment)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $comment->update(['status' => 'spam']);

        return redirect()->route('admin.comments.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Comment marked as spam.');
    }

    public function destroy($blogKey, Comment $comment)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $comment->delete();

        return redirect()->route('admin.comments.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Comment deleted.');
    }

    public function reply(Request $request, $blogKey, Comment $comment)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        Comment::create([
            'blog_id'    => $blog->id,
            'article_id' => $comment->article_id,
            'user_id'    => $request->user()->id,
            'parent_id'  => $comment->id,
            'body'       => $validated['body'],
            'status'     => 'approved',
        ]);

        return redirect()->route('admin.comments.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Reply posted.');
    }
}
