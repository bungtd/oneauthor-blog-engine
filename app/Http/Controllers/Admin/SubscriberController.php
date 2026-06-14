<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SubscriberController extends Controller
{
    public function index(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $query = Subscriber::where('blog_id', $blog->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $query->where('email', 'like', '%'.$request->search.'%');
        }

        $subscribers = $query->orderBy('subscribed_at', 'desc')->paginate(50);

        // Aggregate counts for stats cards
        $totalSubscribers = Subscriber::where('blog_id', $blog->id)->count();
        $activeSubscribers = Subscriber::where('blog_id', $blog->id)->where('status', 'active')->count();
        $unsubscribedSubscribers = Subscriber::where('blog_id', $blog->id)->where('status', 'unsubscribed')->count();

        return view('admin.subscribers.index', compact(
            'subscribers',
            'totalSubscribers',
            'activeSubscribers',
            'unsubscribedSubscribers',
        ));
    }

    public function export(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $query = Subscriber::where('blog_id', $blog->id)
            ->where('status', 'active');

        if ($request->filled('search')) {
            $query->where('email', 'like', '%'.$request->search.'%');
        }

        $subscribers = $query->orderBy('subscribed_at', 'desc')->get();

        $csvHeaders = ['email', 'status', 'subscribed_at'];
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $csvHeaders);

        foreach ($subscribers as $sub) {
            fputcsv($handle, [
                $sub->email,
                $sub->status,
                $sub->subscribed_at?->toDateTimeString() ?? '',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $filename = 'subscribers-'.$blog->blog_key.'-'.now()->format('Y-m-d').'.csv';

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function destroy($blogKey, Subscriber $subscriber)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $subscriber->delete();

        return redirect()->route('admin.subscribers.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Subscriber deleted.');
    }
}
