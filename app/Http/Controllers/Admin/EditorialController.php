<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EditorialArticleDraft;
use App\Models\EditorialImageAsset;
use App\Models\EditorialPipelineLog;
use App\Models\EditorialTopicCandidate;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class EditorialController extends Controller
{
    public function dashboard()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $topics = EditorialTopicCandidate::where('blog_id', $blog->id)->count();
        $drafts = EditorialArticleDraft::where('blog_id', $blog->id)->count();
        $needsReview = EditorialTopicCandidate::where('blog_id', $blog->id)->where('status', 'needs_review')->count();
        $drafted = EditorialTopicCandidate::where('blog_id', $blog->id)->where('status', 'drafted')->count();
        $recentLogs = EditorialPipelineLog::where('blog_id', $blog->id)->latest()->limit(10)->get();
        return view('admin.editorial.dashboard', compact('blog', 'topics', 'drafts', 'needsReview', 'drafted', 'recentLogs'));
    }

    public function discover(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        \Artisan::queue('editorial:discover', ['blog_key' => $blog->blog_key, '--limit' => 10]);
        return back()->with('success', 'Topic discovery started in background.');
    }

    public function runPipeline(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        \Artisan::queue('editorial:pipeline', ['blog_key' => $blog->blog_key, '--limit' => 3, '--mode' => 'draft']);
        return back()->with('success', 'Editorial pipeline started in background.');
    }

    public function topics()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $topics = EditorialTopicCandidate::where('blog_id', $blog->id)->with('category')->orderBy('usefulness_score', 'desc')->paginate(30);
        return view('admin.editorial.topics', compact('blog', 'topics'));
    }

    public function approveTopic(EditorialTopicCandidate $topic)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        abort_if($topic->blog_id !== $blog->id, 403);
        $topic->update(['status' => 'approved']);
        return back()->with('success', 'Topic approved.');
    }

    public function rejectTopic(Request $request, EditorialTopicCandidate $topic)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        abort_if($topic->blog_id !== $blog->id, 403);
        $topic->update(['status' => 'rejected', 'rejection_reason' => $request->input('reason')]);
        return back()->with('success', 'Topic rejected.');
    }

    public function drafts()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $drafts = EditorialArticleDraft::where('blog_id', $blog->id)->with('topic', 'article')->orderBy('created_at', 'desc')->paginate(20);
        return view('admin.editorial.drafts', compact('blog', 'drafts'));
    }

    public function logs()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $logs = EditorialPipelineLog::where('blog_id', $blog->id)->latest()->paginate(50);
        return view('admin.editorial.logs', compact('blog', 'logs'));
    }

    public function images()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        return view('admin.editorial.images', compact('blog'));
    }

    public function selectImage(EditorialImageAsset $image)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        abort_if($image->blog_id !== $blog->id, 403);
        $image->update(['status' => 'selected']);
        return back()->with('success', 'Image selected.');
    }

    public function rejectImage(EditorialImageAsset $image)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        abort_if($image->blog_id !== $blog->id, 403);
        $image->update(['status' => 'rejected']);
        return back()->with('success', 'Image rejected.');
    }

    public function quality()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        return view('admin.editorial.quality', compact('blog'));
    }

    public function settings()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        return view('admin.editorial.settings', compact('blog'));
    }

    public function updateSettings(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        // Save settings to blog_ai_settings JSON or dedicated table
        return back()->with('success', 'Editorial settings updated.');
    }
}
