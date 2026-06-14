<?php

namespace App\Console\Commands;

use App\Models\Blog;
use Illuminate\Console\Command;

class AiExecute extends Command
{
    protected $signature = 'ai:execute {blog_key : Blog key (DEPRECATED — use editorial:pipeline)} {--limit=5}';
    protected $description = '[DEPRECATED] Use editorial:pipeline instead';

    public function handle(): int
    {
        $this->warn('DEPRECATED: Use editorial:pipeline instead.');
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();
        if (! $blog) { $this->error('Blog not found.'); return self::FAILURE; }
        if (! $blog->aiSettings) { $this->error('No AI settings configured.'); return self::FAILURE; }
        $this->info("Redirecting to editorial:pipeline...");
        return $this->call('editorial:pipeline', ['blog_key' => $blog->blog_key, '--limit' => $this->option('limit')]);
    }
}
