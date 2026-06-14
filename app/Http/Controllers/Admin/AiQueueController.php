<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiArticlePlan;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class AiQueueController extends Controller
{
    public function index(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $statusFilter = $request->get('status', 'all');

        $query = AiArticlePlan::where('blog_id', $blog->id)->with(['category', 'article']);

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $queue = $query->orderBy('planned_date', 'desc')->orderBy('position')->paginate(50);

        $statusCounts = AiArticlePlan::where('blog_id', $blog->id)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return view('admin.ai.queue', compact('blog', 'queue', 'statusCounts', 'statusFilter'));
    }

    public function executeSelected(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $ids = $request->input('ids', []);
        if (empty($ids)) return back()->with('error', 'No plans selected.');

        $plans = AiArticlePlan::where('blog_id', $blog->id)
            ->whereIn('id', $ids)
            ->whereIn('status', ['planned', 'approved'])
            ->get();

        $count = 0;
        foreach ($plans as $plan) {
            dispatch(new \App\Jobs\ExecuteAiArticle($blog->id, $plan->id));
            $plan->update(['status' => 'writing']);
            $count++;
        }

        return back()->with('success', "{$count} articles dispatched to background queue. Refresh to see progress.");
    }
}
