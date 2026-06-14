<?php

namespace App\Console\Commands;

use App\Models\Blog;
use Illuminate\Console\Command;

class AiPlan extends Command
{
    protected $signature = 'ai:plan {blog_key : Blog key (DEPRECATED — use editorial:discover)} {--days=7}';
    protected $description = '[DEPRECATED] Use editorial:discover instead';

    public function handle(): int
    {
        $this->warn('DEPRECATED: Use editorial:discover instead.');
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();
        if (! $blog) { $this->error('Blog not found.'); return self::FAILURE; }
        if (! $blog->aiSettings) { $this->error('No AI settings configured.'); return self::FAILURE; }
        $this->info("Redirecting to editorial:discover...");
        return $this->call('editorial:discover', ['blog_key' => $blog->blog_key, '--days' => $this->option('days')]);
    }
}
