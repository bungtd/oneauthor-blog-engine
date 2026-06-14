<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiArticlePlan;
use App\Models\AiExecutionLog;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class AiPlannerController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $plans = AiArticlePlan::where('blog_id', $blog->id)
            ->with('category')
            ->orderBy('planned_date', 'desc')
            ->orderBy('position')
            ->paginate(50);

        $statusCounts = AiArticlePlan::where('blog_id', $blog->id)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return view('admin.ai.planner', compact('blog', 'plans', 'statusCounts'));
    }

    public function approve(Request $request, $blogKey, AiArticlePlan $plan)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        abort_if($plan->blog_id !== $blog->id, 403);
        $plan->update(['status' => 'approved']);
        return back()->with('success', 'Plan approved.');
    }

    public function reject(Request $request, $blogKey, AiArticlePlan $plan)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        abort_if($plan->blog_id !== $blog->id, 403);
        $plan->update(['status' => 'rejected']);
        return back()->with('success', 'Plan rejected.');
    }

    public function regenerate(Request $request, $blogKey, AiArticlePlan $plan)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        abort_if($plan->blog_id !== $blog->id, 403);
        $plan->update(['status' => 'planned']);
        return back()->with('success', 'Plan reset for regeneration.');
    }

    /**
     * Generate a 7-day AI article plan.
     */
    public function generate(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $days = (int) $request->input('days', 7);

        dispatch(new \App\Jobs\GenerateAiPlan($blog->id, $days));

        return back()->with('success', "AI plan generation started in background. Plans will appear here shortly. Refresh to check progress.");
    }
}
