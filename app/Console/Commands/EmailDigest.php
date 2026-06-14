<?php

namespace App\Console\Commands;

use App\Jobs\SendDigest;
use App\Models\Article;
use App\Models\Blog;
use App\Models\Subscriber;
use Illuminate\Console\Command;

class EmailDigest extends Command
{
    protected $signature = 'email:digest
                            {blog_key : The blog key to send digest for}
                            {--daily : Send daily digest (last 24 hours)}
                            {--weekly : Send weekly digest (last 7 days)}';

    protected $description = 'Send email digest to blog subscribers';

    public function handle(): int
    {
        $blogKey = $this->argument('blog_key');
        $blog = Blog::where('blog_key', $blogKey)->first();

        if (! $blog) {
            $this->error("Blog with key '{$blogKey}' not found.");
            return self::FAILURE;
        }

        $period = $this->option('weekly') ? 'weekly' : 'daily';
        $days = $period === 'weekly' ? 7 : 1;
        $since = now()->subDays($days);

        // Get recent published articles
        $maxArticles = config('oneauthor.digest.max_articles', 10);
        $articles = Article::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->where('published_at', '>=', $since)
            ->with(['author', 'category', 'featuredMedia'])
            ->orderBy('published_at', 'desc')
            ->limit($maxArticles)
            ->get();

        if ($articles->isEmpty()) {
            $this->info("No articles found for {$period} digest in blog '{$blogKey}'.");
            return self::SUCCESS;
        }

        // Load subscribers
        $subscribers = Subscriber::where('blog_id', $blog->id)
            ->where('status', 'active')
            ->get();

        if ($subscribers->isEmpty()) {
            $this->info("No active subscribers for blog '{$blogKey}'.");
            return self::SUCCESS;
        }

        $this->info("Dispatching {$period} digest with {$articles->count()} articles to {$subscribers->count()} subscribers...");

        $count = 0;
        foreach ($subscribers as $subscriber) {
            SendDigest::dispatch($blog, $subscriber, $articles, $period);
            $count++;
        }

        $this->info("Dispatched {$count} digest jobs.");

        return self::SUCCESS;
    }
}
