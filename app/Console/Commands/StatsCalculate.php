<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Services\StatsService;
use Illuminate\Console\Command;

class StatsCalculate extends Command
{
    protected $signature = 'stats:calculate
                            {blog_key : Blog key}
                            {--type=popular : popular or trending}';

    protected $description = 'Calculate popular or trending scores for articles';

    public function handle(StatsService $statsService): int
    {
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();

        if (! $blog) {
            $this->error('Blog not found.');

            return self::FAILURE;
        }

        $type = $this->option('type');

        if (! in_array($type, ['popular', 'trending'])) {
            $this->error('Type must be "popular" or "trending".');

            return self::FAILURE;
        }

        $this->info("Calculating {$type} scores for '{$blog->name}'...");

        if ($type === 'popular') {
            $updated = $statsService->calculatePopular($blog->id);
        } else {
            $updated = $statsService->calculateTrending($blog->id);
        }

        $this->info("Updated {$updated} articles with {$type} scores.");

        return self::SUCCESS;
    }
}
