<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Services\StatsService;
use Illuminate\Console\Command;

class StatsRollup extends Command
{
    protected $signature = 'stats:rollup {blog_key : Blog key}';

    protected $description = 'Roll up view events into daily article stats';

    public function handle(StatsService $statsService): int
    {
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();

        if (! $blog) {
            $this->error('Blog not found.');

            return self::FAILURE;
        }

        $this->info("Rolling up stats for '{$blog->name}'...");
        $rows = $statsService->rollup($blog->id);
        $this->info("Rolled up {$rows} article-day rows.");

        return self::SUCCESS;
    }
}
