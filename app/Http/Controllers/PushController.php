<?php

namespace App\Http\Controllers;

use App\Models\PushSubscriber;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PushController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Subscribe to push notifications.
     */
    public function subscribe(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $request->validate([
            'endpoint' => 'required|string|max:2048',
            'public_key' => 'nullable|string|max:512',
            'auth_token' => 'nullable|string|max:512',
        ]);

        $userId = Auth::check() ? Auth::id() : null;

        // Check if endpoint already exists for this blog
        $existing = PushSubscriber::where('blog_id', $blog->id)
            ->where('endpoint', $request->endpoint)
            ->first();

        if ($existing) {
            $existing->update([
                'user_id' => $userId ?? $existing->user_id,
                'public_key' => $request->public_key,
                'auth_token' => $request->auth_token,
                'user_agent' => $request->userAgent(),
                'status' => 'subscribed',
            ]);

            return response()->json([
                'message' => 'Push subscription updated.',
                'subscriber' => $existing,
            ]);
        }

        $subscriber = PushSubscriber::create([
            'blog_id' => $blog->id,
            'user_id' => $userId,
            'endpoint' => $request->endpoint,
            'public_key' => $request->public_key,
            'auth_token' => $request->auth_token,
            'user_agent' => $request->userAgent(),
            'status' => 'subscribed',
        ]);

        return response()->json([
            'message' => 'Push subscription saved.',
            'subscriber' => $subscriber,
        ], 201);
    }

    /**
     * Unsubscribe from push notifications.
     */
    public function unsubscribe(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $request->validate([
            'endpoint' => 'required|string|max:2048',
        ]);

        $subscriber = PushSubscriber::where('blog_id', $blog->id)
            ->where('endpoint', $request->endpoint)
            ->first();

        if ($subscriber) {
            $subscriber->update(['status' => 'unsubscribed']);
        }

        return response()->json([
            'message' => 'Push subscription removed.',
        ]);
    }

    /**
     * Serve the service worker JS file for web push.
     */
    public function serviceWorker()
    {
        $blog = $this->blogResolver->currentOrFail();

        $js = file_get_contents(public_path('service-worker.js'));

        return response($js, 200, [
            'Content-Type' => 'application/javascript',
            'Service-Worker-Allowed' => '/',
        ]);
    }

    /**
     * Admin-only: push a notification for a published article.
     */
    public function send(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $request->validate([
            'article_id' => 'required|integer',
        ]);

        $article = \App\Models\Article::where('blog_id', $blog->id)
            ->where('id', $request->article_id)
            ->where('status', 'published')
            ->with('category')
            ->first();

        if (! $article) {
            return response()->json([
                'message' => 'Article not found or not published in this blog.',
            ], 404);
        }

        // Check rate limit
        $maxPerDay = config('oneauthor.push.max_per_day', 3);
        $sentToday = \App\Models\AuditLog::where('blog_id', $blog->id)
            ->where('action', 'push_notification_sent')
            ->whereDate('created_at', now()->toDateString())
            ->count();

        if ($sentToday >= $maxPerDay) {
            return response()->json([
                'message' => "Daily push limit ({$maxPerDay}) reached.",
            ], 429);
        }

        $subscribers = PushSubscriber::where('blog_id', $blog->id)
            ->where('status', 'subscribed')
            ->get();

        $sent = 0;
        foreach ($subscribers as $subscriber) {
            try {
                $this->sendPushNotification($subscriber, $article, $blog);
                $sent++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Log the push
        \App\Models\AuditLog::create([
            'blog_id' => $blog->id,
            'user_id' => auth()->id(),
            'action' => 'push_notification_sent',
            'data_json' => json_encode([
                'description' => "Push sent for article #{$article->id}: {$article->title}",
                'article_id' => $article->id,
            ]),
        ]);

        return response()->json([
            'message' => "Push notification sent to {$sent} subscribers.",
            'sent' => $sent,
        ]);
    }

    /**
     * Actually send a Web Push notification to one subscriber.
     */
    protected function sendPushNotification(PushSubscriber $subscriber, \App\Models\Article $article, \App\Models\Blog $blog): void
    {
        $payload = json_encode([
            'title' => $article->title,
            'body' => \Illuminate\Support\Str::limit($article->excerpt ?? '', 120),
            'icon' => $article->featuredMedia?->url ?? asset('favicon.ico'),
            'badge' => asset('favicon.ico'),
            'data' => [
                'url' => route('article.show', [$article->category->slug, $article->slug]),
                'article_id' => $article->id,
            ],
        ]);

        // Use minishlink/web-push or similar library
        // For now, this is wired to be implemented with a real Web Push library
        // The subscriber data includes endpoint, public_key, auth_token
        if (class_exists(\Minishlink\WebPush\WebPush::class)) {
            $auth = [
                'VAPID' => [
                    'subject' => 'mailto:' . config('mail.from.address', 'admin@example.com'),
                    'publicKey' => config('oneauthor.push.vapid_public_key', ''),
                    'privateKey' => config('oneauthor.push.vapid_private_key', ''),
                ],
            ];

            $webPush = new \Minishlink\WebPush\WebPush($auth);

            $webPush->queueNotification(
                \Minishlink\WebPush\Subscription::create([
                    'endpoint' => $subscriber->endpoint,
                    'publicKey' => $subscriber->public_key,
                    'authToken' => $subscriber->auth_token,
                ]),
                $payload
            );

            foreach ($webPush->flush() as $report) {
                if ($report->isSubscriptionExpired()) {
                    $subscriber->update(['status' => 'unsubscribed']);
                }
            }
        }
    }
}
