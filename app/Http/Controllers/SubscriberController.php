<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubscriberController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Store a new email subscriber.
     */
    public function store(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $request->validate([
            'email' => 'required|email|max:255',
        ]);

        // Check if already subscribed
        $existing = Subscriber::where('blog_id', $blog->id)
            ->where('email', $request->email)
            ->first();

        if ($existing) {
            if ($existing->status === 'unsubscribed') {
                // Re-subscribe
                $existing->update([
                    'status' => 'active',
                    'token' => Str::random(40),
                    'subscribed_at' => now(),
                    'unsubscribed_at' => null,
                ]);

                return response()->json([
                    'message' => 'You have been re-subscribed.',
                ]);
            }

            return response()->json([
                'message' => 'You are already subscribed.',
            ], 409);
        }

        $subscriber = Subscriber::create([
            'blog_id' => $blog->id,
            'email' => $request->email,
            'status' => 'active',
            'token' => Str::random(40),
            'subscribed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Successfully subscribed.',
            'subscriber' => $subscriber,
        ], 201);
    }

    /**
     * Unsubscribe using a token.
     */
    public function unsubscribe(Request $request, string $token)
    {
        $blog = $this->blogResolver->currentOrFail();

        $subscriber = Subscriber::where('blog_id', $blog->id)
            ->where('token', $token)
            ->first();

        abort_if(!$subscriber, 404, 'Subscriber not found or invalid token.');

        $subscriber->update([
            'status' => 'unsubscribed',
            'unsubscribed_at' => now(),
        ]);

        return response()->json([
            'message' => 'You have been unsubscribed.',
        ]);
    }
}
